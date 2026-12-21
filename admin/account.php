<?php
define('HD', true);
require __DIR__ . '/../inc/bootstrap.php';
require __DIR__ . '/_layout.php';
$admin = require_admin();

if (is_post()) {
    csrf_verify();
    $do = is_string($_POST['do'] ?? null) ? $_POST['do'] : '';
    $cur = is_string($_POST['current'] ?? null) ? (string)$_POST['current'] : '';
    $fresh = row('SELECT * FROM admins WHERE id = ?', array((int)$admin['id']));
    $ipKey = 'acct:' . (int)$admin['id'];

    $needPassword = in_array($do, array('password', 'username', 'totp_disable'), true);
    if ($needPassword) {
        if (throttle_blocked($ipKey, 6, 900)) {
            flash_set('محاولات كثيرة. انتظر 15 دقيقة.', 'err');
            redirect('account.php');
        }
        if (!password_verify($cur, (string)$fresh['password_hash'])) {
            throttle_hit($ipKey, 6, 900);
            audit('acct_bad_password', (string)$admin['username']);
            flash_set('كلمة السر الحالية غير صحيحة.', 'err');
            redirect('account.php');
        }
    }

    if ($do === 'password') {
        $n1 = is_string($_POST['new'] ?? null) ? (string)$_POST['new'] : '';
        $n2 = is_string($_POST['new2'] ?? null) ? (string)$_POST['new2'] : '';
        $why = password_problem($n1, (string)$fresh['username']);
        if ($n1 !== $n2) {
            flash_set('كلمتا السر الجديدتان غير متطابقتين.', 'err');
        } elseif ($why !== '') {
            flash_set($why, 'err');
        } else {
            run('UPDATE admins SET password_hash = ? WHERE id = ?', array(hash_password($n1), (int)$admin['id']));
            session_regenerate_id(true);
            audit('password_changed', (string)$admin['username']);
            flash_set('تم تغيير كلمة السر.');
        }
    } elseif ($do === 'username') {
        $nu = clean_str($_POST['username'] ?? '', 32);
        if (!preg_match('/^[A-Za-z0-9_.\-]{3,32}$/', $nu)) {
            flash_set('اسم المستخدم: من 3 إلى 32 حرفاً إنجليزياً أو أرقاماً.', 'err');
        } elseif (val('SELECT 1 FROM admins WHERE username = ? AND id <> ?', array($nu, (int)$admin['id']))) {
            flash_set('اسم المستخدم مستخدم مسبقاً.', 'err');
        } else {
            run('UPDATE admins SET username = ? WHERE id = ?', array($nu, (int)$admin['id']));
            audit('username_changed', $nu);
            flash_set('تم تغيير اسم المستخدم.');
        }
    } elseif ($do === 'totp_start') {
        $_SESSION['totp_pending'] = totp_new_secret();
    } elseif ($do === 'totp_cancel') {
        unset($_SESSION['totp_pending']);
    } elseif ($do === 'totp_confirm') {
        $pending = (string)($_SESSION['totp_pending'] ?? '');
        $code = is_string($_POST['code'] ?? null) ? (string)$_POST['code'] : '';
        if ($pending !== '' && totp_verify($pending, $code)) {
            run('UPDATE admins SET totp_secret = ?, totp_enabled = 1 WHERE id = ?', array(secret_seal($pending), (int)$admin['id']));
            unset($_SESSION['totp_pending']);
            audit('totp_enabled', (string)$admin['username']);
            flash_set('تم تفعيل التحقق بخطوتين. ستحتاج الرمز عند كل تسجيل دخول.');
        } else {
            flash_set('الرمز غير صحيح. تأكد من ساعة هاتفك وأعد المحاولة.', 'err');
        }
    } elseif ($do === 'totp_disable') {
        run("UPDATE admins SET totp_secret = '', totp_enabled = 0 WHERE id = ?", array((int)$admin['id']));
        audit('totp_disabled', (string)$admin['username']);
        flash_set('تم إيقاف التحقق بخطوتين.');
    }
    redirect('account.php');
}

