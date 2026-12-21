<?php
define('HD', true);
require __DIR__ . '/../inc/bootstrap.php';
require __DIR__ . '/_layout.php';
$admin = require_admin();

function ini_bytes(string $v): int
{
    $v = trim($v);
    $n = (int)$v;
    switch (strtolower(substr($v, -1))) {
        case 'g': $n *= 1024;
        // no break
        case 'm': $n *= 1024;
        // no break
        case 'k': $n *= 1024;
    }
    return $n;
}

$checks = array(
    array('إصدار PHP (المطلوب 7.4 فأحدث)', version_compare(PHP_VERSION, '7.4.0', '>='), PHP_VERSION),
    array('قاعدة البيانات SQLite (pdo_sqlite)', extension_loaded('pdo_sqlite'), extension_loaded('pdo_sqlite') ? 'متوفرة' : 'غير متوفرة'),
    array('مكتبة الصور GD', function_exists('imagecreatefromstring'), function_exists('imagecreatefromstring') ? 'متوفرة' : 'غير متوفرة: لن تُضغط الصور'),
    array('دعم WebP', function_exists('imagewebp'), function_exists('imagewebp') ? 'يُستخدم WebP (أخف)' : 'سيُستخدم JPEG بدلاً منه'),
    array('فحص نوع الملفات (fileinfo)', function_exists('finfo_open'), function_exists('finfo_open') ? 'متوفر' : 'غير متوفر'),
    array('mbstring', function_exists('mb_strlen'), function_exists('mb_strlen') ? 'متوفر' : 'غير متوفر'),
    array('OpenSSL (لتشفير سر التحقق بخطوتين)', function_exists('openssl_encrypt'), function_exists('openssl_encrypt') ? 'متوفر' : 'غير متوفر'),
    array('اتصال HTTPS', is_https(), is_https() ? 'مفعّل' : 'غير مفعّل: فعّل SSL من الاستضافة'),
    array('مجلد data قابل للكتابة', is_writable(DATA_DIR), DATA_DIR === dirname(__DIR__) . '/data' ? 'داخل الموقع (محمي بملف .htaccess)' : 'خارج الموقع (الأفضل)'),
    array('مجلد uploads قابل للكتابة', is_writable(UPLOAD_DIR), ''),
    array('حد رفع الملف الواحد', ini_bytes((string)ini_get('upload_max_filesize')) >= 4 * 1048576, (string)ini_get('upload_max_filesize')),
    array('حد حجم الطلب الكامل (post_max_size)', ini_bytes((string)ini_get('post_max_size')) >= 8 * 1048576, (string)ini_get('post_max_size')),
    array('عرض الأخطاء مغلق', !DEBUG && !ini_get('display_errors'), DEBUG ? 'DEBUG مفعّل: أغلقه' : 'مغلق'),
);
admin_head('فحص الاستضافة', 'health.php');
?>
<section class="panel">
  <ul class="checks">
    <?php foreach ($checks as $c): ?>
    <li class="check-row <?= $c[1] ? 'is-ok' : 'is-bad' ?>"><span class="dot" aria-hidden="true"></span><span><?= e($c[0]) ?></span><small class="muted"><?= e($c[2]) ?></small></li>
    <?php endforeach; ?>
  </ul>
</section>
<p class="muted small">إذا ظهر بند باللون الأحمر، افتح لوحة الاستضافة (cPanel) وعدّل إعدادات PHP أو تواصل مع دعم الاستضافة.</p>
<?php admin_foot(); ?>
