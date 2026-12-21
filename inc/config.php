<?php
// Harmony Decor — site configuration.
// Keep this file private. Never share APP_KEY or SETUP_KEY.
if (!defined('HD')) { exit; }

// Secret used to sign form tokens and encrypt the 2FA secret. Do not change after setup
// (changing it only disables 2FA codes and contact-form tokens issued before the change).
define('APP_KEY', '14787251128c44f84c5ecdaddd55bf2e6d0eff069f969ce4c46f78716795acdf');

// One-time key required by admin/setup.php to create the first admin account.
define('SETUP_KEY', 'C77tB3bwlq5oUW_7s2g55nfK');

// Where the database and logs live. For maximum safety move the "data" folder OUTSIDE
// public_html and change this path (the folder must be writable by PHP).
define('DATA_DIR', dirname(__DIR__) . '/data');
define('DB_FILE', DATA_DIR . '/hd_f37ea67fba55bd9a841d.sqlite');

// Uploaded images (must be writable by PHP).
define('UPLOAD_DIR', dirname(__DIR__) . '/uploads');

// Full site address, e.g. 'https://www.example.com'. Leave empty to detect automatically.
define('SITE_URL', '');

// Set to true ONLY if the site sits behind Cloudflare / a reverse proxy that sets the real visitor IP.
define('TRUST_PROXY', false);

// Optional: restrict the admin panel to specific IP addresses, e.g. ['203.0.113.10'].
// Leave empty to allow any IP (the login is still protected).
define('ADMIN_IP_ALLOWLIST', []);

// Default language when the visitor has no preference: 'ar' or 'en'.
define('DEFAULT_LANG', 'ar');

// Show PHP errors on screen (development only). Keep false on a live website.
define('DEBUG', false);
