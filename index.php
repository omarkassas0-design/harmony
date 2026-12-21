<?php
define('HD', true);
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';

$st = site_state();
$brand = sl('brand_name');
$projects = array();
if (section_on('projects') && $st['project_count'] > 0) {
    $projects = rows(project_select_sql() . ' WHERE p.visible = 1 ORDER BY p.featured DESC, p.id DESC LIMIT 6');
}
$links = contact_links();
$heroImg = safe_upload_rel(setting('hero_image'));
$aboutImg = safe_upload_rel(setting('about_image'));
$aboutText = sl('about_text');
$logo = site_logo();

$ld = array(
    '@context' => 'https://schema.org',
    '@type' => 'GeneralContractor',
    'name' => $brand,
    'url' => abs_url(''),
    'image' => abs_url('assets/img/og-default.jpg'),
    'description' => sl('seo_description'),
);
if (setting('phone') !== '') {
    $ld['telephone'] = setting('phone');
}
if (filter_var(setting('email'), FILTER_VALIDATE_EMAIL)) {
    $ld['email'] = setting('email');
}
if (sl('address') !== '') {
    $ld['address'] = array('@type' => 'PostalAddress', 'streetAddress' => sl('address'));
}
$same = array_values(social_links());
if ($same) {
    $ld['sameAs'] = $same;
}

public_head(array('home' => true, 'path' => 'index.php', 'jsonld' => $ld, 'body' => 'page-home'));
?>
<section class="hero" id="hero">
  <?php if ($heroImg !== ''): ?>
  <img class="hero__img" src="<?= e(upload_url($heroImg)) ?>" alt="" fetchpriority="high" decoding="async">
  <?php endif; ?>
  <div class="wrap hero__grid">
    <div class="hero__copy">
      <p class="hero__who"><?= e(sl('owner_name')) ?><?php if (sl('owner_title') !== ''): ?><span><?= e(sl('owner_title')) ?></span><?php endif; ?></p>
      <h1 class="hero__title"><?= e(sl('hero_title')) ?></h1>
      <?php if (sl('hero_subtitle') !== ''): ?><p class="hero__sub"><?= e(sl('hero_subtitle')) ?></p><?php endif; ?>
      <div class="hero__cta">
        <?php if ($links['whatsapp'] !== ''): ?>
        <a class="btn btn--primary" href="<?= e($links['whatsapp']) ?>" target="_blank" rel="noopener noreferrer"><?= social_svg('whatsapp') ?><?= e(t('cta_whatsapp')) ?></a>
        <?php endif; ?>
        <?php if ($projects): ?>
        <a class="btn btn--ghost" href="#projects"><?= e(t('cta_projects')) ?></a>
        <?php endif; ?>
      </div>
    </div>
    <div class="wall" aria-hidden="true">
      <span class="course"></span><span class="course"></span><span class="course"></span><span class="course"></span><span class="course"></span><span class="course"></span><span class="course"></span>
    </div>
  </div>
</section>

<?php if (section_on('services') && $st['services']): ?>
<section class="section" id="services">
  <div class="wrap">
    <header class="section__head">
      <h2><?= e(sl('sec_services_title')) ?></h2>
      <?php if (sl('sec_services_intro') !== ''): ?><p><?= e(sl('sec_services_intro')) ?></p><?php endif; ?>
    </header>
    <ul class="services">
      <?php foreach ($st['services'] as $sv): ?>
      <li class="service">
        <span class="service__icon"><?= icon_svg((string)$sv['icon']) ?></span>
        <h3 class="service__title"><?= e(loc($sv, 'title')) ?></h3>
        <p class="service__text"><?= e(loc($sv, 'desc')) ?></p>
      </li>
      <?php endforeach; ?>
    </ul>
  </div>
</section>
<?php endif; ?>

<?php if ($projects): ?>
<section class="section section--stone" id="projects">
  <div class="wrap">
    <header class="section__head">
      <h2><?= e(sl('sec_projects_title')) ?></h2>
      <?php if (sl('sec_projects_intro') !== ''): ?><p><?= e(sl('sec_projects_intro')) ?></p><?php endif; ?>
    </header>
    <div class="cards">
      <?php foreach ($projects as $p): ?>
      <?= project_card_html($p) ?>
      <?php endforeach; ?>
    </div>
    <?php if ($st['project_count'] > count($projects)): ?>
    <p class="more"><a class="btn btn--dark" href="<?= e(lurl('projects.php')) ?>"><?= e(t('all_projects')) ?></a></p>
    <?php endif; ?>
  </div>
