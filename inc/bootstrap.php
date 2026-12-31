<?php
declare(strict_types=1);

define('ROOT', dirname(__DIR__));
$GLOBALS['CFG'] = require ROOT . '/config.php';

error_reporting(E_ALL);
ini_set('display_errors', $GLOBALS['CFG']['debug'] ? '1' : '0');
date_default_timezone_set('Asia/Aden');
mb_internal_encoding('UTF-8');

// واجهة التطبيق (app-api.php) بلا جلسات
if (!defined('NO_SESSION') && session_status() !== PHP_SESSION_ACTIVE) {
    session_name('by_session');
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'path'     => '/',
    ]);
    session_start();
}

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');

require ROOT . '/inc/db.php';
require ROOT . '/inc/helpers.php';
require ROOT . '/inc/schema.php';
require ROOT . '/inc/catalog.php';
require ROOT . '/inc/cart.php';
require ROOT . '/inc/orders.php';
require ROOT . '/inc/pages.php';
require ROOT . '/inc/notify.php';
require ROOT . '/inc/seo.php';
require ROOT . '/inc/stock.php';
require ROOT . '/inc/messaging.php';
require ROOT . '/inc/growth.php';
require ROOT . '/inc/app.php';
require ROOT . '/inc/delivery.php';
require ROOT . '/inc/partners.php';
require ROOT . '/inc/assistant.php';

ensure_schema();
ensure_default_pages();
