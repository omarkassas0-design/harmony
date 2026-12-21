<?php
declare(strict_types=1);
/**
 * Harmony Decor v2 — runtime configuration.
 * Set HD_SETUP_KEY and HD_APP_KEY as host secrets where possible.
 */
if (!defined('HD_V2')) { http_response_code(404); exit; }
define('HD_ROOT', dirname(__DIR__));
define('HD_STORAGE', getenv('HD_STORAGE_PATH') ?: (HD_ROOT . '/.data'));
define('HD_DB', HD_STORAGE . '/harmony.sqlite');
define('HD_UPLOADS', HD_STORAGE . '/uploads');
define('HD_SETUP_KEY', (string)(getenv('HD_SETUP_KEY') ?: ''));
$appKey = (string)(getenv('HD_APP_KEY') ?: '');
if ($appKey !== '' && !preg_match('/^[a-f0-9]{64}$/i', $appKey)) {
    throw new RuntimeException('HD_APP_KEY must be 64 hexadecimal characters.');
}
define('HD_APP_KEY', $appKey);
define('HD_DEBUG', false);
define('HD_BRAND', 'Harmony Decor');
if (!is_dir(HD_STORAGE) && !mkdir(HD_STORAGE, 0700, true) && !is_dir(HD_STORAGE)) {
    throw new RuntimeException('Private storage is not writable.');
}
if (!is_dir(HD_UPLOADS) && !mkdir(HD_UPLOADS, 0700, true) && !is_dir(HD_UPLOADS)) {
    throw new RuntimeException('Private uploads directory is not writable.');
}
