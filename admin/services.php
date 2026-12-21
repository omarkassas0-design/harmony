<?php
define('HD', true);
require __DIR__ . '/../inc/bootstrap.php';
require __DIR__ . '/_layout.php';
require __DIR__ . '/_crud.php';
$admin = require_admin();
crud_run(array(
    'table' => 'services',
    'tab' => 'services.php',
    'title' => 'الخدمات',
    'singular' => 'خدمة',
    'intro' => 'الخدمات التي تظهر في الموقع. أضف أو عدّل أو احذف أو أعد ترتيبها بالأسهم.',
    'fields' => array(
        array('name' => 'title', 'label' => 'اسم الخدمة', 'type' => 'text', 'bi' => true, 'required' => true, 'max' => 80),
        array('name' => 'desc', 'label' => 'وصف الخدمة', 'type' => 'textarea', 'bi' => true, 'max' => 600),
        array('name' => 'icon', 'label' => 'الأيقونة', 'type' => 'icon'),
    ),
    'summary' => function ($r) {
        return array($r['title_ar'] !== '' ? $r['title_ar'] : $r['title_en'], $r['title_ar'] !== '' && $r['title_en'] !== '' ? $r['title_en'] : '');
    },
), $admin);
