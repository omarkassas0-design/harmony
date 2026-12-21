<?php
if (!defined('HD')) { exit; }

if (!function_exists('str_contains')) {
    function str_contains($h, $n) { return $n === '' || strpos($h, $n) !== false; }
}
if (!function_exists('str_starts_with')) {
    function str_starts_with($h, $n) { return $n === '' || strpos($h, $n) === 0; }
}
if (!function_exists('str_ends_with')) {
    function str_ends_with($h, $n) { return $n === '' || substr($h, -strlen($n)) === $n; }
}

/** HTML-escape any value. */
function e($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function is_https(): bool
{
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        return true;
    }
    if (TRUST_PROXY && (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')) {
        return true;
    }
    return false;
}

/** Path of the site root relative to the domain ('' or '/subfolder'). */
function base_path(): string
{
    static $b = null;
    if ($b !== null) {
        return $b;
    }
    $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    if (substr($dir, -6) === '/admin') {
        $dir = substr($dir, 0, -6);
    }
    $b = $dir;
    return $b;
}

function url(string $p = ''): string
{
    return base_path() . '/' . ltrim($p, '/');
}

function host_name(): string
{
    $h = strtolower($_SERVER['HTTP_HOST'] ?? 'localhost');
    if (!preg_match('/^[a-z0-9.\-]+(:\d{1,5})?$/', $h)) {
        $h = 'localhost';
    }
    return $h;
}

function origin(): string
{
    if (SITE_URL !== '') {
        return rtrim(SITE_URL, '/');
    }
    return (is_https() ? 'https' : 'http') . '://' . host_name();
}

function abs_url(string $p = ''): string
{
    return origin() . url($p);
}

function redirect(string $to, int $code = 302): void
{
    $to = str_replace(["\r", "\n"], '', $to);
    header('Location: ' . $to, true, $code);
    exit;
}

/** Current interface language: 'ar' or 'en'. */
function current_lang(): string
{
    static $lang = null;
    if ($lang !== null) {
        return $lang;
    }
    $ok = array('ar', 'en');
    $g = $_GET['lang'] ?? '';
    if (is_string($g) && in_array($g, $ok, true)) {
        $lang = $g;
        if (!headers_sent()) {
            setcookie('hd_lang', $g, array(
                'expires' => time() + 31536000,
                'path' => '/',
                'secure' => is_https(),
                'httponly' => true,
                'samesite' => 'Lax',
            ));
        }
        return $lang;
    }
    $c = $_COOKIE['hd_lang'] ?? '';
    if (is_string($c) && in_array($c, $ok, true)) {
        $lang = $c;
        return $lang;
    }
    $lang = DEFAULT_LANG === 'en' ? 'en' : 'ar';
    return $lang;
}

function is_rtl(): bool
{
    return current_lang() === 'ar';
}

/** Internal link that always carries the language. */
function lurl(string $path, array $q = array(), string $frag = '', ?string $lang = null): string
{
    $q['lang'] = $lang ?? current_lang();
    $u = url($path) . '?' . http_build_query($q);
    return $frag !== '' ? $u . '#' . $frag : $u;
}

/** Pick $row[$base_ar] or $row[$base_en] depending on language, with fallback to the other one. */
function loc(array $row, string $base): string
{
    $lang = current_lang();
    $other = $lang === 'ar' ? 'en' : 'ar';
    $v = trim((string)($row[$base . '_' . $lang] ?? ''));
    if ($v === '') {
        $v = trim((string)($row[$base . '_' . $other] ?? ''));
    }
    return $v;
}

/** Localised site setting. */
function sl(string $base): string
{
    return loc(settings(), $base);
}

/** Plain text -> safe HTML paragraphs. */
function text_html(string $s): string
{
    $s = trim(str_replace("\r\n", "\n", $s));
    if ($s === '') {
        return '';
    }
    $out = '';
    foreach (preg_split('/\n{2,}/', $s) as $para) {
        $out .= '<p>' . nl2br(e(trim($para)), false) . '</p>';
    }
    return $out;
}

/** Keep only digits (and a leading +) from a phone number. */
function phone_digits(string $s): string
{
    return preg_replace('/\D+/', '', $s);
}

function tel_link(string $s): string
{
    $d = phone_digits($s);
    return $d === '' ? '' : 'tel:+' . ltrim($d, '+');
}

function whatsapp_link(string $number, string $message = ''): string
{
    $d = phone_digits($number);
    if (strpos($d, '00') === 0) {
        $d = substr($d, 2);
    }
    if ($d === '') {
        return '';
    }
    $u = 'https://wa.me/' . $d;
    if ($message !== '') {
        $u .= '?text=' . rawurlencode($message);
    }
    return $u;
}

/** Accept a full https URL or a bare handle; always return a safe https URL or ''. */
function social_url(string $network, string $v): string
{
    $v = trim($v);
    if ($v === '') {
        return '';
    }
    if (preg_match('#^https?://#i', $v)) {
        $u = filter_var($v, FILTER_VALIDATE_URL);
        return $u ? $u : '';
    }
    $v = ltrim($v, '@/');
    if (!preg_match('/^[A-Za-z0-9._\-]{2,64}$/', $v)) {
        return '';
    }
    $map = array(
        'instagram' => 'https://instagram.com/',
        'facebook' => 'https://facebook.com/',
        'tiktok' => 'https://www.tiktok.com/@',
        'youtube' => 'https://youtube.com/@',
        'linkedin' => 'https://linkedin.com/in/',
        'telegram' => 'https://t.me/',
    );
    return isset($map[$network]) ? $map[$network] . $v : '';
}

function upload_url(string $rel): string
{
    $rel = ltrim(str_replace('\\\\', '/', $rel), '/');
    if (!preg_match('#^(projects|site)/[A-Za-z0-9._\\-]+$#', $rel)) {
        return '';
    }
    return url('media.php?f=' . rawurlencode($rel));
}

function slugify(string $s): string
{
    $s = strtolower($s);
    $s = preg_replace('/[^a-z0-9]+/', '-', $s);
    return trim((string)$s, '-');
}

function rand_hex(int $bytes = 8): string
{
    return bin2hex(random_bytes($bytes));
}

function clean_str($v, int $max = 255): string
{
    if (!is_string($v)) {
        return '';
    }
    $v = str_replace("\0", '', $v);
    $v = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $v);
    $v = trim((string)$v);
    if (mb_strlen($v) > $max) {
        $v = mb_substr($v, 0, $max);
    }
    return $v;
}

function clean_text($v, int $max = 5000): string
{
    if (!is_string($v)) {
        return '';
    }
    $v = str_replace("\r\n", "\n", $v);
    $v = str_replace("\0", '', $v);
    $v = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $v);
    $v = trim((string)$v);
    if (mb_strlen($v) > $max) {
        $v = mb_substr($v, 0, $max);
    }
    return $v;
}

function valid_hex_color(string $c): bool
{
    return (bool)preg_match('/^#[0-9a-fA-F]{6}$/', $c);
}

function format_date(int $ts): string
{
    return date('Y-m-d H:i', $ts);
}

/** Return a stored upload path only if it has a safe shape and exists; otherwise ''. */
function safe_upload_rel(string $rel): string
{
    if ($rel === '' || !preg_match('#^(projects|site)/[A-Za-z0-9._\-]+$#', $rel)) {
        return '';
    }
    return is_file(rtrim(UPLOAD_DIR, '/\\') . '/' . $rel) ? $rel : '';
}
