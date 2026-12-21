<?php
if (!defined('HD')) { exit; }

function flash_set(string $msg, string $type = 'ok'): void
{
    admin_session_start();
    $_SESSION['flash'][] = array($type, $msg);
}

function flash_html(): string
{
    admin_session_start();
    if (empty($_SESSION['flash']) || !is_array($_SESSION['flash'])) {
        return '';
    }
    $out = '';
    foreach ($_SESSION['flash'] as $f) {
        $out .= '<div class="flash flash--' . e($f[0]) . '" role="status">' . e($f[1]) . '</div>';
    }
    unset($_SESSION['flash']);
    return $out;
}

function admin_tabs(): array
{
    return array(
        'index.php' => 'الرئيسية',
        'settings.php' => 'إعدادات الموقع',
        'services.php' => 'الخدمات',
        'projects.php' => 'المشاريع',
        'skills.php' => 'المهارات',
        'stats.php' => 'الأرقام',
        'testimonials.php' => 'آراء العملاء',
        'messages.php' => 'الرسائل',
        'account.php' => 'الحساب والأمان',
        'backup.php' => 'نسخة احتياطية',
        'health.php' => 'فحص الاستضافة',
    );
}

function admin_head(string $title, string $active = ''): void
{
    header('Content-Type: text/html; charset=utf-8');
    $unread = (int)val('SELECT COUNT(*) FROM messages WHERE is_read = 0');
    $v = (string)@filemtime(__DIR__ . '/assets/admin.css');
    ?>
<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow, noarchive">
<title><?= e($title) ?> | لوحة التحكم</title>
<link rel="icon" href="<?= e(favicon_path_admin()) ?>">
<link rel="stylesheet" href="<?= e(url('admin/assets/admin.css')) ?>?v=<?= e($v) ?>">
</head>
<body>
<header class="top">
  <a class="top__brand" href="index.php">لوحة التحكم</a>
  <div class="top__act">
    <a class="btn btn--line" href="<?= e(url('index.php')) ?>" target="_blank" rel="noopener">عرض الموقع</a>
    <form method="post" action="logout.php"><?= csrf_field() ?><button class="btn btn--line" type="submit">خروج</button></form>
  </div>
</header>
<nav class="tabs" aria-label="التنقل">
  <?php foreach (admin_tabs() as $file => $label): ?>
  <a class="tabs__a<?= $file === $active ? ' is-on' : '' ?>" href="<?= e($file) ?>"><?= e($label) ?><?php if ($file === 'messages.php' && $unread > 0): ?><b class="badge"><?= (int)$unread ?></b><?php endif; ?></a>
  <?php endforeach; ?>
</nav>
<main class="page">
<h1><?= e($title) ?></h1>
<?= flash_html() ?>
<?php
}

function favicon_path_admin(): string
{
    $rel = setting('favicon');
    if ($rel !== '' && safe_upload_rel($rel) !== '') {
        return upload_url($rel);
    }
    return url('assets/img/favicon.png');
}

function admin_foot(): void
{
    ?>
</main>
<script src="<?= e(url('admin/assets/admin.js')) ?>?v=<?= e((string)@filemtime(__DIR__ . '/assets/admin.js')) ?>" defer></script>
</body>
</html>
<?php
}

/** Minimal frame for login / setup pages (no navigation). */
function plain_head(string $title): void
{
    header('Content-Type: text/html; charset=utf-8');
    ?>
<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow, noarchive">
<title><?= e($title) ?></title>
<link rel="icon" href="<?= e(url('assets/img/favicon.png')) ?>">
<link rel="stylesheet" href="<?= e(url('admin/assets/admin.css')) ?>">
</head>
<body class="plain">
<main class="card-box">
<?php
}

function plain_foot(): void
{
    ?>
</main>
</body>
</html>
<?php
}
