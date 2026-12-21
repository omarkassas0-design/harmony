<?php
require __DIR__ . '/inc/v2-bootstrap.php';
$rel=$_GET['f']??'';
if(!is_string($rel)||!preg_match('#^(projects|site)/[A-Za-z0-9_-]+\.(?:webp|jpg|jpeg|png)$#i',$rel)){http_response_code(404);exit;}
$base=realpath(HD_UPLOADS);$file=realpath(HD_UPLOADS.DIRECTORY_SEPARATOR.$rel);
if($base===false||$file===false||!str_starts_with($file,$base.DIRECTORY_SEPARATOR)||!is_file($file)){http_response_code(404);exit;}
$mime=(new finfo(FILEINFO_MIME_TYPE))->file($file);
$types=['image/jpeg','image/png','image/webp'];
if(!in_array($mime,$types,true)){http_response_code(404);exit;}
header('Content-Type: '.$mime);header('X-Content-Type-Options: nosniff');header('Cache-Control: public, max-age=86400, immutable');header('Content-Length: '.(string)filesize($file));readfile($file);
