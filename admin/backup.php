<?php
define('HD', true);
require __DIR__ . '/../inc/bootstrap.php';
require __DIR__ . '/_layout.php';
$admin = require_admin();

if (is_post()) {
    csrf_verify();
    $tmp = DATA_DIR . '/backup_' . rand_hex(8) . '.tmp';
    $ok = false;
    try {
        db()->exec("VACUUM INTO '" . str_replace("'", "''", $tmp) . "'");
        $ok = is_file($tmp);
    } catch (Throwable $t) {
        $ok = false;
    }
    if (!$ok) {
        $ok = @copy(DB_FILE, $tmp);
    }
    if (!$ok || !is_file($tmp)) {
        flash_set('تعذر إنشاء النسخة الاحتياطية.', 'err');
        redirect('backup.php');
    }
    audit('backup_downloaded', (string)$admin['username']);
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="harmony-backup-' . date('Ymd-His') . '.sqlite"');
    header('Content-Length: ' . filesize($tmp));
    header('X-Content-Type-Options: nosniff');
    readfile($tmp);
    @unlink($tmp);
    exit;
}

admin_head('نسخة احتياطية', 'backup.php');
?>
<section class="panel stack">
  <h2>نسخة من قاعدة البيانات</h2>
  <p>تحتوي على كل النصوص والمشاريع والرسائل والإعدادات. احتفظ بها في مكان آمن وخاص: فهي تتضمن بيانات حساسة.</p>
  <form method="post"><?= csrf_field() ?><button class="btn btn--main" type="submit">تنزيل نسخة احتياطية الآن</button></form>
</section>
<section class="panel stack">
  <h2>الصور</h2>
  <p>الصور محفوظة في المجلد <code dir="ltr">uploads/</code>. لنسخها احتياطياً، حمّل هذا المجلد من مدير الملفات في لوحة الاستضافة أو عبر FTP.</p>
  <p class="muted">يُنصح بأخذ نسخة كاملة (قاعدة البيانات + مجلد uploads) مرة كل شهر على الأقل، وبعد إضافة مشاريع كثيرة.</p>
</section>
<?php admin_foot(); ?>
