<?php
define('HD', true);
require __DIR__ . '/inc/bootstrap.php';

$rel = $_GET['f'] ?? '';
if (!is_string($rel) || !preg_match('#^(projects|site)/[A-Za-z0-9._-]+$#', $rel)) {
    http_response_code(404);
    exit;
}
$root = realpath(UPLOAD_DIR);
$file = realpath(UPLOAD_DIR . DIRECTORY_SEPARATOR . $rel);
if ($root === false || $file === false || strpos($file, $root . DIRECTORY_SEPARATOR) !== 0 || !is_file($file)) {
    http_response_code(404);
    exit;
}
$mime = function_exists('mime_content_type') ? mime_content_type($file) : '';
$allowed = array('image/jpeg', 'image/png', 'image/webp', 'image/gif');
if (!in_array($mime, $allowed, true)) {
    http_response_code(404);
    exit;
}
header('Content-Type: ' . $mime);
header('X-Content-Type-Options: nosniff');
header('Cache-Control: public, max-age=86400');
header('Content-Length: ' . filesize($file));
readfile($file);
