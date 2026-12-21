<?php
define('HD', true);
require __DIR__ . '/../inc/bootstrap.php';
require __DIR__ . '/_layout.php';
require __DIR__ . '/_crud.php';
$admin = require_admin();
crud_run(array(
    'table' => 'skills',
    'tab' => 'skills.php',
    'title' => 'المهارات',
    'singular' => 'مهارة',
    'intro' => 'مهاراتك الهندسية والبرامج التي تستخدمها. يظهر القسم في الموقع عندما تضيف مهارة واحدة على الأقل.',
    'fields' => array(
        array('name' => 'name', 'label' => 'اسم المهارة', 'type' => 'text', 'bi' => true, 'required' => true, 'max' => 80),
        array('name' => 'level', 'label' => 'مستوى الإتقان (0 يعني بدون شريط)', 'type' => 'number', 'min' => 0, 'max' => 100, 'default' => 0, 'help' => 'رقم من 0 إلى 100.'),
    ),
    'summary' => function ($r) {
        return array($r['name_ar'] !== '' ? $r['name_ar'] : $r['name_en'], (int)$r['level'] > 0 ? ((int)$r['level'] . '%') : '');
    },
), $admin);
