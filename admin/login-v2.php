<?php
require __DIR__ . '/../inc/v2-bootstrap.php';
if (!empty($_SESSION['admin_id'])) { header('Location: /admin/index-v2.php'); exit; }
$error='';
$ip=(string)($_SERVER['REMOTE_ADDR']??'unknown');
$ipHash=hash_hmac('sha256',$ip,HD_APP_KEY ?: hash('sha256',HD_ROOT));
$rate=hd_db()->prepare('SELECT COUNT(*) FROM auth_attempts WHERE ip_hash=? AND attempted_at>?');$rate->execute([$ipHash,time()-900]);
$blocked=(int)$rate->fetchColumn()>=8;
if ($_SERVER['REQUEST_METHOD']==='POST' && !$blocked) {
 hd_csrf_check();$user=trim((string)($_POST['username']??''));$pass=(string)($_POST['password']??'');
 $q=hd_db()->prepare('SELECT id,password_hash FROM admins WHERE username=?');$q->execute([$user]);$a=$q->fetch();
 $valid=password_verify($pass,$a['password_hash'] ?? '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.');
 if ($a && $valid) { if(password_needs_rehash($a['password_hash'],PASSWORD_DEFAULT)){ $u=hd_db()->prepare('UPDATE admins SET password_hash=? WHERE id=?');$u->execute([password_hash($pass,PASSWORD_DEFAULT),$a['id']]); } session_regenerate_id(true);$_SESSION['admin_id']=(int)$a['id'];$_SESSION['login_at']=time();$_SESSION['last_activity']=time();$_SESSION['csrf']=bin2hex(random_bytes(32));header('Location: /admin/index-v2.php',true,303);exit; }
 $ins=hd_db()->prepare('INSERT INTO auth_attempts(ip_hash,attempted_at) VALUES(?,?)');$ins->execute([$ipHash,time()]);hd_db()->exec('DELETE FROM auth_attempts WHERE attempted_at < '.(time()-86400));usleep(350000);$error='Invalid username or password.';
}
if($blocked){$error='Too many attempts. Try again in 15 minutes.';}
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Admin sign in · Harmony</title><link rel="stylesheet" href="/assets/css/v2.css"></head><body class="admin-shell"><form class="admin-card" method="post"><div class="eyebrow">HARMONY DECOR / PRIVATE</div><h1>Welcome back.</h1><p>Sign in to manage your studio website.</p><?php if($error):?><div class="notice"><?=hd_e($error)?></div><?php endif;?><input type="hidden" name="_csrf" value="<?=hd_e(hd_csrf())?>"><label>Username</label><input class="field" name="username" autocomplete="username" required maxlength="32"><label>Password</label><input class="field" name="password" type="password" autocomplete="current-password" required><button class="button" style="margin-top:24px">Sign in ↗</button></form></body></html>
