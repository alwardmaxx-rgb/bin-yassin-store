<?php $cats_nav = categories(); $cc = cart_count(); $cu = customer(); $cur = currency(); ?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<?php $store_n = setting('store_name', 'بن ياسين'); $ogt = $seo_title ?? (($title ?? '') !== '' && $title !== $store_n ? $title . ' | ' . $store_n : $store_n . ' | ' . setting('tagline', 'بيتك أسهل')); ?>
<title><?= e($ogt) ?></title>
<?php
$md = $meta_desc ?? setting('meta_description', 'متجر بن ياسين للأدوات المنزلية: أدوات المطبخ والتنظيف والتخزين والتقديم بأفضل الأسعار.');
// الرابط المعتمد بلا معاملات التتبع والترتيب والعملة
$canon = abs_url($canonical ?? url(preg_replace('/[^a-z_]/', '', (string)($_GET['p'] ?? 'home')) ?: 'home'));
$ogi = $og_image ?? abs_url(asset('assets/img/og.jpg'));
?>
<meta name="description" content="<?= e($md) ?>">
<?php if (!empty($noindex)): ?><meta name="robots" content="noindex, follow">
<?php else: ?><meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1">
<link rel="canonical" href="<?= e($canon) ?>">
<?php endif; ?>
<?php foreach (['google-site-verification' => 'google_verify', 'msvalidate.01' => 'bing_verify'] as $mn => $mk): if (setting($mk, '') !== ''): ?><meta name="<?= $mn ?>" content="<?= e(setting($mk)) ?>">
<?php endif; endforeach; ?>
<meta property="og:type" content="<?= isset($p) && !empty($og_image) ? 'product' : 'website' ?>">
<meta property="og:site_name" content="<?= e(setting('store_name', 'بن ياسين')) ?>">
<meta property="og:locale" content="ar_YE">
<meta property="og:title" content="<?= e($ogt) ?>">
<meta property="og:description" content="<?= e($md) ?>">
<meta property="og:url" content="<?= e($canon) ?>">
<meta property="og:image" content="<?= e($ogi) ?>">
<meta name="twitter:card" content="summary_large_image">
<?php $px = preg_replace('/\D/', '', (string)setting('meta_pixel', '')); $ga = preg_match('/^G-[A-Z0-9]{4,15}$/', (string)setting('ga4_id', '')) ? setting('ga4_id') : ''; ?>
<?php if ($ga): ?><script async src="https://www.googletagmanager.com/gtag/js?id=<?= e($ga) ?>"></script><script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments)}gtag('js',new Date());gtag('config','<?= e($ga) ?>');</script><?php endif; ?>
<?php if ($px): ?><script>!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');fbq('init','<?= e($px) ?>');fbq('track','PageView');</script><?php endif; ?>
<?php if (!empty($jsonld)): ?><script type="application/ld+json"><?= json_encode($jsonld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script><?php endif; ?>
<meta name="theme-color" content="#001745">
<meta name="color-scheme" content="light dark">
<script>/* يطبّق الوضع المحفوظ قبل رسم الصفحة لتجنب الوميض */try{var t=localStorage.getItem('by-theme');if(t==='dark'||t==='light')document.documentElement.setAttribute('data-theme',t)}catch(e){}</script>
<link rel="icon" href="<?= asset('assets/img/favicon.png') ?>">
<link rel="manifest" href="<?= base() ?>/manifest.webmanifest">
<link rel="apple-touch-icon" href="<?= base() ?>/assets/img/apple-touch-icon.png">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="<?= e(setting('store_name', 'بن ياسين')) ?>">
<link rel="preload" href="<?= base() ?>/assets/fonts/Cairo-Bold.ttf" as="font" type="font/ttf" crossorigin>
<link rel="stylesheet" href="<?= asset('assets/css/store.css') ?>">
</head>
<body>
<a class="sr" href="#main">تخطَّ إلى المحتوى</a>
<div class="topbar"><div class="wrap">
  <span class="hide-m"><?= e(setting('topbar_text', 'توصيل لجميع المحافظات | الدفع عند الاستلام')) ?></span>
  <span>للطلب واتساب: <b class="num"><?= e(setting('phone_orders', '785566941')) ?></b></span>
  <span class="tools">
  <button type="button" class="theme-t" id="themeT" aria-label="تبديل الوضع الفاتح والداكن" title="الوضع الفاتح / الداكن"><svg class="sun" viewBox="0 0 24 24"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg><svg class="moon" viewBox="0 0 24 24"><path d="M20 14.5A8 8 0 0 1 9.5 4a8 8 0 1 0 10.5 10.5z"/></svg></button>
  <span class="cur" aria-label="العملة">
    <a href="?<?= e(http_build_query(['cur' => 'YER'])) ?>" rel="nofollow" class="<?= $cur === 'YER' ? 'on' : '' ?>">ر.ي</a>
    <a href="?<?= e(http_build_query(['cur' => 'SAR'])) ?>" rel="nofollow" class="<?= $cur === 'SAR' ? 'on' : '' ?>">ر.س</a>
  </span>
  </span>
</div></div>
<header class="hdr"><div class="wrap">
  <a class="logo" href="<?= url() ?>" aria-label="<?= e(setting('store_name', 'بن ياسين')) ?>"><img class="lg-l" src="<?= asset('assets/img/logo-light-sm.webp') ?>" alt="<?= e(setting('store_name', 'بن ياسين')) ?>" width="120" height="52"><img class="lg-d" src="<?= asset('assets/img/logo-dark-sm.webp') ?>" alt="<?= e(setting('store_name', 'بن ياسين')) ?>" width="120" height="52"></a>
  <form class="search" action="<?= base() ?>/index.php" role="search">
    <input type="hidden" name="p" value="shop">
    <label class="sr" for="q">ابحث</label>
    <input id="q" type="search" name="q" value="<?= e($_GET['q'] ?? '') ?>" placeholder="ابحث عن قدر، علب تخزين، ممسحة…">
    <button type="submit">بحث</button>
  </form>
  <nav class="hacts" aria-label="الحساب والسلة">
    <a class="hbtn" href="<?= url($cu ? 'account' : 'login') ?>"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="4"/><path d="M4 21c1.5-4 4.5-6 8-6s6.5 2 8 6"/></svg><span class="lbl"><?= $cu ? e(mb_strimwidth($cu['name'], 0, 14, '…')) : 'دخول' ?></span></a>
    <a class="hbtn cartbtn" href="<?= url('cart') ?>"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 4h2l2.4 11.2a2 2 0 0 0 2 1.6h7.7a2 2 0 0 0 2-1.5L21 8H6"/><circle cx="10" cy="20.5" r="1.3"/><circle cx="17" cy="20.5" r="1.3"/></svg><span class="lbl">السلة</span><span class="badge" data-cart-count><?= $cc ?></span></a>
  </nav>
</div></header>
<nav class="nav" aria-label="الأقسام"><div class="wrap">
  <a href="<?= url() ?>" class="<?= ($_GET['p'] ?? 'home') === 'home' ? 'on' : '' ?>">الرئيسية</a>
  <a href="<?= url('shop', ['sale' => 1]) ?>" class="hot">العروض</a>
  <a href="<?= url('shop', ['bundle' => 1]) ?>">الباقات</a>
  <?php foreach ($cats_nav as $nc): ?>
  <a href="<?= url('shop', ['c' => $nc['id']]) ?>" class="<?= (int)($_GET['c'] ?? 0) === (int)$nc['id'] ? 'on' : '' ?>"><?= e($nc['name']) ?></a>
  <?php endforeach; ?>
  <a href="<?= url('track') ?>">تتبع طلبك</a>
</div></nav>
<div class="flashes"><?= flashes() ?></div>
<main id="main">
