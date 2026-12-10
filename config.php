<?php
/*
 * إعدادات متجر بن ياسين
 * ---------------------------------------------------------------
 * قاعدة البيانات: اترك driver = sqlite للبدء بدون أي إعداد،
 * أو غيّره إلى mysql واكتب بيانات قاعدة البيانات من cPanel.
 *
 * على الاستضافة: اكتب إعداداتك الخاصة (مثل بيانات MySQL) في ملف
 * config.local.php بنفس الشكل، حتى لا يستبدلها النشر التلقائي من GitHub.
 */
$cfg = [
    'db' => [
        'driver' => 'sqlite',                       // sqlite أو mysql
        'path'   => __DIR__ . '/data/store.sqlite', // لـ sqlite فقط
        'host'   => 'localhost',                    // لـ mysql
        'name'   => '',                             // اسم قاعدة البيانات
        'user'   => '',                             // اسم المستخدم
        'pass'   => '',                             // كلمة المرور
    ],
    // اجعلها true فقط أثناء التطوير لعرض الأخطاء
    'debug' => false,
];

if (is_file(__DIR__ . '/config.local.php')) {
    $cfg = array_replace_recursive($cfg, require __DIR__ . '/config.local.php');
}
return $cfg;
