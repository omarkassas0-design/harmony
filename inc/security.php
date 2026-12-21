<?php
if (!defined('HD')) { exit; }

/* ------------------------------------------------------------------ */
/* Client information                                                  */
/* ------------------------------------------------------------------ */

function client_ip(): string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    if (TRUST_PROXY) {
        foreach (array('HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR') as $h) {
            if (!empty($_SERVER[$h])) {
                $c = trim(explode(',', (string)$_SERVER[$h])[0]);
                if (filter_var($c, FILTER_VALIDATE_IP)) {
                    return $c;
                }
            }
        }
    }
    return (string)$ip;
}

function ip_hash(): string
{
    return substr(hash_hmac('sha256', client_ip(), APP_KEY), 0, 32);
}

/* ------------------------------------------------------------------ */
/* Security headers                                                    */
/* ------------------------------------------------------------------ */

function send_security_headers(bool $private = false): void
{
    if (headers_sent()) {
        return;
    }
    $csp = "default-src 'self'; "
        . "img-src 'self' data:; "
        . "style-src 'self' https://fonts.googleapis.com; "
        . "font-src https://fonts.gstatic.com; "
        . "script-src 'self'; "
        . "connect-src 'self'; "
        . "object-src 'none'; "
        . "base-uri 'self'; "
        . "form-action 'self'; "
        . "frame-ancestors 'none'";
    if (is_https()) {
        $csp .= '; upgrade-insecure-requests';
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }
    header('Content-Security-Policy: ' . $csp);
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=(), usb=()');
    header('Cross-Origin-Opener-Policy: same-origin');
    header('Cross-Origin-Resource-Policy: same-origin');
    header('X-Permitted-Cross-Domain-Policies: none');
    header_remove('X-Powered-By');
    if ($private) {
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        header('X-Robots-Tag: noindex, nofollow, noarchive');
    }
}

/* ------------------------------------------------------------------ */
/* Rate limiting (stored in SQLite)                                    */
/* ------------------------------------------------------------------ */

function throttle_blocked(string $key, int $limit, int $window): bool
{
    $k = hash('sha256', $key);
    $r = row('SELECT n, t FROM throttle WHERE k = ?', array($k));
    if (!$r) {
        return false;
    }
    if (time() - (int)$r['t'] > $window) {
        return false;
    }
    return (int)$r['n'] >= $limit;
}

/** Record one hit. Returns false when the limit was already reached. */
function throttle_hit(string $key, int $limit, int $window): bool
{
    $k = hash('sha256', $key);
    $now = time();
    if (mt_rand(1, 60) === 1) {
        run('DELETE FROM throttle WHERE t < ?', array($now - 172800));
    }
    $r = row('SELECT n, t FROM throttle WHERE k = ?', array($k));
    if (!$r || $now - (int)$r['t'] > $window) {
        run('INSERT OR REPLACE INTO throttle(k, n, t) VALUES(?, 1, ?)', array($k, $now));
        return true;
    }
    if ((int)$r['n'] >= $limit) {
        return false;
    }
    run('UPDATE throttle SET n = n + 1 WHERE k = ?', array($k));
    return true;
}

function throttle_clear(string $key): void
{
    run('DELETE FROM throttle WHERE k = ?', array(hash('sha256', $key)));
}

/* ------------------------------------------------------------------ */
/* Public form token (stateless, signed)                               */
/* ------------------------------------------------------------------ */

function form_token(): string
{
    $t = (string)time();
    return $t . '.' . hash_hmac('sha256', 'form|' . $t, APP_KEY);
}

/** Valid when signed, older than $min seconds and younger than 2 hours. */
function form_token_ok($tok, int $min = 3): bool
{
    if (!is_string($tok) || strpos($tok, '.') === false) {
        return false;
    }
    list($t, $sig) = explode('.', $tok, 2);
    if (!ctype_digit($t)) {
        return false;
    }
    if (!hash_equals(hash_hmac('sha256', 'form|' . $t, APP_KEY), $sig)) {
        return false;
    }
    $age = time() - (int)$t;
    return $age >= $min && $age <= 7200;
}

/* ------------------------------------------------------------------ */
/* Admin sessions                                                      */
/* ------------------------------------------------------------------ */

const ADMIN_IDLE_SECONDS = 1800;      // 30 minutes of inactivity
const ADMIN_MAX_SECONDS = 28800;      // 8 hours absolute

