<?php
$cur_p = $_GET['p'] ?? 'dashboard';
$nNew = can('orders') ? (int)val("SELECT COUNT(*) FROM orders WHERE status = 'new'") : 0;
$groups = [
  'المبيعات' => [['dashboard', 'لوحة المعلومات', '◧'], ['orders', 'الطلبات', '🧾'], ['pos', 'نقطة البيع (كاشير)', '🖩'], ['couriers', 'المناديب والتحصيل', '🛵'], ['delivery_apps', 'تطبيقات التوصيل', '🚀'], ['my_deliveries', 'توصيلاتي', '🛵'], ['customers', 'العملاء', '👥'], ['abandoned', 'السلات المتروكة', '🛒']],
  'المتجر' => [['products', 'المنتجات', '📦'], ['categories', 'الأقسام', '🗂'], ['import', 'استيراد وتصدير', '⇅'], ['stock_alerts', 'طلبات «أعلمني»', '🔔'], ['reviews', 'التقييمات', '★'], ['coupons', 'الكوبونات والمؤثرون', '🏷'], ['zones', 'مناطق التوصيل', '🚚'], ['branches', 'الفروع', '🏬'], ['pages', 'صفحات المتجر', '📄']],
  'المالية' => [['reports', 'التقارير والأرباح', '📈'], ['expenses', 'المصروفات', '💸']],
  'الإدارة' => [['seo', 'الظهور في جوجل', '🔎'], ['partners', 'المتاجر الشريكة', '🤝'], ['messages', 'سجل الرسائل', '✉'], ['integrations', 'الربط والرسائل', '🔌'], ['settings', 'الإعدادات', '⚙'], ['backups', 'النسخ الاحتياطي', '💾'], ['admins', 'الموظفون والصلاحيات', '🔐']],
];
$alias = ['product' => 'products', 'order' => 'orders', 'page_edit' => 'pages', 'deliver' => 'my_deliveries'];
$active = fn($k) => $cur_p === $k || ($alias[$cur_p] ?? '') === $k;
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title><?= e($title ?? 'لوحة التحكم') ?> | لوحة تحكم <?= e(setting('store_name', 'بن ياسين')) ?></title>
<link rel="icon" href="<?= asset('assets/img/favicon.png') ?>">
<link rel="stylesheet" href="<?= asset('assets/css/admin.css') ?>">
</head>
<body<?php if (can('poll')): ?> data-poll="<?= e(aurl('poll')) ?>"<?php endif; ?>>
<div class="app">
<aside class="sb" id="sb">
  <div class="brand"><img src="<?= asset('assets/img/logo-dark.png') ?>" alt=""><div><b><?= e(setting('store_name', 'بن ياسين')) ?></b><small>لوحة التحكم</small></div></div>
  <nav>
    <?php foreach ($groups as $navG => $navItems): $navVis = array_filter($navItems, fn($navIt) => can($navIt[0]) && !($navIt[0] === 'my_deliveries' && (admin()['role'] ?? 'admin') !== 'courier')); if (!$navVis) continue; ?>
    <div class="sec"><?= e($navG) ?></div>
    <?php foreach ($navVis as [$navK, $navL, $navI]): ?>
    <a href="<?= aurl($navK) ?>" class="<?= $active($navK) ? 'on' : '' ?>"><span aria-hidden="true"><?= $navI ?></span><?= e($navL) ?><?php if ($navK === 'orders'): ?><span class="c" data-new-count <?= $nNew ? '' : 'hidden' ?>><?= $nNew ?></span><?php endif; ?></a>
    <?php endforeach; endforeach; ?>
    <a href="<?= url() ?>" target="_blank"><span aria-hidden="true">↗</span>عرض المتجر</a>
  </nav>
  <div class="foot">مرحباً <?= e(admin()['name']) ?> <small>(<?= e(ROLES[admin()['role'] ?? 'admin'] ?? '') ?>)</small><br><a href="<?= aurl('logout') ?>">تسجيل الخروج</a></div>
</aside>
<main class="main">
  <div class="top">
    <h1><?= e($title ?? '') ?></h1>
    <div style="display:flex;gap:8px;flex-wrap:wrap"><?php if (can('poll')): ?><button type="button" class="btn btn-g" id="bellBtn">🔕 فعّل تنبيه الطلبات</button><?php endif; ?><?= $actions ?? '' ?><button class="btn btn-g mtoggle" type="button" onclick="document.getElementById('sb').classList.toggle('open')" aria-label="القائمة">☰</button></div>
  </div>
  <?= flashes() ?>