</section>
<?php endif; ?>

<?php if (section_on('about') && ($aboutText !== '' || $aboutImg !== '')): ?>
<section class="section" id="about">
  <div class="wrap about">
    <div class="about__media">
      <?php if ($aboutImg !== ''): ?>
      <img src="<?= e(upload_url($aboutImg)) ?>" alt="<?= e(sl('owner_name')) ?>" loading="lazy" decoding="async">
      <?php else: ?>
      <div class="about__mono">
        <?php if ($logo['alpha']): ?><img src="<?= e($logo['url']) ?>" alt="" width="<?= (int)$logo['w'] ?>" height="<?= (int)$logo['h'] ?>" loading="lazy"><?php else: ?><span><?= e($brand) ?></span><?php endif; ?>
      </div>
      <?php endif; ?>
    </div>
    <div class="about__text">
      <h2><?= e(sl('sec_about_title')) ?></h2>
      <p class="about__role"><strong><?= e(sl('owner_name')) ?></strong><?php if (sl('owner_title') !== ''): ?><span><?= e(sl('owner_title')) ?></span><?php endif; ?></p>
      <div class="prose"><?= text_html($aboutText) ?></div>
    </div>
  </div>
  <?php if (section_on('stats') && $st['stats']): ?>
  <div class="wrap">
    <ul class="stats">
      <?php foreach ($st['stats'] as $x): ?>
      <li class="stat"><strong dir="ltr"><?= (int)$x['value'] ?><?= e($x['suffix']) ?></strong><span><?= e(loc($x, 'label')) ?></span></li>
      <?php endforeach; ?>
    </ul>
  </div>
  <?php endif; ?>
</section>
<?php endif; ?>

<?php if (section_on('skills') && $st['skills']): ?>
<section class="section section--stone" id="skills">
  <div class="wrap">
    <header class="section__head">
      <h2><?= e(sl('sec_skills_title')) ?></h2>
      <?php if (sl('sec_skills_intro') !== ''): ?><p><?= e(sl('sec_skills_intro')) ?></p><?php endif; ?>
    </header>
    <ul class="skills">
      <?php foreach ($st['skills'] as $k): ?>
      <?php $lv = (int)(round(max(0, min(100, (int)$k['level'])) / 5) * 5); ?>
      <li class="skill">
        <span class="skill__name"><?= e(loc($k, 'name')) ?></span>
        <?php if ($lv > 0): ?><span class="skill__bar" role="img" aria-label="<?= $lv ?>%"><i class="lv-<?= $lv ?>"></i></span><?php endif; ?>
      </li>
      <?php endforeach; ?>
    </ul>
  </div>
</section>
<?php endif; ?>

<?php if (section_on('testimonials') && $st['testimonials']): ?>
<section class="section" id="testimonials">
  <div class="wrap">
    <header class="section__head">
      <h2><?= e(sl('sec_testimonials_title')) ?></h2>
    </header>
    <div class="quotes">
      <?php foreach ($st['testimonials'] as $q): ?>
      <figure class="quote">
        <blockquote><p><?= e(loc($q, 'text')) ?></p></blockquote>
        <figcaption><strong><?= e(loc($q, 'name')) ?></strong><?php if (loc($q, 'role') !== ''): ?><span><?= e(loc($q, 'role')) ?></span><?php endif; ?></figcaption>
      </figure>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if (section_on('contact')): ?>
<section class="section section--dark" id="contact">
  <div class="wrap contact">
    <div class="contact__info">
      <h2><?= e(sl('sec_contact_title')) ?></h2>
      <?php if (sl('sec_contact_intro') !== ''): ?><p class="contact__intro"><?= e(sl('sec_contact_intro')) ?></p><?php endif; ?>
      <?= contact_details_html() ?>
    </div>
    <div class="contact__form">
      <?= contact_notice_html() ?>
      <?= contact_form_html('home') ?>
    </div>
  </div>
</section>
<?php endif; ?>
<?php public_foot(array('home' => true)); ?>
