<?php
require __DIR__ . '/inc/v2-bootstrap.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: /#contact', true, 303); exit; }
hd_csrf_check();
if (!empty($_POST['website'])) { header('Location: /#contact', true, 303); exit; }
$name=trim((string)($_POST['name']??''));$email=trim((string)($_POST['email']??''));$phone=trim((string)($_POST['phone']??''));$message=trim((string)($_POST['message']??''));
if($name===''||mb_strlen($name)>100||!filter_var($email,FILTER_VALIDATE_EMAIL)||mb_strlen($email)>190||mb_strlen($phone)>30||$message===''||mb_strlen($message)>3000){http_response_code(422);exit('Please check the form fields.');}
$ip=(string)($_SERVER['REMOTE_ADDR']??'unknown');$hash=hash_hmac('sha256',$ip,HD_APP_KEY?:hash('sha256',HD_ROOT));
$rate=hd_db()->prepare('SELECT COUNT(*) FROM contact_attempts WHERE ip_hash=? AND attempted_at>?');$rate->execute([$hash,time()-600]);
if((int)$rate->fetchColumn()>=5){http_response_code(429);header('Retry-After: 600');exit('Too many messages. Please try again later.');}
$ins=hd_db()->prepare('INSERT INTO contact_attempts(ip_hash,attempted_at) VALUES(?,?)');$ins->execute([$hash,time()]);hd_db()->exec('DELETE FROM contact_attempts WHERE attempted_at < '.(time()-86400));
$q=hd_db()->prepare('INSERT INTO messages(name,email,phone,message,ip_hash,created_at) VALUES(?,?,?,?,?,?)');$q->execute([$name,$email,$phone,$message,$hash,time()]);
$_SESSION['flash']=hd_t('وصلتنا رسالتك، شكراً لتواصلك.','Your message has been received. Thank you.');
header('Location: /#contact',true,303);exit;
