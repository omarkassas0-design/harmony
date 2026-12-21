<?php
require __DIR__ . '/../inc/v2-bootstrap.php';
if ((int)hd_db()->query('SELECT COUNT(*) FROM admins')->fetchColumn()>0) { http_response_code(404); exit('Setup closed.'); }
if (HD_SETUP_KEY==='' || strlen(HD_SETUP_KEY)<32) { http_response_code(503); exit('Set a strong HD_SETUP_KEY secret (at least 32 characters) in your hosting environment before setup.'); }
$error='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
 hd_csrf_check();$key=(string)($_POST['setup_key']??'');$user=trim((string)($_POST['username']??''));$pass=(string)($_POST['password']??'');
 if (!hash_equals(HD_SETUP_KEY,$key)) $error='Invalid setup key.';
 elseif (!preg_match('/^[A-Za-z0-9_.-]{3,32}$/',$user)) $error='Username must be 3–32 safe characters.';
 elseif (strlen($pass)<14 || strlen($pass)>200) $error='Use a password of at least 14 characters.';
 else { $st=hd_db()->prepare('INSERT INTO admins(username,password_hash,created_at) VALUES(?,?,?)');$st->execute([$user,password_hash($pass,PASSWORD_DEFAULT),time()]);session_regenerate_id(true);$_SESSION['admin_id']=(int)hd_db()->lastInsertId();$_SESSION['last_activity']=time();$_SESSION['csrf']=bin2hex(random_bytes(32));header('Location: /admin/index-v2.php',true,303);exit; }
}
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Initial setup · Harmony</title><link rel="stylesheet" href="/assets/css/v2.css"></head><body class="admin-shell"><form class="admin-card" method="post"><div class="eyebrow">PRIVATE ADMIN AREA</div><h1>Initial setup</h1><p>Create the first administrator. This page closes automatically after setup.</p><?php if($error):?><div class="notice"><?=hd_e($error)?></div><?php endif;?><input type="hidden" name="_csrf" value="<?=hd_e(hd_csrf())?>"><label>Setup secret</label><input class="field" name="setup_key" required type="password"><label>Username</label><input class="field" name="username" required maxlength="32"><label>Password (14+ characters)</label><input class="field" name="password" required type="password" minlength="14"><button class="button" style="margin-top:24px">Create administrator ↗</button></form></body></html>
