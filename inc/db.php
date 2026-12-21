<?php
if (!defined('HD')) { exit; }

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    if (!is_dir(DATA_DIR)) {
        @mkdir(DATA_DIR, 0750, true);
    }
    $pdo = new PDO('sqlite:' . DB_FILE);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA busy_timeout = 5000');
    $pdo->exec('PRAGMA foreign_keys = ON');
    migrate($pdo);
    @chmod(DB_FILE, 0640);
    return $pdo;
}

function migrate(PDO $pdo): void
{
    $v = (int)$pdo->query('PRAGMA user_version')->fetchColumn();
    if ($v >= 1) {
        return;
    }
    $pdo->exec("
    CREATE TABLE IF NOT EXISTS admins (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        username TEXT NOT NULL UNIQUE,
        password_hash TEXT NOT NULL,
        totp_secret TEXT NOT NULL DEFAULT '',
        totp_enabled INTEGER NOT NULL DEFAULT 0,
        last_login INTEGER NOT NULL DEFAULT 0,
        created_at INTEGER NOT NULL DEFAULT 0
    );
    CREATE TABLE IF NOT EXISTS settings (
        k TEXT PRIMARY KEY,
        v TEXT NOT NULL DEFAULT ''
    );
    CREATE TABLE IF NOT EXISTS services (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        title_ar TEXT NOT NULL DEFAULT '', title_en TEXT NOT NULL DEFAULT '',
        desc_ar TEXT NOT NULL DEFAULT '', desc_en TEXT NOT NULL DEFAULT '',
        icon TEXT NOT NULL DEFAULT 'pencil',
        sort INTEGER NOT NULL DEFAULT 0,
        visible INTEGER NOT NULL DEFAULT 1
    );
    CREATE TABLE IF NOT EXISTS projects (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        slug TEXT NOT NULL UNIQUE,
        title_ar TEXT NOT NULL DEFAULT '', title_en TEXT NOT NULL DEFAULT '',
        service_id INTEGER NOT NULL DEFAULT 0,
        location_ar TEXT NOT NULL DEFAULT '', location_en TEXT NOT NULL DEFAULT '',
        year INTEGER NOT NULL DEFAULT 0,
        area TEXT NOT NULL DEFAULT '',
        status TEXT NOT NULL DEFAULT 'completed',
        desc_ar TEXT NOT NULL DEFAULT '', desc_en TEXT NOT NULL DEFAULT '',
        featured INTEGER NOT NULL DEFAULT 0,
        visible INTEGER NOT NULL DEFAULT 1,
        created_at INTEGER NOT NULL DEFAULT 0
    );
    CREATE TABLE IF NOT EXISTS project_images (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        project_id INTEGER NOT NULL REFERENCES projects(id) ON DELETE CASCADE,
        file TEXT NOT NULL,
        thumb TEXT NOT NULL,
        sort INTEGER NOT NULL DEFAULT 0
    );
    CREATE TABLE IF NOT EXISTS skills (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name_ar TEXT NOT NULL DEFAULT '', name_en TEXT NOT NULL DEFAULT '',
        level INTEGER NOT NULL DEFAULT 0,
        sort INTEGER NOT NULL DEFAULT 0,
        visible INTEGER NOT NULL DEFAULT 1
    );
    CREATE TABLE IF NOT EXISTS stats (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        label_ar TEXT NOT NULL DEFAULT '', label_en TEXT NOT NULL DEFAULT '',
        value INTEGER NOT NULL DEFAULT 0,
        suffix TEXT NOT NULL DEFAULT '',
        sort INTEGER NOT NULL DEFAULT 0,
        visible INTEGER NOT NULL DEFAULT 1
    );
    CREATE TABLE IF NOT EXISTS testimonials (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name_ar TEXT NOT NULL DEFAULT '', name_en TEXT NOT NULL DEFAULT '',
        role_ar TEXT NOT NULL DEFAULT '', role_en TEXT NOT NULL DEFAULT '',
        text_ar TEXT NOT NULL DEFAULT '', text_en TEXT NOT NULL DEFAULT '',
        sort INTEGER NOT NULL DEFAULT 0,
        visible INTEGER NOT NULL DEFAULT 1
    );
    CREATE TABLE IF NOT EXISTS messages (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT NOT NULL, phone TEXT NOT NULL DEFAULT '', email TEXT NOT NULL DEFAULT '',
        service TEXT NOT NULL DEFAULT '',
        message TEXT NOT NULL,
        lang TEXT NOT NULL DEFAULT 'ar',
        ip_hash TEXT NOT NULL DEFAULT '',
        created_at INTEGER NOT NULL DEFAULT 0,
        is_read INTEGER NOT NULL DEFAULT 0
    );
    CREATE TABLE IF NOT EXISTS throttle (
        k TEXT PRIMARY KEY,
        n INTEGER NOT NULL DEFAULT 0,
        t INTEGER NOT NULL DEFAULT 0
    );
    CREATE TABLE IF NOT EXISTS audit (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        admin TEXT NOT NULL DEFAULT '',
        action TEXT NOT NULL DEFAULT '',
        ip TEXT NOT NULL DEFAULT '',
        ts INTEGER NOT NULL DEFAULT 0
    );
    ");

    // Default settings.
    $st = $pdo->prepare('INSERT OR IGNORE INTO settings(k, v) VALUES(?, ?)');
    foreach (default_settings() as $k => $val) {
        $st->execute(array($k, $val));
    }

    // Starter services (all editable / removable from the admin panel).
    $svc = $pdo->prepare('INSERT INTO services(title_ar, title_en, desc_ar, desc_en, icon, sort, visible) VALUES(?,?,?,?,?,?,1)');
    $svc->execute(array(
        'التصميم', 'Design',
        'مخططات معمارية وتصميم داخلي مبنيّان على احتياجك وميزانيتك، قبل أن يبدأ أي تنفيذ.',
        'Architectural plans and interior design shaped around your needs and budget, before any work begins.',
        'pencil', 10,
    ));
    $svc->execute(array(
        'الإنشاء', 'Construction',
        'تنفيذ الهياكل الإنشائية والمباني السكنية والتجارية وفق المخططات والمواصفات، مع متابعة هندسية في الموقع.',
        'Structural and building works for homes and commercial spaces, built to plan and specification with an engineer on site.',
        'building', 20,
    ));
    $svc->execute(array(
        'الإكساء', 'Finishing',
        'أعمال التشطيب الكاملة من بلاط وأرضيات ودهان وجبس وواجهات، بدقة تظهر في أصغر التفاصيل.',
        'Complete finishing works: tiling, flooring, paint, gypsum and facades, with precision down to the smallest detail.',
        'roller', 30,
    ));

    $pdo->exec('PRAGMA user_version = 1');
}

/* ---------- query helpers ---------- */

function q(string $sql, array $params = array()): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}

