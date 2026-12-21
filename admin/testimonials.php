<?php
define('HD', true);
require __DIR__ . '/../inc/bootstrap.php';
require __DIR__ . '/_layout.php';
require __DIR__ . '/_crud.php';
$admin = require_admin();
crud_run(array(
    'table' => 'testimonials',
    'tab' => 'testimonials.php',
    'title' => 'آراء العملاء',
    'singular' => 'رأي',
    'intro' => 'أضف آراء عملاء حقيقيين فقط وبموافقتهم. يظهر القسم عند إضافة رأي واحد على الأقل.',
    'fields' => array(
        array('name' => 'name', 'label' => 'اسم العميل', 'type' => 'text', 'bi' => true, 'required' => true, 'max' => 80),
        array('name' => 'role', 'label' => 'صفته أو مدينته (اختياري)', 'type' => 'text', 'bi' => true, 'max' => 80),
        array('name' => 'text', 'label' => 'نص الرأي', 'type' => 'textarea', 'bi' => true, 'required' => true, 'max' => 800),
    ),
    'summary' => function ($r) {
        $t = $r['name_ar'] !== '' ? $r['name_ar'] : $r['name_en'];
        $s = $r['text_ar'] !== '' ? $r['text_ar'] : $r['text_en'];
        return array($t, mb_substr($s, 0, 70));
    },
), $admin);
