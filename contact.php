<?php
define('HD', true);
require __DIR__ . '/inc/bootstrap.php';
send_security_headers(false);

if (!is_post()) {
    redirect(url('index.php'));
}
check_same_origin();

$lang = (isset($_POST['lang']) && $_POST['lang'] === 'en') ? 'en' : 'ar';
$back = isset($_POST['back']) && is_string($_POST['back']) ? $_POST['back'] : 'home';

function contact_back(string $lang, string $back, array $extra): void
{
    if ($back !== 'home' && preg_match('/^[a-z0-9\-]{1,80}$/', $back)) {
        $u = url('project.php') . '?' . http_build_query(array('slug' => $back, 'lang' => $lang) + $extra);
    } else {
        $u = url('index.php') . '?' . http_build_query(array('lang' => $lang) + $extra);
    }
    redirect($u . '#contact');
}

// Bots fill the hidden field: pretend everything is fine and store nothing.
if (!empty($_POST['website'])) {
    contact_back($lang, $back, array('sent' => 1));
}
if (!form_token_ok($_POST['ft'] ?? '')) {
    contact_back($lang, $back, array('err' => 'token'));
}

$name = clean_str($_POST['name'] ?? '', 80);
$phone = clean_str($_POST['phone'] ?? '', 25);
$email = clean_str($_POST['email'] ?? '', 120);
$message = clean_text($_POST['message'] ?? '', 2000);
$serviceId = isset($_POST['service']) && is_string($_POST['service']) ? (int)$_POST['service'] : 0;

$okPhone = (bool)preg_match('/^[0-9+\-\s()]{6,25}$/', $phone);
$okEmail = $email === '' || (bool)filter_var($email, FILTER_VALIDATE_EMAIL);
if (mb_strlen($name) < 2 || !$okPhone || !$okEmail || mb_strlen($message) < 5) {
    contact_back($lang, $back, array('err' => 'invalid'));
}

$ip = client_ip();
if (!throttle_hit('contact:ip:' . $ip, 3, 600) || !throttle_hit('contact:day:' . $ip, 15, 86400)) {
    contact_back($lang, $back, array('err' => 'rate'));
}

$serviceTitle = '';
if ($serviceId > 0) {
    $sv = row('SELECT title_ar, title_en FROM services WHERE id = ?', array($serviceId));
    if ($sv) {
        $serviceTitle = trim((string)($lang === 'en' ? ($sv['title_en'] ?: $sv['title_ar']) : ($sv['title_ar'] ?: $sv['title_en'])));
    }
}

run(
    'INSERT INTO messages(name, phone, email, service, message, lang, ip_hash, created_at, is_read) VALUES(?,?,?,?,?,?,?,?,0)',
    array($name, $phone, $email, $serviceTitle, $message, $lang, ip_hash(), time())
);

// Optional e-mail notification (the message is already saved, so a mail failure loses nothing).
if (setting('mail_enabled') === '1') {
    $to = setting('notify_email');
    if (filter_var($to, FILTER_VALIDATE_EMAIL)) {
        $domain = preg_replace('/:\d+$/', '', host_name());
        $domain = preg_replace('/^www\./', '', (string)$domain);
        $subject = '=?UTF-8?B?' . base64_encode('رسالة جديدة من الموقع: ' . $name) . '?=';
        $body = "الاسم: $name\nالهاتف: $phone\nالبريد: " . ($email !== '' ? $email : '-') . "\nالخدمة: " . ($serviceTitle !== '' ? $serviceTitle : '-') . "\n\n$message\n";
        $headers = array(
            'From: no-reply@' . $domain,
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: 8bit',
        );
        if ($email !== '' && !preg_match('/[\r\n]/', $email)) {
            $headers[] = 'Reply-To: ' . $email;
        }
        @mail($to, $subject, $body, implode("\r\n", $headers));
    }
}

contact_back($lang, $back, array('sent' => 1));