function rows(string $sql, array $params = array()): array
{
    return q($sql, $params)->fetchAll();
}

function row(string $sql, array $params = array())
{
    $r = q($sql, $params)->fetch();
    return $r === false ? null : $r;
}

function val(string $sql, array $params = array())
{
    $v = q($sql, $params)->fetchColumn();
    return $v === false ? null : $v;
}

function run(string $sql, array $params = array()): int
{
    return q($sql, $params)->rowCount();
}

function last_id(): int
{
    return (int)db()->lastInsertId();
}

/* ---------- settings ---------- */

function default_settings(): array
{
    return array(
        'brand_name_ar' => 'هارموني ديكور',
        'brand_name_en' => 'Harmony Decor',
        'owner_name_ar' => 'المهندس محمد غزوان قصاص',
        'owner_name_en' => 'Eng. Mohammad Ghazwan Kassas',
        'owner_title_ar' => 'مهندس مدني',
        'owner_title_en' => 'Civil Engineer',
        'tagline_ar' => 'تصميم وإنشاء وإكساء',
        'tagline_en' => 'Design, construction and finishing',
        'hero_title_ar' => 'تصميم وإنشاء وإكساء، بإشراف مهندس واحد',
        'hero_title_en' => 'Design, construction and finishing, under one engineer',
        'hero_subtitle_ar' => 'هارموني ديكور تُنجز مشاريعك السكنية والتجارية من أول مخطط حتى التسليم.',
        'hero_subtitle_en' => 'Harmony Decor delivers residential and commercial projects from the first sketch to handover.',
        'hero_image' => '',
        'about_text_ar' => "أنا المهندس محمد غزوان قصاص، مهندس مدني. أعمل على المشاريع السكنية والتجارية في ثلاث مراحل متصلة: التصميم، ثم الإنشاء، ثم الإكساء.\n\nيمكنك تعديل هذا النص من لوحة الأدمن وإضافة نبذة عن خبرتك وطريقة عملك.",
        'about_text_en' => "I am Eng. Mohammad Ghazwan Kassas, a civil engineer. I work on residential and commercial projects across three connected stages: design, construction and finishing.\n\nEdit this text from the admin panel to describe your experience and the way you work.",
        'about_image' => '',
        'sec_services_title_ar' => 'خدماتنا',
        'sec_services_title_en' => 'Our services',
        'sec_services_intro_ar' => 'من الفكرة إلى المفتاح، ثلاث مراحل تحت إشراف واحد.',
        'sec_services_intro_en' => 'From idea to keys, three stages under one supervision.',
        'sec_projects_title_ar' => 'أعمالنا',
        'sec_projects_title_en' => 'Our work',
        'sec_projects_intro_ar' => 'مشاريع نفّذناها، بصور حقيقية من الموقع.',
        'sec_projects_intro_en' => 'Projects we have delivered, shown with real photos from site.',
        'sec_about_title_ar' => 'عن المهندس',
        'sec_about_title_en' => 'About the engineer',
        'sec_skills_title_ar' => 'المهارات',
        'sec_skills_title_en' => 'Skills',
        'sec_skills_intro_ar' => '',
        'sec_skills_intro_en' => '',
        'sec_testimonials_title_ar' => 'آراء العملاء',
        'sec_testimonials_title_en' => 'Client feedback',
        'sec_contact_title_ar' => 'تواصل معنا',
        'sec_contact_title_en' => 'Get in touch',
        'sec_contact_intro_ar' => 'احكِ لنا عن مشروعك وسنعود إليك بأسرع وقت.',
        'sec_contact_intro_en' => 'Tell us about your project and we will get back to you soon.',
        'show_services' => '1',
        'show_projects' => '1',
        'show_about' => '1',
        'show_skills' => '1',
        'show_stats' => '1',
        'show_testimonials' => '1',
        'show_contact' => '1',
        'phone' => '+963969362063',
        'whatsapp' => '+963969362063',
        'email' => 'ghkassas.cont@gmail.com',
        'address_ar' => '',
        'address_en' => '',
        'hours_ar' => '',
        'hours_en' => '',
        'whatsapp_message_ar' => 'مرحباً، أود الاستفسار عن خدماتكم.',
        'whatsapp_message_en' => 'Hello, I would like to ask about your services.',
        'instagram' => '',
        'facebook' => '',
        'tiktok' => '',
        'youtube' => '',
        'linkedin' => '',
        'telegram' => '',
        'notify_email' => 'ghkassas.cont@gmail.com',
        'mail_enabled' => '1',
        'seo_title_ar' => 'هارموني ديكور | تصميم وإنشاء وإكساء',
        'seo_title_en' => 'Harmony Decor | Design, construction and finishing',
        'seo_description_ar' => 'مهندس مدني لأعمال التصميم والإنشاء والإكساء للمشاريع السكنية والتجارية. شاهد أعمالنا وتواصل معنا.',
        'seo_description_en' => 'Civil engineer for design, construction and finishing of residential and commercial projects. See our work and get in touch.',
        'footer_note_ar' => '',
        'footer_note_en' => '',
        'logo' => '',
        'logo_alpha' => '1',
        'favicon' => '',
        'og_image' => '',
        'color_primary' => '#5A1C1C',
        'color_accent' => '#8A7E52',
    );
}

function settings(bool $reload = false): array
{
    static $cache = null;
    if ($cache === null || $reload) {
        $cache = default_settings();
        foreach (rows('SELECT k, v FROM settings') as $r) {
            $cache[$r['k']] = (string)$r['v'];
        }
    }
    return $cache;
}

function setting(string $k, string $default = ''): string
{
    $s = settings();
    return isset($s[$k]) ? (string)$s[$k] : $default;
}

function set_setting(string $k, string $v): void
{
    run('INSERT OR REPLACE INTO settings(k, v) VALUES(?, ?)', array($k, $v));
}
