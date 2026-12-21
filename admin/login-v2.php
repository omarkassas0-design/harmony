<?php
require __DIR__ . '/../inc/v2-bootstrap.php';
if (!empty($_SESSION['admin_id'])) { header('Location: /admin/index-v2.php'); exit; }
$error='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
 hd_csrf_check();$user=trim((string)($_POST['username']??''));$pass=(string)($_POST['password']??'');
 $q=hd_db()->prepare('SELECT id,password_hash FROM admins WHERE username=?');$q->execute([$user]);$a=$q->fetch();
 if ($a && password_verify($pass,$a['password_hash'])) { if(password_needs_rehash($a['password_hash'],PASSWORD_DEFAULT)){ $u=hd_db()->prepare('UPDATE admins SET password_hash=? WHERE id=?');$u->execute([password_hash($pass,PASSWORD_DEFAULT),$a['id']]); } session_regenerate_id(true);$_SESSION['admin_id']=(int)$a['id'];$_SESSION['login_at']=time();header('Location: /admin/index-v2.php',true,303);exit; }
 usleep(350000);$error='Invalid username or password.';
}
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Admin sign in · Harmony</title><link rel="stylesheet" href="/assets/css/v2.css"></head><body class="admin-shell"><form class="admin-card" method="post"><div class="eyebrow">HARMONY DECOR / PRIVATE</div><h1>Welcome back.</h1><p>Sign in to manage your studio website.</p><?php if($error):?><div class="notice"><?=hd_e($error)?></div><?php endif;?><input type="hidden" name="_csrf" value="<?=hd_e(hd_csrf())?>"><label>Username</label><input class="field" name="username" autocomplete="username" required maxlength="32"><label>Password</label><input class="field" name="password" type="password" autocomplete="current-password" required><button class="button" style="margin-top:24px">Sign in ↗</button></form></body></html>
