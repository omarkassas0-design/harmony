<?php
define('HD', true);
require __DIR__ . '/../inc/bootstrap.php';
require __DIR__ . '/_layout.php';
check_admin_ip();
send_security_headers(true);
admin_session_start();

if ((int)val('SELECT COUNT(*) FROM admins') === 0) {
    redirect('setup.php');
}
if (admin_user()) {
    redirect('index.php');
}

function dummy_hash(): string
{
    static $h = null;
    if ($h === null) {
        $h = hash_password('dummy-' . APP_KEY);
    }
    return $h;
}

$error = '';
$username = '';
if (is_post()) {
    csrf_verify();
    $username = clean_str($_POST['username'] ?? '', 64);
    $pass = is_string($_POST['password'] ?? null) ? (string)$_POST['password'] : '';
    $code = is_string($_POST['code'] ?? null) ? (string)$_POST['code'] : '';
    $ip = client_ip();
    $kIp = 'login:ip:' . $ip;
    $kUser = 'login:u:' . strtolower($username);

    if (throttle_blocked($kIp, 10, 900) || throttle_blocked($kUser, 5, 900)) {
        $error = 'محاولات كثيرة. انتظر 15 دقيقة ثم أعد المحاولة.';
    } else {
        $a = row('SELECT * FROM admins WHERE username = ?', array($username));
        $hash = $a ? (string)$a['password_hash'] : dummy_hash();
        $ok = password_verify($pass, $hash) && $a !== null;
        if ($ok && (int)$a['totp_enabled'] === 1) {
            $ok = totp_verify(secret_open((string)$a['totp_secret']), $code);
        }
        if (!$ok) {
            throttle_hit($kIp, 10, 900);
            throttle_hit($kUser, 5, 900);
            usleep(random_int(300000, 700000));
            audit('login_failed', substr($username, 0, 32));
            $error = 'بيانات الدخول غير صحيحة.';
        } else {
            admin_login_session($a);
            run('UPDATE admins SET last_login = ? WHERE id = ?', array(time(), (int)$a['id']));
            if (password_rehash_needed($hash)) {
                run('UPDATE admins SET password_hash = ? WHERE id = ?', array(hash_password($pass), (int)$a['id']));
            }
            throttle_clear($kUser);
            audit('login_ok', (string)$a['username']);
            redirect('index.php');
        }
    }
}

plain_head('تسجيل الدخول');
?>
<h1>تسجيل الدخول</h1>
<?= flash_html() ?>
<?php if ($error !== ''): ?><div class="flash flash--err" role="alert"><?= e($error) ?></div><?php endif; ?>
<form method="post" autocomplete="off" class="stack">
  <?= csrf_field() ?>
  <label class="f"><span>اسم المستخدم</span>
    <input name="username" type="text" value="<?= e($username) ?>" required autocomplete="username" autofocus dir="ltr"></label>
  <label class="f"><span>كلمة السر</span>
    <input name="password" type="password" required autocomplete="current-password" dir="ltr"></label>
  <label class="f"><span>رمز التحقق (فقط إذا فعّلت التحقق بخطوتين)</span>
    <input name="code" type="text" inputmode="numeric" pattern="[0-9 ]*" maxlength="7" autocomplete="one-time-code" dir="ltr"></label>
  <button class="btn btn--main" type="submit">دخول</button>
</form>
<?php plain_foot(); ?>
