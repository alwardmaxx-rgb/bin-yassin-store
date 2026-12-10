<?php
/** الرابط الكامل للموقع (من الإعدادات إن وُجد، وإلا من الطلب الحالي) */
function site_url(string $path = ''): string
{
    $base = rtrim((string)setting('site_url', ''), '/');
    if ($base === '') {
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
        $host = preg_replace('/[^a-zA-Z0-9.:\-\[\]]/', '', $_SERVER['HTTP_HOST'] ?? 'localhost');
        $base = ($https ? 'https' : 'http') . '://' . $host . base();
    }
    return $base . $path;
}

/** تحويل رابط نسبي يبدأ بـ base() إلى رابط كامل */
function abs_url(string $rel): string
{
    if (preg_match('#^https?://#', $rel)) return $rel;
    $b = base();
    if ($b !== '' && str_starts_with($rel, $b)) $rel = substr($rel, strlen($b));
    return site_url($rel);
}

/** وصف المنتج وصورته وبياناته المنظمة لمحركات البحث والمشاركة */
function product_seo(array $p): array
{
    $desc = trim(preg_replace('/\s+/u', ' ', (string)$p['description']));
    $md = $desc !== '' ? mb_substr($desc, 0, 155) : $p['name'] . ' من ' . setting('store_name', 'بن ياسين') . ' بسعر ' . money(effective_price($p), 'YER');
    $imgs = array_map(fn($i) => abs_url(upload_url($i['path'])), product_images((int)$p['id']));
    $price = effective_price($p);
    $ld = [
        '@context' => 'https://schema.org', '@type' => 'Product', 'name' => $p['name'], 'description' => $md,
        'sku' => 'BY-' . $p['id'], 'brand' => ['@type' => 'Brand', 'name' => setting('store_name', 'بن ياسين')],
        'offers' => [
            '@type' => 'Offer', 'url' => site_url('/index.php?p=product&id=' . $p['id']), 'priceCurrency' => 'YER', 'price' => (string)$price,
            'availability' => (int)$p['stock'] > 0 ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
            'itemCondition' => 'https://schema.org/NewCondition',
        ],
    ];
    if ($imgs) $ld['image'] = $imgs;
    $rt = product_rating((int)$p['id']);
    if ($rt['count']) $ld['aggregateRating'] = ['@type' => 'AggregateRating', 'ratingValue' => (string)$rt['avg'], 'reviewCount' => (string)$rt['count']];
    if (on_sale($p) && !empty($p['sale_ends'])) $ld['offers']['priceValidUntil'] = substr($p['sale_ends'], 0, 10);
    return ['meta_desc' => $md, 'og_image' => $imgs[0] ?? null, 'jsonld' => $ld];
}
