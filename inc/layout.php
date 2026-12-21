<?php
if (!defined('HD')) { exit; }

/* ------------------------------------------------------------------ */
/* Shared data                                                         */
/* ------------------------------------------------------------------ */

function section_on(string $name): bool
{
    return setting('show_' . $name, '1') === '1';
}

/** Everything the public pages need to know about which sections have content. */
function site_state(): array
{
    static $st = null;
    if ($st !== null) {
        return $st;
    }
    $st = array(
        'services' => rows('SELECT * FROM services WHERE visible = 1 ORDER BY sort, id'),
        'skills' => rows('SELECT * FROM skills WHERE visible = 1 ORDER BY sort, id'),
        'stats' => rows('SELECT * FROM stats WHERE visible = 1 ORDER BY sort, id'),
        'testimonials' => rows('SELECT * FROM testimonials WHERE visible = 1 ORDER BY sort, id'),
        'project_count' => (int)val('SELECT COUNT(*) FROM projects WHERE visible = 1'),
    );
    return $st;
}

function nav_items(): array
{
    $st = site_state();
    $items = array();
    if (section_on('services') && $st['services']) {
        $items['services'] = t('nav_services');
    }
    if (section_on('projects') && $st['project_count'] > 0) {
        $items['projects'] = t('nav_projects');
    }
    if (section_on('about') && (sl('about_text') !== '' || safe_upload_rel(setting('about_image')) !== '')) {
        $items['about'] = t('nav_about');
    }
    if (section_on('skills') && $st['skills']) {
        $items['skills'] = t('nav_skills');
    }
    if (section_on('testimonials') && $st['testimonials']) {
        $items['testimonials'] = t('nav_testimonials');
    }
    if (section_on('contact')) {
        $items['contact'] = t('nav_contact');
    }
    return $items;
}

function site_logo(): array
{
    $s = settings();
    $rel = $s['logo'];
    if ($rel !== '' && preg_match('#^site/[A-Za-z0-9._\-]+$#', $rel) && is_file(UPLOAD_DIR . '/' . $rel)) {
        $sz = @getimagesize(UPLOAD_DIR . '/' . $rel);
        return array(
            'url' => upload_url($rel),
            'w' => $sz ? (int)$sz[0] : 300,
            'h' => $sz ? (int)$sz[1] : 100,
            'alpha' => $s['logo_alpha'] === '1',
        );
    }
    return array('url' => url('assets/img/logo.png'), 'w' => 1380, 'h' => 454, 'alpha' => true);
}

function favicon_url(): string
{
    $rel = setting('favicon');
    if ($rel !== '' && preg_match('#^site/[A-Za-z0-9._\-]+$#', $rel) && is_file(UPLOAD_DIR . '/' . $rel)) {
        return upload_url($rel);
    }
    return url('assets/img/favicon.png');
}

function og_image_url(string $override = ''): string
{
    if ($override !== '') {
        return abs_url('uploads/' . $override);
    }
    $rel = setting('og_image');
    if ($rel !== '' && preg_match('#^site/[A-Za-z0-9._\-]+$#', $rel) && is_file(UPLOAD_DIR . '/' . $rel)) {
        return abs_url('uploads/' . $rel);
    }
    return abs_url('assets/img/og-default.jpg');
}

/** Contact channels that have a value. */
function contact_links(): array
{
    $s = settings();
    $msg = sl('whatsapp_message');
    $wa = whatsapp_link($s['whatsapp'] !== '' ? $s['whatsapp'] : $s['phone'], $msg);
    $out = array(
        'whatsapp' => $wa,
        'phone' => tel_link($s['phone']),
        'email' => filter_var($s['email'], FILTER_VALIDATE_EMAIL) ? 'mailto:' . $s['email'] : '',
    );
    return $out;
}

function social_links(): array
{
    $s = settings();
    $out = array();
    foreach (array('instagram', 'facebook', 'tiktok', 'youtube', 'linkedin', 'telegram') as $n) {
        $u = social_url($n, (string)$s[$n]);
        if ($u !== '') {
            $out[$n] = $u;
        }
    }
    return $out;
}

