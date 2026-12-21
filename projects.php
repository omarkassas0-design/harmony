<?php
define('HD', true);
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';

$serviceId = isset($_GET['service']) && is_string($_GET['service']) ? (int)$_GET['service'] : 0;
$page = isset($_GET['page']) && is_string($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$per = 12;

$where = 'p.visible = 1';
$params = array();
if ($serviceId > 0) {
    $where .= ' AND p.service_id = ?';
    $params[] = $serviceId;
}
$total = (int)val('SELECT COUNT(*) FROM projects p WHERE ' . $where, $params);
$pages = max(1, (int)ceil($total / $per));
$page = min($page, $pages);
$list = rows(project_select_sql() . ' WHERE ' . $where . ' ORDER BY p.featured DESC, p.id DESC LIMIT ' . $per . ' OFFSET ' . (($page - 1) * $per), $params);
$cats = rows('SELECT s.* FROM services s WHERE s.visible = 1 AND EXISTS (SELECT 1 FROM projects p WHERE p.service_id = s.id AND p.visible = 1) ORDER BY s.sort, s.id');

$q = array();
if ($serviceId > 0) {
    $q['service'] = $serviceId;
}
public_head(array(
    'title' => sl('sec_projects_title') . ' | ' . sl('brand_name'),
    'desc' => sl('sec_projects_intro') !== '' ? sl('sec_projects_intro') : sl('seo_description'),
    'path' => 'projects.php',
    'query' => $q,
    'body' => 'page-projects',
));
?>
<section class="page-head">
  <div class="wrap">
    <h1><?= e(sl('sec_projects_title')) ?></h1>
    <?php if (sl('sec_projects_intro') !== ''): ?><p><?= e(sl('sec_projects_intro')) ?></p><?php endif; ?>
    <?php if ($cats): ?>
    <nav class="filters" aria-label="<?= e(sl('sec_projects_title')) ?>">
      <a class="filter<?= $serviceId === 0 ? ' is-on' : '' ?>" href="<?= e(lurl('projects.php')) ?>"<?= $serviceId === 0 ? ' aria-current="page"' : '' ?>><?= e(t('all')) ?></a>
      <?php foreach ($cats as $c): ?>
      <a class="filter<?= $serviceId === (int)$c['id'] ? ' is-on' : '' ?>" href="<?= e(lurl('projects.php', array('service' => (int)$c['id']))) ?>"<?= $serviceId === (int)$c['id'] ? ' aria-current="page"' : '' ?>><?= e(loc($c, 'title')) ?></a>
      <?php endforeach; ?>
    </nav>
    <?php endif; ?>
  </div>
</section>

<section class="section section--stone section--flush">
  <div class="wrap">
    <?php if ($list): ?>
    <div class="cards">
      <?php foreach ($list as $p): ?>
      <?= project_card_html($p) ?>
      <?php endforeach; ?>
    </div>
    <?php if ($pages > 1): ?>
    <nav class="pager" aria-label="<?= e(t('page')) ?>">
      <?php if ($page > 1): ?><a class="btn btn--dark" href="<?= e(lurl('projects.php', $q + array('page' => $page - 1))) ?>"><?= e(t('prev')) ?></a><?php endif; ?>
      <span class="pager__now"><?= e(t('page')) ?> <?= (int)$page ?> / <?= (int)$pages ?></span>
      <?php if ($page < $pages): ?><a class="btn btn--dark" href="<?= e(lurl('projects.php', $q + array('page' => $page + 1))) ?>"><?= e(t('next')) ?></a><?php endif; ?>
    </nav>
    <?php endif; ?>
    <?php else: ?>
    <p class="empty"><?= e(t('no_projects')) ?></p>
    <?php endif; ?>
  </div>
</section>
<?php public_foot(); ?>
