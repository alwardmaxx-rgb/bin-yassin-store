<?php
$cur_p = $_GET['p'] ?? 'dashboard';
$nNew = (int)val("SELECT COUNT(*) FROM orders WHERE status = 'new'");
$nav = [
  ['dashboard', 'لوحة المعلومات', '◧'], ['orders', 'الطلبات', '🧾'], ['products', 'المنتجات', '📦'], ['categories', 'الأقسام', '🗂'],
  ['coupons', 'الكوبونات والعروض', '🏷'], ['zones', 'مناطق التوصيل', '🚚'], ['customers', 'العملاء', '👥'], ['reports', 'التقارير', '📈'], ['pages', 'صفحات المتجر', '📄'],
];
$active = fn($k) => $cur_p === $k || ($k === 'products' && $cur_p === 'product') || ($k === 'orders' && $cur_p === 'order') || ($k === 'pages' && $cur_p === 'page_edit');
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
<body data-poll="<?= e(aurl('poll')) ?>">
<div class="app">
<aside class="sb" id="sb">
  <div class="brand"><img src="<?= asset('assets/img/logo-dark.png') ?>" alt=""><div><b><?= e(setting('store_name', 'بن ياسين')) ?></b><small>لوحة التحكم</small></div></div>
  <nav>
    <?php foreach ($nav as [$k, $l, $i]): ?>
    <a href="<?= aurl($k) ?>" class="<?= $active($k) ? 'on' : '' ?>"><span aria-hidden="true"><?= $i ?></span><?= e($l) ?><?php if ($k === 'orders'): ?><span class="c" data-new-count <?= $nNew ? '' : 'hidden' ?>><?= $nNew ?></span><?php endif; ?></a>
    <?php endforeach; ?>
    <div class="sec">الإدارة</div>
    <a href="<?= aurl('settings') ?>" class="<?= $active('settings') ? 'on' : '' ?>"><span aria-hidden="true">⚙</span>الإعدادات</a>
    <a href="<?= aurl('admins') ?>" class="<?= $active('admins') ? 'on' : '' ?>"><span aria-hidden="true">🔐</span>المشرفون</a>
    <a href="<?= url() ?>" target="_blank"><span aria-hidden="true">↗</span>عرض المتجر</a>
  </nav>
  <div class="foot">مرحباً <?= e(admin()['name']) ?><br><a href="<?= aurl('logout') ?>">تسجيل الخروج</a></div>
</aside>
<main class="main">
  <div class="top">
    <h1><?= e($title ?? '') ?></h1>
    <div style="display:flex;gap:8px;flex-wrap:wrap"><button type="button" class="btn btn-g" id="bellBtn">🔕 فعّل تنبيه الطلبات</button><?= $actions ?? '' ?><button class="btn btn-g mtoggle" type="button" onclick="document.getElementById('sb').classList.toggle('open')" aria-label="القائمة">☰</button></div>
  </div>
  <?= flashes() ?>
