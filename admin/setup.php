<?php
define('HD', true);
require __DIR__ . '/../inc/bootstrap.php';
require __DIR__ . '/_layout.php';
check_admin_ip();
send_security_headers(true);
admin_session_start();

$exists = (int)val('SELECT COUNT(*) FROM admins') > 0;
$resetFlag = DATA_DIR . '/reset.flag';
$resetMode = $exists && is_file($resetFlag);
if ($exists && !$resetMode) {
    plain_head('الإعداد مغلق');
    echo '<h1>تم الإعداد مسبقاً</h1><p>حساب الأدمن موجود. <a href="login.php">اذهب إلى تسجيل الدخول</a>.</p>';
    plain_foot();
    exit;
}

$error = '';
$username = '';
if (is_post()) {
    csrf_verify();
    $key = is_string($_POST['setup_key'] ?? null) ? trim((string)$_POST['setup_key']) : '';
    $username = clean_str($_POST['username'] ?? '', 32);
    $p1 = is_string($_POST['password'] ?? null) ? (string)$_POST['password'] : '';
    $p2 = is_string($_POST['password2'] ?? null) ? (string)$_POST['password2'] : '';
    $ipKey = 'setup:' . client_ip();

    if (throttle_blocked($ipKey, 6, 1800)) {
        $error = 'محاولات كثيرة. انتظر نصف ساعة.';
    } elseif (!hash_equals(SETUP_KEY, $key)) {
        throttle_hit($ipKey, 6, 1800);
        usleep(random_int(300000, 600000));
        $error = 'مفتاح الإعداد غير صحيح. راجع قيمة HD_SETUP_KEY في إعدادات متغيرات البيئة للاستضافة.';
    } elseif (!preg_match('/^[A-Za-z0-9_.\-]{3,32}$/', $username)) {
        $error = 'اسم المستخدم: من 3 إلى 32 حرفاً إنجليزياً أو أرقاماً (يُسمح بـ . _ -).';
    } elseif ($p1 !== $p2) {
        $error = 'كلمتا السر غير متطابقتين.';
    } elseif (($why = password_problem($p1, $username)) !== '') {
        $error = $why;
    } else {
        if ($resetMode) {
            run('DELETE FROM admins');
            run('DELETE FROM throttle');
        }
        run('INSERT INTO admins(username, password_hash, created_at) VALUES(?,?,?)', array($username, hash_password($p1), time()));
        if ($resetMode) {
            @unlink($resetFlag);
        }
        audit($resetMode ? 'admin_reset' : 'admin_created', $username);
        flash_set('تم إنشاء الحساب. سجّل الدخول الآن.');
        redirect('login.php');
    }
}

plain_head('الإعداد الأول');
?>
<h1><?= $resetMode ? 'إعادة تعيين حساب الأدمن' : 'الإعداد الأول' ?></h1>
<p class="muted">أنشئ حساب مدير الموقع. استخدم كلمة سر طويلة (12 حرفاً أو أكثر) وفريدة.</p>
<?php if ($error !== ''): ?><div class="flash flash--err" role="alert"><?= e($error) ?></div><?php endif; ?>
<form method="post" autocomplete="off" class="stack">
  <?= csrf_field() ?>
  <label class="f"><span>مفتاح الإعداد (HD_SETUP_KEY من إعدادات الاستضافة)</span>
    <input name="setup_key" type="text" required dir="ltr" autocomplete="off"></label>
  <label class="f"><span>اسم المستخدم</span>
    <input name="username" type="text" value="<?= e($username) ?>" required dir="ltr" autocomplete="off"></label>
  <label class="f"><span>كلمة السر</span>
    <input name="password" type="password" required minlength="12" dir="ltr" autocomplete="new-password"></label>
  <label class="f"><span>تأكيد كلمة السر</span>
    <input name="password2" type="password" required minlength="12" dir="ltr" autocomplete="new-password"></label>
  <button class="btn btn--main" type="submit">إنشاء الحساب</button>
</form>
<?php plain_foot(); ?>
