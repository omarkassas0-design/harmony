<?php
define('HD', true);
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';

$slug = isset($_GET['slug']) && is_string($_GET['slug']) ? $_GET['slug'] : '';
if (!preg_match('/^[a-z0-9\-]{1,80}$/', $slug)) {
    render_404();
    exit;
}
$p = row('SELECT * FROM projects WHERE slug = ? AND visible = 1', array($slug));
if (!$p) {
    render_404();
    exit;
}
$images = rows('SELECT * FROM project_images WHERE project_id = ? ORDER BY sort, id', array((int)$p['id']));
$service = (int)$p['service_id'] > 0 ? row('SELECT * FROM services WHERE id = ?', array((int)$p['service_id'])) : null;
$prev = row('SELECT slug, title_ar, title_en FROM projects WHERE visible = 1 AND id < ? ORDER BY id DESC LIMIT 1', array((int)$p['id']));
$next = row('SELECT slug, title_ar, title_en FROM projects WHERE visible = 1 AND id > ? ORDER BY id ASC LIMIT 1', array((int)$p['id']));
$links = contact_links();
$title = loc($p, 'title');
$desc = loc($p, 'desc');
$loc = loc($p, 'location');
$statusLabel = $p['status'] === 'in_progress' ? t('status_in_progress') : t('status_completed');

$facts = array();
if ($loc !== '') {
    $facts[t('meta_location')] = $loc;
}
if ((int)$p['year'] > 0) {
    $facts[t('meta_year')] = (string)(int)$p['year'];
}
if ($p['area'] !== '') {
    $facts[t('meta_area')] = $p['area'];
}
$facts[t('meta_status')] = $statusLabel;
if ($service) {
    $facts[t('meta_service')] = loc($service, 'title');
}

public_head(array(
    'title' => $title . ' | ' . sl('brand_name'),
    'desc' => $desc !== '' ? mb_substr(preg_replace('/\s+/', ' ', $desc), 0, 160) : sl('seo_description'),
    'path' => 'project.php',
    'query' => array('slug' => $slug),
    'og_image' => $images ? $images[0]['file'] : '',
    'body' => 'page-project',
));
?>
<section class="page-head page-head--project">
  <div class="wrap">
    <a class="back" href="<?= e(lurl('projects.php')) ?>"><?= e(t('back_projects')) ?></a>
    <h1><?= e($title) ?></h1>
    <dl class="facts">
      <?php foreach ($facts as $k => $v): ?>
      <div class="fact"><dt><?= e($k) ?></dt><dd><?= e($v) ?></dd></div>
      <?php endforeach; ?>
    </dl>
  </div>
</section>

<section class="section section--flush">
  <div class="wrap project">
    <?php if ($images): ?>
    <ul class="gallery" aria-label="<?= e(t('gallery')) ?>">
      <?php foreach ($images as $i => $im): ?>
      <li class="gallery__cell<?= $i === 0 ? ' gallery__cell--lead' : '' ?>">
        <a class="gallery__item" href="<?= e(upload_url($im['file'])) ?>" data-full="<?= e(upload_url($im['file'])) ?>" aria-label="<?= e(t('open_image')) ?> <?= (int)($i + 1) ?>">
          <img src="<?= e(upload_url($i === 0 ? $im['file'] : $im['thumb'])) ?>" alt="<?= e($title) ?> <?= (int)($i + 1) ?>" <?= $i === 0 ? 'fetchpriority="high"' : 'loading="lazy"' ?> decoding="async">
        </a>
      </li>
      <?php endforeach; ?>
    </ul>
    <?php endif; ?>
    <?php if ($desc !== ''): ?>
    <div class="prose project__text"><?= text_html($desc) ?></div>
    <?php endif; ?>
  </div>
</section>

<?php if ($prev || $next): ?>
<nav class="wrap pn" aria-label="<?= e(t('all_projects')) ?>">
  <?php if ($prev): ?><a class="pn__link" href="<?= e(lurl('project.php', array('slug' => $prev['slug']))) ?>"><small><?= e(t('prev_project')) ?></small><span><?= e(loc($prev, 'title')) ?></span></a><?php endif; ?>
  <?php if ($next): ?><a class="pn__link pn__link--next" href="<?= e(lurl('project.php', array('slug' => $next['slug']))) ?>"><small><?= e(t('next_project')) ?></small><span><?= e(loc($next, 'title')) ?></span></a><?php endif; ?>
</nav>
<?php endif; ?>

<?php if (section_on('contact')): ?>
<section class="section section--dark" id="contact">
  <div class="wrap contact">
    <div class="contact__info">
      <h2><?= e(t('similar_cta')) ?></h2>
      <p class="contact__intro"><?= e(t('similar_cta_text')) ?></p>
      <?= contact_details_html() ?>
    </div>
    <div class="contact__form">
      <?= contact_notice_html() ?>
      <?= contact_form_html($slug) ?>
    </div>
  </div>
</section>
<?php endif; ?>
<?php public_foot(array('lightbox' => (bool)$images)); ?>
