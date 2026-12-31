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
    $store = setting('store_name', 'بن ياسين');
    $desc = trim(preg_replace('/\s+/u', ' ', (string)$p['description']));
    $md = $p['name'] . (effective_price($p) > 0 ? ' بسعر ' . money(effective_price($p), 'YER') : '') . ' من ' . $store . ' في اليمن.' . ($desc !== '' ? ' ' . $desc : ' ' . setting('topbar_text', 'توصيل لجميع المحافظات | الدفع عند الاستلام'));
    $md = mb_strimwidth($md, 0, 170, '…');
    $imgs = array_map(fn($i) => abs_url(upload_url($i['path'])), product_images((int)$p['id']));
    $price = effective_price($p);
    $ld = [
        '@context' => 'https://schema.org', '@type' => 'Product', 'name' => $p['name'], 'description' => $desc !== '' ? mb_substr($desc, 0, 1000) : $md,
        'sku' => (string)($p['sku'] ?? '') ?: 'BY-' . $p['id'],
        'offers' => [
            '@type' => 'Offer', 'url' => site_url('/index.php?p=product&id=' . $p['id']), 'priceCurrency' => 'YER', 'price' => (string)$price,
            'availability' => available_qty($p, []) > 0 ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
            'itemCondition' => 'https://schema.org/NewCondition', 'seller' => ['@id' => site_url('/#store')],
        ],
    ];
    if ($price < 1) unset($ld['offers']); // صنف بلا سعر: لا نعلن سعراً صفراً
    if ($imgs) $ld['image'] = $imgs;
    $rt = product_rating((int)$p['id']);
    if ($rt['count']) $ld['aggregateRating'] = ['@type' => 'AggregateRating', 'ratingValue' => (string)$rt['avg'], 'reviewCount' => (string)$rt['count']];
    if (isset($ld['offers']) && on_sale($p) && !empty($p['sale_ends'])) $ld['offers']['priceValidUntil'] = substr($p['sale_ends'], 0, 10);
    $cat = $p['category_id'] ? row('SELECT id, name FROM categories WHERE id = ? AND active = 1', [$p['category_id']]) : null;
    $trail = $cat ? [[$cat['name'], url('shop', ['c' => $cat['id']])]] : [];
    return ['seo_title' => ($price > 0 ? 'سعر ' : '') . $p['name'] . ' في اليمن | ' . $store, 'meta_desc' => $md, 'og_image' => $imgs[0] ?? null,
        'canonical' => url('product', ['id' => $p['id']]),
        'jsonld' => [$ld, store_ld(), breadcrumb_ld(array_merge($trail, [[$p['name'], url('product', ['id' => $p['id']])]]))]];
}

/** أين يعمل المتجر، للعناوين والأوصاف: «صنعاء واليمن» إن كُتبت المدينة في لوحة التحكم، وإلا «اليمن» */
function seo_place(): string
{
    $city = trim((string)setting('store_city', ''));
    return $city !== '' ? $city . ' واليمن' : 'اليمن';
}

function seo_home_title(): string
{
    if (($t = trim((string)setting('seo_title', ''))) !== '') return $t;
    $tag = trim((string)setting('tagline', ''));
    if (mb_strpos($tag, 'منزلي') !== false) return setting('store_name', 'بن ياسين') . ' | ' . $tag . (mb_strpos($tag, 'اليمن') === false ? ' في ' . seo_place() : '');
    return setting('store_name', 'بن ياسين') . ' | متجر أدوات منزلية ومطبخ في ' . seo_place();
}

/** وصف الرئيسية: ما كتبه صاحب المتجر، ومع النص الافتراضي نذكر المكان أيضاً */
function seo_home_desc(): string
{
    $def = 'متجر بن ياسين للأدوات المنزلية: أدوات المطبخ والتنظيف والتخزين والتقديم بأفضل الأسعار.';
    $d = trim((string)setting('meta_description', ''));
    return $d !== '' && $d !== $def ? $d : 'متجر ' . setting('store_name', 'بن ياسين') . ' للأدوات المنزلية في ' . seo_place() . ': أدوات المطبخ والتنظيف والتخزين والتقديم. ' . str_replace(' | ', '، ', (string)setting('topbar_text', 'توصيل لجميع المحافظات | الدفع عند الاستلام')) . '.';
}

/** العنوان مع المدينة إن لم تكن مذكورة فيه */
function store_address_line(): string
{
    $a = trim((string)setting('store_address', ''));
    $c = trim((string)setting('store_city', ''));
    return $c === '' || mb_strpos($a, $c) !== false ? $a : ($a === '' ? $c : $a . '، ' . $c);
}

/** رمز التحقق من جوجل أو Bing: يقبل الرمز وحده أو الوسم كاملاً. يرجع null إن لم يكن صحيحاً */
function verify_code(string $in): ?string
{
    $in = trim($in);
    if (preg_match('/content\s*=\s*["\']?([^"\'\s>]+)/i', $in, $m)) $in = $m[1];
    $in = preg_replace('/^google-site-verification\s*[=:]\s*/i', '', $in);
    return $in === '' || preg_match('/^[A-Za-z0-9_-]{16,100}$/', $in) ? $in : null;
}

/** حسابات المتجر وخرائط جوجل: رابط في كل سطر */
function store_links(): array
{
    return array_values(array_filter(array_map('trim', preg_split('/\R/u', (string)setting('social_links', ''))), fn($l) => (bool)preg_match('#^https?://\S+$#i', $l)));
}

