<?php
define('HD', true);
require __DIR__ . '/../inc/bootstrap.php';
require __DIR__ . '/_layout.php';
require __DIR__ . '/_crud.php';
$admin = require_admin();
crud_run(array(
    'table' => 'stats',
    'tab' => 'stats.php',
    'title' => 'الأرقام',
    'singular' => 'رقم',
    'intro' => 'أرقام تعبّر عن خبرتك (مثل عدد المشاريع أو سنوات الخبرة). تظهر ضمن قسم «عن المهندس».',
    'fields' => array(
        array('name' => 'value', 'label' => 'الرقم', 'type' => 'number', 'min' => 0, 'max' => 1000000, 'default' => 0),
        array('name' => 'suffix', 'label' => 'رمز بعد الرقم (مثل +)', 'type' => 'text', 'max' => 6),
        array('name' => 'label', 'label' => 'الوصف (مثل: مشروع منجز)', 'type' => 'text', 'bi' => true, 'required' => true, 'max' => 60),
    ),
    'summary' => function ($r) {
        return array($r['value'] . $r['suffix'], $r['label_ar'] !== '' ? $r['label_ar'] : $r['label_en']);
    },
), $admin);
