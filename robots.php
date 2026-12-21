<?php
define('HD', true);
require __DIR__ . '/inc/bootstrap.php';
header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: public, max-age=3600');
echo "User-agent: *\n";
echo "Disallow: " . url('admin/') . "\n";
echo "Disallow: " . url('inc/') . "\n";
echo "Disallow: " . url('data/') . "\n";
echo "Allow: /\n\n";
echo 'Sitemap: ' . abs_url('sitemap.php') . "\n";
