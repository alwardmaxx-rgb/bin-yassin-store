<?php
define('NO_SESSION', true);
require __DIR__ . '/inc/bootstrap.php';
header('Content-Type: application/xml; charset=utf-8');
// [الرابط، آخر تعديل إن كان معروفاً، الصور]
$urls = [[url(), '', []], [url('shop'), '', []], [base() . '/links/', '', []], [url('contact'), '', []]];
foreach (categories() as $c) if ((int)$c['n']) $urls[] = [url('shop', ['c' => $c['id']]), '', []];
$imgs = [];
foreach (rows('SELECT product_id, path FROM product_images ORDER BY sort, id') as $i) $imgs[(int)$i['product_id']][] = abs_url(upload_url($i['path']));
foreach (rows('SELECT id FROM products WHERE active = 1 ORDER BY id DESC') as $p) $urls[] = [url('product', ['id' => $p['id']]), '', $imgs[(int)$p['id']] ?? []];
foreach (rows('SELECT slug, updated_at FROM pages WHERE active = 1') as $pg) $urls[] = [url('page', ['s' => $pg['slug']]), substr((string)$pg['updated_at'], 0, 10), []];
$x = fn($s) => htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "\n";
foreach ($urls as [$u, $d, $im]) {
    echo '  <url><loc>' . $x(abs_url($u)) . '</loc>' . ($d !== '' ? '<lastmod>' . $x($d) . '</lastmod>' : '');
    foreach (array_slice($im, 0, 10) as $src) echo '<image:image><image:loc>' . $x($src) . '</image:loc></image:image>';
    echo "</url>\n";
}
echo "</urlset>\n";