/** URL of the current page in the other language. */
function other_lang_url(): string
{
    $q = array();
    foreach ($_GET as $k => $v) {
        if (is_string($k) && (is_string($v) || is_int($v)) && $k !== 'lang' && $k !== 'sent' && $k !== 'err') {
            $q[$k] = (string)$v;
        }
    }
    $q['lang'] = t('lang_switch_code');
    $file = basename((string)($_SERVER['SCRIPT_NAME'] ?? 'index.php'));
    if (!in_array($file, array('index.php', 'project.php', 'projects.php'), true)) {
        $file = 'index.php';
    }
    return url($file) . '?' . http_build_query($q);
}

function asset(string $path): string
{
    $f = dirname(__DIR__) . '/' . ltrim($path, '/');
    $v = is_file($f) ? (string)filemtime($f) : '1';
    return url($path) . '?v=' . $v;
}

/* ------------------------------------------------------------------ */
/* Page frame                                                          */
/* ------------------------------------------------------------------ */

/**
 * $m keys: title, desc, path (relative file for canonical), query (array), home (bool),
 *          og_image (relative upload path), jsonld (array), body (css class)
 */
function public_head(array $m): void
{
    public_boot();
    header('Content-Type: text/html; charset=utf-8');
    $lang = current_lang();
    $dir = $lang === 'ar' ? 'rtl' : 'ltr';
    $brand = sl('brand_name');
    $title = $m['title'] ?? sl('seo_title');
    $desc = $m['desc'] ?? sl('seo_description');
    $path = $m['path'] ?? 'index.php';
    $query = $m['query'] ?? array();
    $canon = abs_url($path) . '?' . http_build_query($query + array('lang' => $lang));
    $altAr = abs_url($path) . '?' . http_build_query($query + array('lang' => 'ar'));
    $altEn = abs_url($path) . '?' . http_build_query($query + array('lang' => 'en'));
    $logo = site_logo();
    $themeVer = substr(md5(setting('color_primary') . setting('color_accent')), 0, 8);
    $home = !empty($m['home']);
    $nav = nav_items();
    $prefix = $home ? '' : lurl('index.php');
    $links = contact_links();
    ?>
<!doctype html>
<html lang="<?= e($lang) ?>" dir="<?= e($dir) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= e($title) ?></title>
<meta name="description" content="<?= e($desc) ?>">
<meta name="theme-color" content="<?= e(setting('color_primary')) ?>">
<link rel="canonical" href="<?= e($canon) ?>">
<link rel="alternate" hreflang="ar" href="<?= e($altAr) ?>">
<link rel="alternate" hreflang="en" href="<?= e($altEn) ?>">
<link rel="alternate" hreflang="x-default" href="<?= e($altAr) ?>">
<meta property="og:type" content="website">
<meta property="og:site_name" content="<?= e($brand) ?>">
<meta property="og:title" content="<?= e($title) ?>">
<meta property="og:description" content="<?= e($desc) ?>">
<meta property="og:url" content="<?= e($canon) ?>">
<meta property="og:image" content="<?= e(og_image_url($m['og_image'] ?? '')) ?>">
<meta property="og:locale" content="<?= $lang === 'ar' ? 'ar_SY' : 'en_US' ?>">
<meta name="twitter:card" content="summary_large_image">
<link rel="icon" href="<?= e(favicon_url()) ?>">
<link rel="apple-touch-icon" href="<?= e(favicon_url()) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600&amp;family=Marcellus&amp;family=Reem+Kufi:wght@500;600&amp;display=swap">
<link rel="stylesheet" href="<?= e(asset('assets/css/site.css')) ?>">
<link rel="stylesheet" href="<?= e(url('theme.php') . '?v=' . $themeVer) ?>">
<?php if (!empty($m['jsonld'])): ?>
<script type="application/ld+json"><?= json_encode($m['jsonld'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<?php endif; ?>
</head>
<body class="<?= e($m['body'] ?? '') ?> lang-<?= e($lang) ?>">
<a class="skip" href="#main"><?= e(t('skip')) ?></a>

<header class="site-header" id="top">
  <div class="wrap bar">
    <a class="brand" href="<?= e(lurl('index.php')) ?>" aria-label="<?= e($brand) ?>">
      <img class="brand__logo" src="<?= e($logo['url']) ?>" width="<?= (int)$logo['w'] ?>" height="<?= (int)$logo['h'] ?>" alt="<?= e($brand) ?>">
    </a>
    <nav class="nav" id="nav" aria-label="<?= e(t('menu')) ?>">
      <?php foreach ($nav as $id => $label): ?>
      <a class="nav__link" href="<?= e($prefix . '#' . $id) ?>"><?= e($label) ?></a>
      <?php endforeach; ?>
    </nav>
    <div class="bar__tools">
      <a class="nav__lang" href="<?= e(other_lang_url()) ?>" hreflang="<?= e(t('lang_switch_code')) ?>" lang="<?= e(t('lang_switch_code')) ?>"><?= e(t('lang_switch')) ?></a>
      <button class="menu-btn" type="button" aria-expanded="false" aria-controls="nav" aria-label="<?= e(t('menu')) ?>">
        <span class="menu-btn__lines" aria-hidden="true"></span>
      </button>
    </div>
  </div>
</header>

<main id="main">
<?php
}

function public_foot(array $m = array()): void
{
    $brand = sl('brand_name');
    $logo = site_logo();
    $links = contact_links();
    $soc = social_links();
    $nav = nav_items();
    $home = !empty($m['home']);
    $prefix = $home ? '' : lurl('index.php');
    $note = sl('footer_note');
    ?>
</main>

<footer class="site-footer">
  <div class="wrap footer">
    <div class="footer__brand">
      <?php if ($logo['alpha']): ?>
      <img class="footer__logo" src="<?= e($logo['url']) ?>" width="<?= (int)$logo['w'] ?>" height="<?= (int)$logo['h'] ?>" alt="<?= e($brand) ?>" loading="lazy">
      <?php else: ?>
      <span class="footer__name"><?= e($brand) ?></span>
      <?php endif; ?>
      <p class="footer__tag"><?= e(sl('tagline')) ?></p>
    </div>
    <nav class="footer__nav" aria-label="<?= e(t('menu')) ?>">
      <?php foreach ($nav as $id => $label): ?>
      <a href="<?= e($prefix . '#' . $id) ?>"><?= e($label) ?></a>
      <?php endforeach; ?>
    </nav>
    <div class="footer__social">
      <?php if ($links['whatsapp'] !== ''): ?>
      <a class="social" href="<?= e($links['whatsapp']) ?>" target="_blank" rel="noopener noreferrer" aria-label="<?= e(t('whatsapp')) ?>"><?= social_svg('whatsapp') ?></a>
      <?php endif; ?>
      <?php foreach ($soc as $n => $u): ?>
      <a class="social" href="<?= e($u) ?>" target="_blank" rel="noopener noreferrer" aria-label="<?= e(t($n)) ?>"><?= social_svg($n) ?></a>
      <?php endforeach; ?>
    </div>
  </div>
  <div class="wrap footer__legal">
    <span>&copy; <?= e(date('Y')) ?> <?= e($brand) ?>. <?= e(t('rights')) ?>.</span>
    <?php if ($note !== ''): ?><span><?= e($note) ?></span><?php endif; ?>
  </div>
</footer>

<?php if ($links['whatsapp'] !== '' || $links['phone'] !== ''): ?>
<div class="dock" id="dock">
  <?php if ($links['phone'] !== ''): ?>
  <a class="dock__btn dock__btn--call" href="<?= e($links['phone']) ?>"><?= social_svg('phone') ?><span><?= e(t('cta_call')) ?></span></a>
  <?php endif; ?>
  <?php if ($links['whatsapp'] !== ''): ?>
  <a class="dock__btn dock__btn--wa" href="<?= e($links['whatsapp']) ?>" target="_blank" rel="noopener noreferrer"><?= social_svg('whatsapp') ?><span><?= e(t('cta_whatsapp_short')) ?></span></a>
  <?php endif; ?>
</div>
<?php endif; ?>

<?php if (!empty($m['lightbox'])): ?>
<div class="lightbox" id="lightbox" role="dialog" aria-modal="true" aria-label="<?= e(t('gallery')) ?>" hidden
     data-close="<?= e(t('lightbox_close')) ?>" data-prev="<?= e(t('lightbox_prev')) ?>" data-next="<?= e(t('lightbox_next')) ?>">
  <button class="lightbox__btn lightbox__close" type="button" aria-label="<?= e(t('lightbox_close')) ?>">&times;</button>
  <button class="lightbox__btn lightbox__prev" type="button" aria-label="<?= e(t('lightbox_prev')) ?>"><span aria-hidden="true">&lsaquo;</span></button>
  <img class="lightbox__img" alt="">
  <button class="lightbox__btn lightbox__next" type="button" aria-label="<?= e(t('lightbox_next')) ?>"><span aria-hidden="true">&rsaquo;</span></button>
</div>
<?php endif; ?>

<script src="<?= e(asset('assets/js/site.js')) ?>" defer></script>
</body>
</html>
<?php
}

/** Contact section markup shared by home and project pages. */
function contact_form_html(string $source = ''): string
{
    $services = site_state()['services'];
    ob_start();
    ?>
<form class="form" method="post" action="<?= e(url('contact.php')) ?>">
  <input type="hidden" name="ft" value="<?= e(form_token()) ?>">
  <input type="hidden" name="lang" value="<?= e(current_lang()) ?>">
  <input type="hidden" name="back" value="<?= e($source) ?>">
  <div class="hp" aria-hidden="true">
    <label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
  </div>
  <div class="field">
    <label for="f-name"><?= e(t('form_name')) ?></label>
    <input id="f-name" name="name" type="text" maxlength="80" required autocomplete="name">
  </div>
  <div class="field">
    <label for="f-phone"><?= e(t('form_phone')) ?></label>
    <input id="f-phone" name="phone" type="tel" maxlength="25" required autocomplete="tel" inputmode="tel" dir="ltr">
  </div>
  <div class="field">
    <label for="f-email"><?= e(t('form_email')) ?></label>
    <input id="f-email" name="email" type="email" maxlength="120" autocomplete="email" dir="ltr">
  </div>
  <?php if ($services): ?>
  <div class="field">
    <label for="f-service"><?= e(t('form_service')) ?></label>
    <select id="f-service" name="service">
      <option value=""><?= e(t('form_service_any')) ?></option>
      <?php foreach ($services as $sv): ?>
      <option value="<?= (int)$sv['id'] ?>"><?= e(loc($sv, 'title')) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <?php endif; ?>
  <div class="field">
    <label for="f-message"><?= e(t('form_message')) ?></label>
    <textarea id="f-message" name="message" rows="5" maxlength="2000" required></textarea>
  </div>
  <button class="btn btn--primary btn--block" type="submit"><?= e(t('form_send')) ?></button>
</form>
<?php
    return (string)ob_get_clean();
}

function contact_notice_html(): string
{
    if (isset($_GET['sent'])) {
        return '<p class="notice notice--ok" role="status">' . e(t('form_sent')) . '</p>';
    }
    $err = $_GET['err'] ?? '';
    $map = array('invalid' => 'err_invalid', 'rate' => 'err_rate', 'token' => 'err_token');
    if (is_string($err) && isset($map[$err])) {
        return '<p class="notice notice--err" role="alert">' . e(t($map[$err])) . '</p>';
    }
    return '';
}

/** Contact details list used in the contact section. */
function contact_details_html(): string
{
    $s = settings();
    $links = contact_links();
    $soc = social_links();
    ob_start();
    ?>
<ul class="channels">
  <?php if ($links['whatsapp'] !== ''): ?>
  <li><a class="channel channel--wa" href="<?= e($links['whatsapp']) ?>" target="_blank" rel="noopener noreferrer"><?= social_svg('whatsapp') ?><span><?= e(t('cta_whatsapp')) ?></span></a></li>
  <?php endif; ?>
  <?php if ($links['phone'] !== ''): ?>
  <li><a class="channel" href="<?= e($links['phone']) ?>"><?= social_svg('phone') ?><span dir="ltr"><?= e($s['phone']) ?></span></a></li>
  <?php endif; ?>
  <?php if ($links['email'] !== ''): ?>
  <li><a class="channel" href="<?= e($links['email']) ?>"><?= social_svg('mail') ?><span dir="ltr"><?= e($s['email']) ?></span></a></li>
  <?php endif; ?>
  <?php if (sl('address') !== ''): ?>
  <li><span class="channel channel--static"><?= social_svg('pin') ?><span><?= e(sl('address')) ?></span></span></li>
  <?php endif; ?>
  <?php if (sl('hours') !== ''): ?>
  <li><span class="channel channel--static"><?= social_svg('clock') ?><span><?= e(sl('hours')) ?></span></span></li>
  <?php endif; ?>
</ul>
<?php if ($soc): ?>
<p class="follow"><?= e(t('follow')) ?></p>
<div class="socials">
  <?php foreach ($soc as $n => $u): ?>
  <a class="social social--lg" href="<?= e($u) ?>" target="_blank" rel="noopener noreferrer"><?= social_svg($n) ?><span><?= e(t($n)) ?></span></a>
  <?php endforeach; ?>
</div>
<?php endif; ?>
<?php
    return (string)ob_get_clean();
}

/** Card for a project (used on home and the projects page). */
function project_card_html(array $p): string
{
    $href = lurl('project.php', array('slug' => $p['slug']));
    $title = loc($p, 'title');
    $loc = loc($p, 'location');
    ob_start();
    ?>
<article class="card">
  <a class="card__media" href="<?= e($href) ?>" tabindex="-1" aria-hidden="true">
    <?php if (!empty($p['cover_thumb'])): ?>
    <img src="<?= e(upload_url($p['cover_thumb'])) ?>" alt="" loading="lazy" decoding="async">
    <?php else: ?>
    <span class="card__ph" aria-hidden="true"></span>
    <?php endif; ?>
    <?php if ($p['status'] === 'in_progress'): ?><span class="chip"><?= e(t('status_in_progress')) ?></span><?php endif; ?>
  </a>
  <div class="card__body">
    <h3 class="card__title"><a href="<?= e($href) ?>"><?= e($title) ?></a></h3>
    <?php if ($loc !== '' || (int)$p['year'] > 0): ?>
    <p class="card__meta">
      <?php if ($loc !== ''): ?><span><?= e($loc) ?></span><?php endif; ?>
      <?php if ((int)$p['year'] > 0): ?><span><?= (int)$p['year'] ?></span><?php endif; ?>
    </p>
    <?php endif; ?>
  </div>
</article>
<?php
    return (string)ob_get_clean();
}

function project_select_sql(): string
{
    return 'SELECT p.*, '
        . '(SELECT thumb FROM project_images WHERE project_id = p.id ORDER BY sort, id LIMIT 1) AS cover_thumb, '
        . '(SELECT file FROM project_images WHERE project_id = p.id ORDER BY sort, id LIMIT 1) AS cover_file '
        . 'FROM projects p';
}

/** Full 404 page (sends the status code and renders inside the site frame). */
function render_404(): void
{
    http_response_code(404);
    public_head(array('title' => t('nf_title') . ' | ' . sl('brand_name'), 'desc' => t('nf_text'), 'body' => 'page-404'));
    ?>
<section class="section notfound">
  <div class="wrap">
    <h1><?= e(t('nf_title')) ?></h1>
    <p><?= e(t('nf_text')) ?></p>
    <p><a class="btn btn--dark" href="<?= e(lurl('index.php')) ?>"><?= e(t('nf_back')) ?></a></p>
  </div>
</section>
<?php
    public_foot();
}
