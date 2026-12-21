<?php
define('HD', true);
require __DIR__ . '/../inc/bootstrap.php';
require __DIR__ . '/_layout.php';
$admin = require_admin();

$counts = array(
    'المشاريع' => array((int)val('SELECT COUNT(*) FROM projects'), 'projects.php'),
    'الخدمات' => array((int)val('SELECT COUNT(*) FROM services'), 'services.php'),
    'المهارات' => array((int)val('SELECT COUNT(*) FROM skills'), 'skills.php'),
    'رسائل غير مقروءة' => array((int)val('SELECT COUNT(*) FROM messages WHERE is_read = 0'), 'messages.php'),
);

$warn = array();
if (!is_https()) {
    $warn[] = 'الموقع يعمل بدون HTTPS. فعّل شهادة SSL من لوحة الاستضافة، فهي ضرورية لحماية كلمة السر.';
}
if (!function_exists('imagecreatefromstring')) {
    $warn[] = 'مكتبة GD غير مفعلة على الاستضافة، لذلك لن تُضغط الصور تلقائياً. فعّلها من إعدادات PHP.';
}
if (!is_writable(UPLOAD_DIR)) {
    $warn[] = 'مجلد uploads غير قابل للكتابة، لن تستطيع رفع الصور. اضبط صلاحياته على 755 أو 775.';
}
if (!is_writable(DATA_DIR)) {
    $warn[] = 'مجلد data غير قابل للكتابة. اضبط صلاحياته.';
}
if (is_file(__DIR__ . '/setup.php') && !defined('KEEP_SETUP')) {
    // setup.php is harmless once an admin exists (it refuses to run), but we remind the owner anyway.
    $warn[] = 'اختياري: بعد الانتهاء يمكنك حذف الملف admin/setup.php لمزيد من الأمان (إن احتجت لاحقاً لإعادة تعيين الحساب أعد رفعه).';
}
if ((int)$admin['totp_enabled'] !== 1) {
    $warn[] = 'يُنصح بتفعيل التحقق بخطوتين من صفحة «الحساب والأمان».';
}

admin_head('الرئيسية', 'index.php');
?>
<div class="grid-stats">
  <?php foreach ($counts as $label => $c): ?>
  <a class="stat" href="<?= e($c[1]) ?>"><strong><?= (int)$c[0] ?></strong><span><?= e($label) ?></span></a>
  <?php endforeach; ?>
</div>

<?php foreach ($warn as $w): ?><div class="flash flash--warn"><?= e($w) ?></div><?php endforeach; ?>

<section class="panel">
  <h2>ابدأ من هنا</h2>
  <ul class="todo">
    <li><a href="settings.php">إعدادات الموقع</a> — الاسم، النبذة، التواصل، السوشيال، الشعار والألوان.</li>
    <li><a href="projects.php?a=new">إضافة مشروع جديد</a> — بالصور والوصف بالعربي والإنجليزي.</li>
    <li><a href="services.php">الخدمات</a> — عدّل أو أضف أو احذف أي خدمة.</li>
    <li><a href="skills.php">المهارات</a> و<a href="stats.php">الأرقام</a> و<a href="testimonials.php">آراء العملاء</a> — تظهر في الموقع فور إضافتها.</li>
  </ul>
</section>
<p class="muted small">وقت الدخول: <?= (int)$admin['last_login'] > 0 ? e(format_date((int)$admin['last_login'])) : '—' ?></p>
<?php admin_foot(); ?>
