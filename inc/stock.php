<?php
/* المخزون: البحث بالرمز، والتحديث، والتنبيه عند رجوع التوفر */

function find_product_by_code(string $code): ?array
{
    $code = trim($code);
    if ($code === '') return null;
    return row('SELECT * FROM products WHERE sku = ? OR barcode = ? LIMIT 1', [$code, $code])
        ?? (ctype_digit($code) && strlen($code) < 9 ? row('SELECT * FROM products WHERE id = ?', [(int)$code]) : null);
}

/** يضبط مخزون منتج ويطلق تنبيهات «أعلمني» إن رجع التوفر */
function set_stock(int $pid, int $qty): void
{
    $old = (int)val('SELECT stock FROM products WHERE id = ?', [$pid]);
    q('UPDATE products SET stock = ? WHERE id = ?', [max(0, $qty), $pid]);
    if ($old < 1 && $qty > 0) after_restock($pid);
}

function after_restock(int $pid): void
{
    if (function_exists('notify_stock_alerts')) notify_stock_alerts($pid);
}

/** قراءة ملف CSV (يدعم الفاصلة والفاصلة المنقوطة والتاب وملفات Excel العربية) */
function read_csv(string $path): array
{
    $raw = file_get_contents($path);
    if ($raw === false || $raw === '') return [];
    if (str_starts_with($raw, "\xEF\xBB\xBF")) $raw = substr($raw, 3);
    if (!mb_check_encoding($raw, 'UTF-8')) $raw = mb_convert_encoding($raw, 'UTF-8', 'Windows-1256');
    $first = strtok($raw, "\n");
    $delims = [',' => substr_count($first, ','), ';' => substr_count($first, ';'), "\t" => substr_count($first, "\t")];
    arsort($delims);
    $d = array_key_first($delims);
    $fh = fopen('php://temp', 'r+');
    fwrite($fh, $raw);
    rewind($fh);
    $head = null;
    $out = [];
    while (($r = fgetcsv($fh, 0, $d, '"', '\\')) !== false) {
        if ($r === [null] || !array_filter($r, fn($x) => trim((string)$x) !== '')) continue;
        if ($head === null) { $head = array_map(fn($h) => csv_key(trim((string)$h)), $r); continue; }
        $row = [];
        foreach ($head as $i => $k) if ($k !== '') $row[$k] = trim((string)($r[$i] ?? ''));
        $out[] = $row;
    }
    fclose($fh);
    return $out;
}

/** أسماء الأعمدة بالعربية أو الإنجليزية */
function csv_key(string $h): string
{
    $map = [
        'id' => 'id', 'رقم' => 'id', 'sku' => 'sku', 'الرمز' => 'sku', 'رمز المنتج' => 'sku', 'barcode' => 'barcode', 'الباركود' => 'barcode',
        'name' => 'name', 'الاسم' => 'name', 'اسم المنتج' => 'name', 'category' => 'category', 'القسم' => 'category',
        'price' => 'price', 'السعر' => 'price', 'sale_price' => 'sale_price', 'سعر العرض' => 'sale_price', 'cost' => 'cost', 'التكلفة' => 'cost',
        'stock' => 'stock', 'المخزون' => 'stock', 'الكمية' => 'stock', 'description' => 'description', 'الوصف' => 'description',
        'active' => 'active', 'ظاهر' => 'active', 'featured' => 'featured', 'مميز' => 'featured',
    ];
    return $map[mb_strtolower($h)] ?? '';
}

/** استيراد المنتجات. يرجع ملخص النتيجة */
function import_products(array $rows, bool $create, bool $stockOnly): array
{
    $res = ['updated' => 0, 'created' => 0, 'skipped' => 0, 'errors' => []];
    $catId = function (string $name) {
        if ($name === '') return null;
        $c = row('SELECT id FROM categories WHERE name = ?', [$name]);
        return $c ? (int)$c['id'] : insert('categories', ['name' => $name, 'slug' => slugify($name, 'categories'), 'sort' => 50, 'active' => 1]);
    };
    $num = fn($v) => $v === '' ? null : (int)preg_replace('/[^\d-]/', '', strtr($v, ['٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9']));
    db()->beginTransaction();
    foreach ($rows as $i => $r) {
        $line = $i + 2;
        $p = null;
        foreach (['sku', 'barcode'] as $k) if (!$p && ($r[$k] ?? '') !== '') $p = row("SELECT * FROM products WHERE $k = ?", [$r[$k]]);
        if (!$p && ($r['id'] ?? '') !== '') $p = row('SELECT * FROM products WHERE id = ?', [(int)$r['id']]);
        if ($p) {
            $d = [];
            if (isset($r['stock']) && $r['stock'] !== '') $d['stock'] = max(0, (int)$num($r['stock']));
            if (!$stockOnly) {
                foreach (['price', 'cost'] as $k) if (isset($r[$k]) && $r[$k] !== '') $d[$k] = max(0, (int)$num($r[$k]));
                if (array_key_exists('sale_price', $r)) $d['sale_price'] = $r['sale_price'] === '' ? null : max(0, (int)$num($r['sale_price']));
                foreach (['name', 'description', 'sku', 'barcode'] as $k) if (($r[$k] ?? '') !== '') $d[$k] = mb_substr($r[$k], 0, $k === 'description' ? 5000 : 180);
                if (($r['category'] ?? '') !== '') $d['category_id'] = $catId($r['category']);
                foreach (['active', 'featured'] as $k) if (($r[$k] ?? '') !== '') $d[$k] = in_array(mb_strtolower($r[$k]), ['1', 'yes', 'نعم', 'true'], true) ? 1 : 0;
            }
            if (!$d) { $res['skipped']++; continue; }
            $was = (int)$p['stock'];
            update('products', $d, (int)$p['id']);
            if ($was < 1 && ($d['stock'] ?? 0) > 0) after_restock((int)$p['id']);
            $res['updated']++;
        } elseif ($create && !$stockOnly && ($r['name'] ?? '') !== '') {
            $price = (int)$num($r['price'] ?? '');
            if ($price < 1) { $res['errors'][] = "السطر $line: لا يوجد سعر للمنتج الجديد."; continue; }
            insert('products', [
                'name' => mb_substr($r['name'], 0, 180), 'slug' => slugify($r['name'], 'products'), 'category_id' => $catId($r['category'] ?? ''),
                'description' => $r['description'] ?? '', 'price' => $price, 'sale_price' => ($r['sale_price'] ?? '') === '' ? null : (int)$num($r['sale_price']),
                'cost' => (int)$num($r['cost'] ?? '0'), 'stock' => max(0, (int)$num($r['stock'] ?? '0')), 'sku' => ($r['sku'] ?? '') ?: null,
                'barcode' => ($r['barcode'] ?? '') ?: null, 'is_bundle' => 0, 'featured' => 0, 'active' => 1, 'created_at' => now(),
            ]);
            $res['created']++;
        } else {
            $res['skipped']++;
            if (count($res['errors']) < 20) $res['errors'][] = "السطر $line: لم نجد المنتج" . (($r['sku'] ?? $r['barcode'] ?? '') !== '' ? ' (' . ($r['sku'] ?? $r['barcode']) . ')' : '') . '.';
        }
    }
    db()->commit();
    return $res;
}
