<?php
define('HD', true);
require __DIR__ . '/../inc/bootstrap.php';
check_admin_ip();
send_security_headers(true);
admin_session_start();
if (is_post()) {
    csrf_verify();
    $u = admin_user();
    audit('logout', $u ? (string)$u['username'] : '');
    admin_logout_session();
}
redirect('login.php');
