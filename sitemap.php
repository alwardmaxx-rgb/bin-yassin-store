<?php
require __DIR__ . '/inc/bootstrap.php';
header('Content-Type: application/xml; charset=utf-8');
$urls = [[site_url('/'), date('Y-m-d'), '1.0'], [site_url('/index.php?p=shop'), date('Y-m-d'), '0.8'], [site_url('/links/'), date('Y-m-d'), '0.6']];
foreach (rows('SELECT id FROM categories WHERE active = 1') as $c) $urls[] = [site_url('/index.php?p=shop&c=' . $c['id']), date('Y-m-d'), '0.7'];
foreach (rows('SELECT id, created_at FROM products WHERE active = 1 ORDER BY id DESC') as $p) $urls[] = [site_url('/index.php?p=product&id=' . $p['id']), substr((string)$p['created_at'], 0, 10) ?: date('Y-m-d'), '0.9'];
foreach (rows('SELECT slug, updated_at FROM pages WHERE active = 1') as $pg) $urls[] = [site_url('/index.php?p=page&s=' . rawurlencode($pg['slug'])), substr((string)$pg['updated_at'], 0, 10), '0.4'];
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach ($urls as [$u, $d, $pr]) {
    echo '  <url><loc>' . htmlspecialchars($u, ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</loc><lastmod>' . htmlspecialchars($d, ENT_XML1) . '</lastmod><priority>' . $pr . '</priority></url>' . "\n";
}
echo '</urlset>' . "\n";
