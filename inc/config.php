<?php
// Harmony Decor — secure runtime configuration.
// Keep all secrets and persistent data out of the public repository.
if (!defined('HD')) { exit; }

define('DATA_DIR', dirname(__DIR__) . '/.data');
define('DB_FILE', DATA_DIR . '/hd_f37ea67fba55bd9a841d.sqlite');
define('UPLOAD_DIR', DATA_DIR . '/uploads');

if (!is_dir(DATA_DIR) && !@mkdir(DATA_DIR, 0700, true) && !is_dir(DATA_DIR)) {
    throw new RuntimeException('Cannot create private .data directory.');
}

// Use a platform secret if configured; otherwise create a persistent private key.
$envAppKey = getenv('HD_APP_KEY');
if (is_string($envAppKey) && preg_match('/^[a-f0-9]{64}$/i', $envAppKey)) {
    $appKey = strtolower($envAppKey);
} else {
    $keyFile = DATA_DIR . '/app.key';
    if (!is_file($keyFile)) {
        $handle = @fopen($keyFile, 'x');
        if ($handle) {
            fwrite($handle, bin2hex(random_bytes(32)));
            fflush($handle);
            @chmod($keyFile, 0600);
            fclose($handle);
        }
    }
    $appKey = is_file($keyFile) ? trim((string)@file_get_contents($keyFile)) : '';
}
if (!preg_match('/^[a-f0-9]{64}$/i', $appKey)) {
    throw new RuntimeException('Cannot initialise private application key in .data.');
}
define('APP_KEY', $appKey);

// Configure HD_SETUP_KEY in the hosting platform's secret settings before first admin setup.
$setupKey = getenv('HD_SETUP_KEY');
define('SETUP_KEY', is_string($setupKey) ? $setupKey : '');

define('SITE_URL', '');
define('TRUST_PROXY', false);
define('ADMIN_IP_ALLOWLIST', array());
define('DEFAULT_LANG', 'ar');
define('DEBUG', false);