/** بطاقة تعريف المتجر لمحركات البحث. لا نكتب عنواناً أو دواماً إلا إذا كتبه صاحب المتجر */
function store_ld(): array
{
    $addr = trim((string)setting('store_address', ''));
    $city = trim((string)setting('store_city', ''));
    $ld = [
        '@context' => 'https://schema.org', '@type' => $addr !== '' ? 'HomeGoodsStore' : 'OnlineStore', '@id' => site_url('/#store'),
        'name' => setting('store_name', 'بن ياسين'), 'url' => site_url('/'), 'logo' => abs_url(asset('assets/img/logo-light.png')), 'image' => abs_url(asset('assets/img/og.jpg')),
        'description' => setting('footer_about', 'متجر بن ياسين للأدوات المنزلية. كل ما يحتاجه بيتك من أدوات المطبخ والتنظيف والتخزين بجودة عالية وأسعار مناسبة.'),
        'telephone' => '+' . intl_phone((string)setting('phone_main', '785566940')),
        'areaServed' => ['@type' => 'Country', 'name' => 'اليمن'],
    ];
    if ($addr !== '' || $city !== '') $ld['address'] = array_filter(['@type' => 'PostalAddress', 'streetAddress' => $addr, 'addressLocality' => $city, 'addressCountry' => 'YE']);
    if ($addr !== '') $ld += ['currenciesAccepted' => 'YER, SAR'];
    if ($l = store_links()) $ld['sameAs'] = $l;
    return $ld;
}

/** مسار الصفحة: [[الاسم، الرابط]، ...] بعد الرئيسية */
function breadcrumb_ld(array $trail): array
{
    $items = [];
    foreach (array_merge([['الرئيسية', url()]], $trail) as $i => [$n, $u]) $items[] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $n, 'item' => abs_url($u)];
    return ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $items];
}

/** وصف القسم: ما كتبه صاحب المتجر، وإلا جملة من بيانات القسم الفعلية */
function category_intro(array $cat): string
{
    if (trim((string)($cat['description'] ?? '')) !== '') return trim($cat['description']);
    $pr = array_map('effective_price', rows('SELECT price, sale_price, sale_ends FROM products WHERE active = 1 AND price > 0 AND category_id = ?', [$cat['id']]));
    if (!$pr) return '';
    $n = count($pr);
    $txt = $cat['name'] . ' من ' . setting('store_name', 'بن ياسين') . ' في ' . seo_place() . ': ' . ($n === 1 ? 'منتج واحد' : ($n === 2 ? 'منتجان' : $n . ($n % 100 > 10 ? ' منتجاً' : ($n % 100 > 2 ? ' منتجات' : ' منتج'))));
    return $txt . (min($pr) === max($pr) ? ' بسعر ' . money(min($pr), 'YER') : ' بأسعار من ' . money(min($pr), 'YER') . ' إلى ' . money(max($pr), 'YER')) . '. ' . str_replace(' | ', '، ', (string)setting('topbar_text', 'توصيل لجميع المحافظات | الدفع عند الاستلام')) . '.';
}

/** أسئلة وأجوبة من بيانات المتجر الحالية. تظهر للزائر، ومنها تأخذ جوجل ومواقع الذكاء معلوماتها */
function store_facts(array $cats): array
{
    $store = setting('store_name', 'بن ياسين');
    $city = trim((string)setting('store_city', ''));
    $addr = trim((string)setting('store_address', ''));
    $hours = trim((string)setting('store_hours', ''));
    $names = array_column(array_filter($cats, fn($c) => (int)$c['n'] > 0), 'name');
    $total = array_sum(array_column($cats, 'n'));
    $out = [["ما هو متجر {$store}؟", "{$store} متجر يمني للأدوات المنزلية" . ($city !== '' ? " في {$city}" : '') . '، يبيع عبر الإنترنت'
        . ($names ? ' منتجات من أقسام: ' . implode('، ', array_slice($names, 0, 10)) . '.' : '.') . ($total >= 20 ? " يعرض الموقع أكثر من " . (intdiv($total - 1, 10) * 10) . ' منتج بأسعارها.' : '')]];
    if ($addr !== '' || $hours !== '') $out[] = ['أين يقع المتجر ومتى يفتح؟', implode('. ', array_filter([$addr !== '' ? 'العنوان: ' . store_address_line() : '', $hours !== '' ? 'الدوام: ' . $hours : ''])) . '.'];
    $z = zones();
    $out[] = ['إلى أين توصلون وكم رسوم التوصيل؟', $z
        ? 'نوصل إلى: ' . implode('، ', array_map(fn($r) => $r['name'] . ' (' . ((int)$r['fee'] ? money((int)$r['fee'], 'YER') : 'مجاناً') . ')', array_slice($z, 0, 15))) . (count($z) > 15 ? '، ومناطق أخرى تظهر عند إتمام الطلب' : '') . '.'
        : str_replace(' | ', '، ', (string)setting('topbar_text', 'توصيل لجميع المحافظات | الدفع عند الاستلام')) . '. اسألنا على الواتساب عن رسوم منطقتك.'];
    $pay = [];
    foreach (['cod' => 'الدفع عند الاستلام', 'transfer' => 'التحويل عبر محفظة أو بنك', 'whatsapp' => 'الطلب عبر الواتساب'] as $k => $l) if (setting('pay_' . $k, '1') === '1') $pay[] = $l;
    if ($pay) $out[] = ['كيف أطلب وأدفع؟', "اطلب من الموقع مباشرة، أو على الواتساب \u{2066}+" . intl_phone((string)setting('phone_orders', '785566941')) . "\u{2069}. " . 'الطرق المتاحة: ' . implode('، ', $pay) . '.'];
    if (row("SELECT id FROM pages WHERE slug = 'returns' AND active = 1")) $out[] = ['هل يمكنني استبدال المنتج؟', 'نعم، خلال 7 أيام من الاستلام حسب شروط سياسة الاستبدال والاسترجاع.', url('page', ['s' => 'returns'])];
    return $out;
}