function admin_session_start(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $https = is_https();
    @ini_set('session.use_strict_mode', '1');
    @ini_set('session.use_only_cookies', '1');
    @ini_set('session.use_trans_sid', '0');
    @ini_set('session.cookie_httponly', '1');
    @ini_set('session.sid_length', '48');
    @ini_set('session.sid_bits_per_character', '6');
    session_name($https ? '__Host-hdadm' : 'hdadm');
    session_set_cookie_params(array(
        'lifetime' => 0,
        'path' => '/',
        'secure' => $https,
        'httponly' => true,
        'samesite' => 'Strict',
    ));
    session_start();
}

function ua_fingerprint(): string
{
    return hash('sha256', ($_SERVER['HTTP_USER_AGENT'] ?? '') . '|' . APP_KEY);
}

/** Returns the logged-in admin row or null. */
function admin_user()
{
    admin_session_start();
    if (empty($_SESSION['uid'])) {
        return null;
    }
    $now = time();
    $ok = isset($_SESSION['last'], $_SESSION['born'], $_SESSION['ua'])
        && ($now - (int)$_SESSION['last']) <= ADMIN_IDLE_SECONDS
        && ($now - (int)$_SESSION['born']) <= ADMIN_MAX_SECONDS
        && hash_equals((string)$_SESSION['ua'], ua_fingerprint());
    if (!$ok) {
        admin_logout_session();
        return null;
    }
    $_SESSION['last'] = $now;
    static $u = null;
    if ($u === null) {
        $u = row('SELECT * FROM admins WHERE id = ?', array((int)$_SESSION['uid']));
        if (!$u) {
            admin_logout_session();
            return null;
        }
    }
    return $u;
}

function admin_login_session(array $admin): void
{
    admin_session_start();
    session_regenerate_id(true);
    $_SESSION = array();
    $_SESSION['uid'] = (int)$admin['id'];
    $_SESSION['born'] = time();
    $_SESSION['last'] = time();
    $_SESSION['ua'] = ua_fingerprint();
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

function admin_logout_session(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        admin_session_start();
    }
    $_SESSION = array();
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', array(
            'expires' => time() - 42000,
            'path' => $p['path'],
            'secure' => $p['secure'],
            'httponly' => true,
            'samesite' => 'Strict',
        ));
    }
    @session_destroy();
}

function check_admin_ip(): void
{
    $allow = ADMIN_IP_ALLOWLIST;
    if (is_array($allow) && count($allow) > 0 && !in_array(client_ip(), $allow, true)) {
        http_response_code(403);
        exit('Forbidden');
    }
}

/** Gate for every admin page. */
function require_admin(): array
{
    check_admin_ip();
    send_security_headers(true);
    $u = admin_user();
    if (!$u) {
        redirect(url('admin/login.php'));
    }
    return $u;
}

/* ------------------------------------------------------------------ */
/* CSRF                                                                */
/* ------------------------------------------------------------------ */

