<?php
/** السعر الفعلي (يطبق سعر العرض إن كان ساري المفعول) */
function on_sale(array $p): bool
{
    return $p['sale_price'] !== null && (int)$p['sale_price'] > 0 && (int)$p['sale_price'] < (int)$p['price']
        && (empty($p['sale_ends']) || $p['sale_ends'] > now());
}

function effective_price(array $p): int
{
    return on_sale($p) ? (int)$p['sale_price'] : (int)$p['price'];
}

function discount_pct(array $p): int
{
    return on_sale($p) ? (int)round(100 - ((int)$p['sale_price'] * 100 / max(1, (int)$p['price']))) : 0;
}

function product_image(int $pid): ?string
{
    return val('SELECT path FROM product_images WHERE product_id = ? ORDER BY sort, id LIMIT 1', [$pid]);
}

function product_images(int $pid): array
{
    return rows('SELECT * FROM product_images WHERE product_id = ? ORDER BY sort, id', [$pid]);
}

/** خيارات المنتج مع قيمها */
function product_options(int $pid): array
{
    $opts = rows('SELECT * FROM product_options WHERE product_id = ? ORDER BY sort, id', [$pid]);
    foreach ($opts as &$o) {
        $o['values'] = rows('SELECT * FROM product_option_values WHERE option_id = ? ORDER BY sort, id', [$o['id']]);
    }
    return $opts;
}

function bundle_items(int $bid): array
{
    return rows('SELECT b.qty, p.id, p.name, p.slug, p.stock, p.price FROM bundle_items b JOIN products p ON p.id = b.product_id WHERE b.bundle_id = ? ORDER BY b.id', [$bid]);
}

/** الكمية المتاحة لمنتج مع قيم خيارات محددة */
function available_qty(array $p, array $values): int
{
    $avail = (int)$p['stock'];
    foreach ($values as $v) {
        if ($v['stock'] !== null) $avail = min($avail, (int)$v['stock']);
    }
    if ((int)$p['is_bundle']) {
        foreach (bundle_items((int)$p['id']) as $b) {
            $avail = min($avail, intdiv((int)$b['stock'], max(1, (int)$b['qty'])));
        }
    }
    return max(0, $avail);
}

/** قائمة المنتجات مع الصورة الأولى */
function list_products(array $f = [], int $limit = 24, int $offset = 0, bool $count = false)
{
    $w = ['p.active = 1'];
    $p = [];
    if (!empty($f['category'])) { $w[] = 'p.category_id = ?'; $p[] = (int)$f['category']; }
    if (!empty($f['q'])) { $w[] = '(p.name LIKE ? OR p.description LIKE ?)'; $p[] = '%' . $f['q'] . '%'; $p[] = '%' . $f['q'] . '%'; }
    if (!empty($f['featured'])) $w[] = 'p.featured = 1';
    if (!empty($f['bundle'])) $w[] = 'p.is_bundle = 1';
    if (!empty($f['sale'])) { $w[] = 'p.sale_price IS NOT NULL AND p.sale_price > 0 AND p.sale_price < p.price AND (p.sale_ends IS NULL OR p.sale_ends = \'\' OR p.sale_ends > ?)'; $p[] = now(); }
    $where = 'WHERE ' . implode(' AND ', $w);
    if ($count) return (int)val("SELECT COUNT(*) FROM products p $where", $p);
    $order = match ($f['sort'] ?? '') {
        'price_asc'  => 'COALESCE(NULLIF(p.sale_price,0), p.price) ASC',
        'price_desc' => 'COALESCE(NULLIF(p.sale_price,0), p.price) DESC',
        'name'       => 'p.name ASC',
        default      => 'p.featured DESC, p.id DESC',
    };
    $sql = "SELECT p.*, (SELECT path FROM product_images i WHERE i.product_id = p.id ORDER BY i.sort, i.id LIMIT 1) AS image
            FROM products p $where ORDER BY $order LIMIT " . (int)$limit . ' OFFSET ' . (int)$offset;
    return rows($sql, $p);
}

function categories(bool $activeOnly = true): array
{
    return rows('SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id AND p.active = 1) AS n FROM categories c'
        . ($activeOnly ? ' WHERE c.active = 1' : '') . ' ORDER BY c.sort, c.name');
}

function zones(bool $activeOnly = true): array
{
    return rows('SELECT * FROM zones' . ($activeOnly ? ' WHERE active = 1' : '') . ' ORDER BY sort, name');
}
