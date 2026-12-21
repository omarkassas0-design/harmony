<?php
if (!defined('HD')) {
    define('HD', true);
}
if (version_compare(PHP_VERSION, '7.4.0', '<')) {
    http_response_code(500);
    exit('This website needs PHP 7.4 or newer. Please select a newer PHP version in your hosting control panel.');
}

require_once __DIR__ . '/config.php';

mb_internal_encoding('UTF-8');
date_default_timezone_set('Asia/Damascus');
error_reporting(E_ALL);
ini_set('display_errors', DEBUG ? '1' : '0');
ini_set('log_errors', '1');
if (!is_dir(DATA_DIR . '/logs')) {
    @mkdir(DATA_DIR . '/logs', 0750, true);
}
ini_set('error_log', DATA_DIR . '/logs/php-error.log');

set_exception_handler(function ($ex) {
    error_log('Uncaught: ' . get_class($ex) . ': ' . $ex->getMessage() . ' @ ' . $ex->getFile() . ':' . $ex->getLine());
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=utf-8');
    }
    echo '<!doctype html><meta charset="utf-8"><title>Error</title><body style="font-family:sans-serif;padding:2rem">'
        . '<h1>حدث خطأ غير متوقع / Something went wrong</h1><p>الرجاء المحاولة لاحقاً. / Please try again later.</p>';
    if (DEBUG) {
        echo '<pre>' . htmlspecialchars((string)$ex, ENT_QUOTES, 'UTF-8') . '</pre>';
    }
    exit;
});

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/security.php';
require_once __DIR__ . '/lang.php';
require_once __DIR__ . '/image.php';

/** Only these HTTP methods are ever needed. */
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if (!in_array($method, array('GET', 'HEAD', 'POST'), true)) {
    http_response_code(405);
    header('Allow: GET, HEAD, POST');
    exit;
}

/** Call at the top of every public page. */
function public_boot(): void
{
    send_security_headers(false);
    current_lang(); // sets the language cookie when ?lang= is used
}