$pending = (string)($_SESSION['totp_pending'] ?? '');
$log = rows('SELECT * FROM audit ORDER BY id DESC LIMIT 15');
admin_head('الحساب والأمان', 'account.php');
?>
<section class="panel stack">
  <h2>تغيير كلمة السر</h2>
  <form method="post" class="stack" autocomplete="off">
    <?= csrf_field() ?><input type="hidden" name="do" value="password">
    <label class="f"><span>كلمة السر الحالية</span><input type="password" name="current" required dir="ltr" autocomplete="current-password"></label>
    <label class="f"><span>كلمة السر الجديدة (12 حرفاً فأكثر، أحرف وأرقام)</span><input type="password" name="new" required minlength="12" dir="ltr" autocomplete="new-password"></label>
    <label class="f"><span>تأكيد كلمة السر الجديدة</span><input type="password" name="new2" required minlength="12" dir="ltr" autocomplete="new-password"></label>
    <div><button class="btn btn--main" type="submit">تغيير كلمة السر</button></div>
  </form>
</section>

<section class="panel stack">
  <h2>اسم المستخدم</h2>
  <p class="muted">الحالي: <strong dir="ltr"><?= e($admin['username']) ?></strong></p>
  <form method="post" class="stack" autocomplete="off">
    <?= csrf_field() ?><input type="hidden" name="do" value="username">
    <label class="f"><span>اسم المستخدم الجديد</span><input type="text" name="username" required dir="ltr" autocomplete="off"></label>
    <label class="f"><span>كلمة السر الحالية للتأكيد</span><input type="password" name="current" required dir="ltr" autocomplete="current-password"></label>
    <div><button class="btn btn--main" type="submit">تغيير الاسم</button></div>
  </form>
</section>

<section class="panel stack">
  <h2>التحقق بخطوتين (موصى به)</h2>
  <?php if ((int)$admin['totp_enabled'] === 1): ?>
    <p>الحالة: <strong class="ok">مفعّل</strong>. يُطلب رمز من تطبيق المصادقة عند كل دخول.</p>
    <form method="post" class="stack" data-confirm="إيقاف التحقق بخطوتين يقلل حماية حسابك. هل أنت متأكد؟">
      <?= csrf_field() ?><input type="hidden" name="do" value="totp_disable">
      <label class="f"><span>كلمة السر الحالية للتأكيد</span><input type="password" name="current" required dir="ltr" autocomplete="current-password"></label>
      <div><button class="btn btn--danger" type="submit">إيقاف التحقق بخطوتين</button></div>
    </form>
  <?php elseif ($pending !== ''): ?>
    <ol class="steps">
      <li>ثبّت تطبيق مصادقة على هاتفك (Google Authenticator أو Microsoft Authenticator أو Aegis).</li>
      <li>اختر «إضافة حساب» ثم «إدخال مفتاح يدوياً»، وأدخل هذا المفتاح:
        <code class="secret" dir="ltr"><?= e(trim(chunk_split($pending, 4, ' '))) ?></code>
        <small class="muted">النوع: يعتمد على الوقت (Time-based). اسم الحساب: أي اسم تريده.</small></li>
      <li>اكتب الرمز المكوّن من 6 أرقام الذي يظهر في التطبيق:</li>
    </ol>
    <form method="post" class="row" autocomplete="off">
      <?= csrf_field() ?><input type="hidden" name="do" value="totp_confirm">
      <input type="text" name="code" inputmode="numeric" pattern="[0-9 ]*" maxlength="7" required dir="ltr" placeholder="123456" autocomplete="one-time-code">
      <button class="btn btn--main" type="submit">تأكيد وتفعيل</button>
    </form>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="do" value="totp_cancel"><button class="btn btn--line" type="submit">إلغاء</button></form>
  <?php else: ?>
    <p>الحالة: غير مفعّل. التفعيل يمنع الدخول حتى لو عرف أحدٌ كلمة السر.</p>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="do" value="totp_start"><button class="btn btn--main" type="submit">تفعيل التحقق بخطوتين</button></form>
  <?php endif; ?>
</section>

<section class="panel">
  <h2>آخر العمليات الأمنية</h2>
  <div class="table-wrap">
    <table class="table">
      <thead><tr><th>الوقت</th><th>العملية</th><th>المستخدم</th><th>العنوان IP</th></tr></thead>
      <tbody>
        <?php foreach ($log as $r): ?>
        <tr><td><?= e(format_date((int)$r['ts'])) ?></td><td><?= e($r['action']) ?></td><td dir="ltr"><?= e($r['admin']) ?></td><td dir="ltr"><?= e($r['ip']) ?></td></tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
<?php admin_foot(); ?>
