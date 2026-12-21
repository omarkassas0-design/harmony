<?php
define('HD', true);
require __DIR__ . '/inc/bootstrap.php';
header('Content-Type: application/xml; charset=utf-8');
header('Cache-Control: public, max-age=3600');
$out = array();
foreach (array('ar', 'en') as $l) {
    $out[] = array(abs_url('index.php') . '?lang=' . $l, '');
    $out[] = array(abs_url('projects.php') . '?lang=' . $l, '');
}
foreach (rows('SELECT slug, created_at FROM projects WHERE visible = 1 ORDER BY id DESC') as $r) {
    foreach (array('ar', 'en') as $l) {
        $out[] = array(abs_url('project.php') . '?slug=' . rawurlencode($r['slug']) . '&lang=' . $l, date('Y-m-d', (int)$r['created_at'] ?: time()));
    }
}
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach ($out as $u) {
    echo '  <url><loc>' . htmlspecialchars($u[0], ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</loc>';
    if ($u[1] !== '') {
        echo '<lastmod>' . $u[1] . '</lastmod>';
    }
    echo "</url>\n";
}
echo '</urlset>';
