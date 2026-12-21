<?php
declare(strict_types=1);
define('HD_V2', true);
require_once __DIR__ . '/v2-config.php';
if (PHP_VERSION_ID < 80200) { http_response_code(500); exit('PHP 8.2 or newer is required.'); }
if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');
    session_name('hd_session');
    session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>(!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),'httponly'=>true,'samesite'=>'Lax']);
    session_start();
}
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
header('Cross-Origin-Opener-Policy: same-origin');
header('Cache-Control: no-store');
header("Content-Security-Policy: default-src 'self'; img-src 'self' https: data:; style-src 'self' https://fonts.googleapis.com 'unsafe-inline'; font-src 'self' https://fonts.gstatic.com; script-src 'self'; connect-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'self'; object-src 'none'");
header('X-Permitted-Cross-Domain-Policies: none');
header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
header('Origin-Agent-Cluster: ?1');
function hd_e(mixed $v): string { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function hd_lang(): string {
    $l = $_GET['lang'] ?? $_SESSION['lang'] ?? 'ar';
    if (in_array($l, ['ar','en'], true)) $_SESSION['lang'] = $l;
    return $_SESSION['lang'] ?? 'ar';
}
function hd_t(string $ar, string $en): string { return hd_lang() === 'ar' ? $ar : $en; }
function hd_url(string $path=''): string { return '/' . ltrim($path, '/'); }
function hd_csrf(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function hd_csrf_check(): void {
    $token = (string)($_POST['_csrf'] ?? '');
    if (!hash_equals(hd_csrf(), $token)) { http_response_code(419); exit('Invalid request token.'); }
}
function hd_admin_guard(): void {
    if (empty($_SESSION['admin_id'])) { header('Location: /admin/login-v2.php', true, 303); exit; }
    if (time() - (int)($_SESSION['last_activity'] ?? time()) > 1800) {
        $_SESSION = []; session_regenerate_id(true);
        header('Location: /admin/login-v2.php?expired=1', true, 303); exit;
    }
    $_SESSION['last_activity'] = time();
}
function hd_db(): PDO {
    static $pdo;
    if ($pdo instanceof PDO) return $pdo;
    $pdo = new PDO('sqlite:' . HD_DB, null, null, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
    $pdo->exec('PRAGMA foreign_keys=ON; PRAGMA journal_mode=WAL; PRAGMA busy_timeout=5000;');
    $pdo->exec("CREATE TABLE IF NOT EXISTS admins (id INTEGER PRIMARY KEY, username TEXT UNIQUE NOT NULL, password_hash TEXT NOT NULL, created_at INTEGER NOT NULL)");
    $pdo->exec("CREATE TABLE IF NOT EXISTS projects (id INTEGER PRIMARY KEY, slug TEXT UNIQUE NOT NULL, title_ar TEXT NOT NULL, title_en TEXT NOT NULL, category_ar TEXT NOT NULL DEFAULT '', category_en TEXT NOT NULL DEFAULT '', location_ar TEXT NOT NULL DEFAULT '', location_en TEXT NOT NULL DEFAULT '', year INTEGER NOT NULL DEFAULT 2026, image TEXT NOT NULL DEFAULT '', description_ar TEXT NOT NULL DEFAULT '', description_en TEXT NOT NULL DEFAULT '', featured INTEGER NOT NULL DEFAULT 0, sort_order INTEGER NOT NULL DEFAULT 0, created_at INTEGER NOT NULL)");
    $pdo->exec("CREATE TABLE IF NOT EXISTS services (id INTEGER PRIMARY KEY, title_ar TEXT NOT NULL, title_en TEXT NOT NULL, body_ar TEXT NOT NULL, body_en TEXT NOT NULL, icon TEXT NOT NULL DEFAULT '✳', sort_order INTEGER NOT NULL DEFAULT 0)");
    $pdo->exec("CREATE TABLE IF NOT EXISTS messages (id INTEGER PRIMARY KEY, name TEXT NOT NULL, email TEXT NOT NULL, phone TEXT NOT NULL DEFAULT '', message TEXT NOT NULL, ip_hash TEXT NOT NULL, created_at INTEGER NOT NULL, is_read INTEGER NOT NULL DEFAULT 0)");
    $pdo->exec("CREATE TABLE IF NOT EXISTS settings (key TEXT PRIMARY KEY, value TEXT NOT NULL)");
    $pdo->exec("CREATE TABLE IF NOT EXISTS auth_attempts (id INTEGER PRIMARY KEY, ip_hash TEXT NOT NULL, attempted_at INTEGER NOT NULL)");
    $pdo->exec("CREATE TABLE IF NOT EXISTS contact_attempts (id INTEGER PRIMARY KEY, ip_hash TEXT NOT NULL, attempted_at INTEGER NOT NULL)");
    $count=(int)$pdo->query('SELECT COUNT(*) FROM services')->fetchColumn();
    if ($count===0) {
      $s=$pdo->prepare('INSERT INTO services(title_ar,title_en,body_ar,body_en,icon,sort_order) VALUES(?,?,?,?,?,?)');
      foreach([
        ['التصميم المعماري','Architectural Design','نحوّل الرؤية إلى مساحة مدروسة، تجمع الجمال والوظيفة وتفاصيل الحياة اليومية.','We turn vision into thoughtful spaces where beauty, function and everyday life meet.','⌂',1],
        ['التصميم الداخلي','Interior Design','تجربة داخلية متكاملة تبدأ من فهم أسلوبك وتنتهي بتفاصيل تصنع الفرق.','A complete interior experience shaped around your style and finished with meaningful detail.','◫',2],
        ['التنفيذ والإشراف','Build & Supervision','إدارة دقيقة للتنفيذ وجودة المواد والتفاصيل، من أول خطوة حتى التسليم.','Careful delivery, material quality and on-site supervision from first step to handover.','◇',3]
      ] as $r) $s->execute($r);
    }
    return $pdo;
}
function hd_setting(string $key,string $fallback=''): string {
    $s=hd_db()->prepare('SELECT value FROM settings WHERE key=?'); $s->execute([$key]); $v=$s->fetchColumn(); return $v===false?$fallback:(string)$v;
}