function csrf_token(): string
{
    admin_session_start();
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return (string)$_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function check_same_origin(): void
{
    $o = $_SERVER['HTTP_ORIGIN'] ?? '';
    if ($o !== '') {
        $oh = parse_url((string)$o, PHP_URL_HOST);
        $hh = parse_url('//' . host_name(), PHP_URL_HOST);
        if (!$oh || !$hh || strcasecmp((string)$oh, (string)$hh) !== 0) {
            http_response_code(403);
            exit('Forbidden');
        }
    }
}

/** Call at the top of every POST handler in the admin area. */
function csrf_verify(): void
{
    admin_session_start();
    $t = $_POST['_csrf'] ?? '';
    if (!is_string($t) || empty($_SESSION['csrf']) || !hash_equals((string)$_SESSION['csrf'], $t)) {
        http_response_code(419);
        header('Content-Type: text/plain; charset=utf-8');
        exit('انتهت صلاحية الصفحة. ارجع للخلف وحدّثها ثم أعد المحاولة.');
    }
    check_same_origin();
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
}

/* ------------------------------------------------------------------ */
/* Passwords                                                           */
/* ------------------------------------------------------------------ */

function hash_password(string $p): string
{
    if (defined('PASSWORD_ARGON2ID')) {
        return password_hash($p, PASSWORD_ARGON2ID);
    }
    return password_hash($p, PASSWORD_BCRYPT, array('cost' => 12));
}

/** Returns an Arabic error message, or '' when the password is acceptable. */
function password_problem(string $p, string $username = ''): string
{
    if (mb_strlen($p) < 12) {
        return 'كلمة السر قصيرة: استخدم 12 حرفاً على الأقل.';
    }
    if (!preg_match('/[A-Za-z]/', $p) || !preg_match('/\d/', $p)) {
        return 'كلمة السر يجب أن تحتوي على أحرف وأرقام.';
    }
    if ($username !== '' && stripos($p, $username) !== false) {
        return 'كلمة السر يجب ألا تحتوي على اسم المستخدم.';
    }
    if (count(array_unique(preg_split('//u', $p, -1, PREG_SPLIT_NO_EMPTY))) < 6) {
        return 'كلمة السر ضعيفة: استخدم أحرفاً متنوعة أكثر.';
    }
    return '';
}

function audit(string $action, string $admin = ''): void
{
    try {
        run('INSERT INTO audit(admin, action, ip, ts) VALUES(?,?,?,?)', array($admin, $action, client_ip(), time()));
        if (mt_rand(1, 50) === 1) {
            run('DELETE FROM audit WHERE ts < ?', array(time() - 90 * 86400));
        }
    } catch (Throwable $t) {
        // never break a request because of logging
    }
}

/* ------------------------------------------------------------------ */
/* TOTP (RFC 6238) for optional two-factor login                       */
/* ------------------------------------------------------------------ */

function base32_encode(string $bin): string
{
    $alpha = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $bits = '';
    foreach (str_split($bin) as $c) {
        $bits .= str_pad(decbin(ord($c)), 8, '0', STR_PAD_LEFT);
    }
    $out = '';
    foreach (str_split($bits, 5) as $chunk) {
        $out .= $alpha[bindec(str_pad($chunk, 5, '0', STR_PAD_RIGHT))];
    }
    return $out;
}

function base32_decode(string $s): string
{
    $alpha = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $s = strtoupper(preg_replace('/[^A-Za-z2-7]/', '', $s));
    $bits = '';
    foreach (str_split($s) as $c) {
        $bits .= str_pad(decbin(strpos($alpha, $c)), 5, '0', STR_PAD_LEFT);
    }
    $out = '';
    foreach (str_split($bits, 8) as $byte) {
        if (strlen($byte) === 8) {
            $out .= chr(bindec($byte));
        }
    }
    return $out;
}

function totp_new_secret(): string
{
    return base32_encode(random_bytes(20));
}

function totp_code(string $secret, int $counter): string
{
    $key = base32_decode($secret);
    $bin = pack('N2', 0, $counter);
    $hash = hash_hmac('sha1', $bin, $key, true);
    $offset = ord(substr($hash, -1)) & 0x0F;
    $part = substr($hash, $offset, 4);
    $n = unpack('N', $part)[1] & 0x7FFFFFFF;
    return str_pad((string)($n % 1000000), 6, '0', STR_PAD_LEFT);
}

function totp_verify(string $secret, string $code): bool
{
    $code = preg_replace('/\s+/', '', $code);
    if (!preg_match('/^\d{6}$/', (string)$code) || $secret === '') {
        return false;
    }
    $step = (int)floor(time() / 30);
    for ($i = -1; $i <= 1; $i++) {
        if (hash_equals(totp_code($secret, $step + $i), (string)$code)) {
            return true;
        }
    }
    return false;
}

/** Encrypt the 2FA secret at rest (AES-256-GCM) when OpenSSL is available. */
function secret_seal(string $plain): string
{
    if (!function_exists('openssl_encrypt')) {
        return 'p:' . $plain;
    }
    $key = hash('sha256', 'totp|' . APP_KEY, true);
    $iv = random_bytes(12);
    $tag = '';
    $ct = openssl_encrypt($plain, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
    if ($ct === false) {
        return 'p:' . $plain;
    }
    return 'e:' . base64_encode($iv . $tag . $ct);
}

function secret_open(string $stored): string
{
    if (strpos($stored, 'p:') === 0) {
        return substr($stored, 2);
    }
    if (strpos($stored, 'e:') !== 0 || !function_exists('openssl_decrypt')) {
        return '';
    }
    $raw = base64_decode(substr($stored, 2), true);
    if ($raw === false || strlen($raw) < 29) {
        return '';
    }
    $key = hash('sha256', 'totp|' . APP_KEY, true);
    $iv = substr($raw, 0, 12);
    $tag = substr($raw, 12, 16);
    $ct = substr($raw, 28);
    $pt = openssl_decrypt($ct, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
    return $pt === false ? '' : $pt;
}

function password_rehash_needed(string $hash): bool
{
    if (defined('PASSWORD_ARGON2ID')) {
        return password_needs_rehash($hash, PASSWORD_ARGON2ID);
    }
    return password_needs_rehash($hash, PASSWORD_BCRYPT, array('cost' => 12));
}
