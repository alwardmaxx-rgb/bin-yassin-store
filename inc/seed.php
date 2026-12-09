<?php
/** بيانات تجريبية للبدء (يمكن حذفها من لوحة التحكم) */
function seed_demo(): void
{
    $pdo = db();
    $pdo->beginTransaction();

    $cats = [];
    foreach (['أدوات المطبخ', 'أدوات التقديم والضيافة', 'التخزين والتنظيم', 'التنظيف'] as $i => $c) {
        $cats[$i] = insert('categories', ['name' => $c, 'slug' => slugify($c, 'categories'), 'sort' => $i, 'active' => 1]);
    }

    $dir = ROOT . '/uploads/products/demo';
    if (!is_dir($dir)) mkdir($dir, 0775, true);
    $img = function (int $pid, string $key) use ($dir) {
        $src = ROOT . "/assets/demo/$key.jpg";
        if (is_file($src) && copy($src, "$dir/$key.jpg")) insert('product_images', ['product_id' => $pid, 'path' => "uploads/products/demo/$key.jpg", 'sort' => 0]);
    };

    // [مفتاح الصورة، القسم، الاسم، السعر، سعر العرض، المخزون، مميز، الوصف، الخيارات]
    $products = [
        ['p1', 0, 'طقم قدور جرانيت 5 قطع', 45000, 39000, 12, 1, "طقم قدور من الجرانيت بطبقة غير لاصقة، يناسب جميع أنواع المواقد.\nيتضمن 3 قدور بأغطية زجاجية ومقلاة وطاسة.\nسهل التنظيف وخالٍ من مادة PFOA.", []],
        ['p2', 0, 'قدر ضغط ستانلس ستيل', 28000, null, 8, 0, "قدر ضغط من الستانلس ستيل بصمام أمان مزدوج.\nيوفّر وقت الطبخ حتى 70%.", ['السعة' => [['7 لتر', 0, 4], ['9 لتر', 4000, 3], ['11 لتر', 7000, 2]]]],
        ['p3', 0, 'مقلاة جرانيت غير لاصقة', 9500, null, 25, 1, "مقلاة جرانيت غير لاصقة بمقبض مريح لا يسخن.\nتحتاج زيتاً أقل، وتُنظف بسهولة.", ['المقاس' => [['24 سم', 0, null], ['28 سم', 2000, null], ['32 سم', 3500, null]]]],
        ['p4', 0, 'طقم سكاكين 6 قطع مع حامل', 14000, 11500, 15, 0, "سكاكين من الستانلس ستيل المقاوم للصدأ مع حامل خشبي.", []],
        ['p5', 0, 'لوح تقطيع خشب بامبو', 4500, null, 30, 0, "لوح تقطيع من خشب البامبو الطبيعي، لا يمتص الروائح.", []],
        ['p6', 1, 'ترمس شاي وقهوة 1 لتر', 7500, null, 20, 1, "ترمس يحافظ على حرارة المشروب حتى 12 ساعة.", ['اللون' => [['أسود', 0, 8], ['ذهبي', 1000, 6], ['فضي', 0, 6]]]],
        ['p7', 1, 'طقم فناجين قهوة 12 قطعة', 8000, null, 18, 0, "6 فناجين مع 6 صحون بتصميم أنيق للضيافة.", []],
        ['p8', 1, 'صينية تقديم مذهبة', 6500, 5500, 3, 0, "صينية تقديم بحواف مذهبة، مثالية لتقديم القهوة والحلويات.", []],
        ['p9', 2, 'علب حفظ طعام محكمة 10 قطع', 12000, 9900, 22, 1, "علب حفظ بأحجام مختلفة بإغلاق محكم يمنع التسرب.\nآمنة للثلاجة والمايكروويف.", []],
        ['p10', 2, 'منظم بهارات دوّار 16 علبة', 8500, null, 10, 0, "منظم دوّار يوفّر المساحة مع 16 علبة زجاجية وملصقات.", []],
        ['p11', 3, 'ممسحة دوّارة مع دلو', 15000, null, 9, 1, "ممسحة دوّارة بنظام عصر ذاتي، مع رأسين إضافيين من المايكروفايبر.", []],
        ['p12', 3, 'مناشف مايكروفايبر 6 قطع', 3500, null, 40, 0, "مناشف تنظيف عالية الامتصاص لا تترك أثراً على الزجاج والأسطح.", []],
    ];
    $ids = [];
    foreach ($products as [$key, $ci, $name, $price, $sale, $stock, $feat, $desc, $opts]) {
        $pid = insert('products', [
            'category_id' => $cats[$ci], 'name' => $name, 'slug' => slugify($name, 'products'), 'description' => $desc,
            'price' => $price, 'sale_price' => $sale, 'sale_ends' => null, 'stock' => $stock, 'is_bundle' => 0,
            'featured' => $feat, 'active' => 1, 'created_at' => now(),
        ]);
        $ids[$key] = $pid;
        $img($pid, $key);
        $si = 0;
        foreach ($opts as $oname => $vals) {
            $oid = insert('product_options', ['product_id' => $pid, 'name' => $oname, 'sort' => $si++]);
            foreach ($vals as $vi => [$v, $diff, $vs]) {
                insert('product_option_values', ['option_id' => $oid, 'value' => $v, 'price_diff' => $diff, 'stock' => $vs, 'sort' => $vi]);
            }
        }
    }

    $bundles = [
        ['b1', 0, 'باقة مطبخ العروس', 72000, 10, "كل ما يحتاجه مطبخ العروس في باقة واحدة بسعر أقل من شراء القطع منفردة، مع تغليف مجاني.", [['p1', 1], ['p3', 1], ['p4', 1], ['p5', 1], ['p9', 1]]],
        ['b2', 3, 'باقة التنظيف الشاملة', 18500, 8, "ممسحة دوّارة مع دلو و12 منشفة مايكروفايبر.", [['p11', 1], ['p12', 2]]],
    ];
    foreach ($bundles as [$key, $ci, $name, $price, $stock, $desc, $items]) {
        $bid = insert('products', [
            'category_id' => $cats[$ci], 'name' => $name, 'slug' => slugify($name, 'products'), 'description' => $desc,
            'price' => $price, 'sale_price' => null, 'sale_ends' => null, 'stock' => $stock, 'is_bundle' => 1,
            'featured' => 0, 'active' => 1, 'created_at' => now(),
        ]);
        $img($bid, $key);
        foreach ($items as [$k, $q]) insert('bundle_items', ['bundle_id' => $bid, 'product_id' => $ids[$k], 'qty' => $q]);
    }

    $zones = [['صنعاء - داخل الأمانة', 1000], ['صنعاء - الأطراف', 1500], ['عدن', 3000], ['تعز', 3000], ['إب', 2500], ['الحديدة', 3000], ['ذمار', 2000], ['حضرموت - المكلا', 4000]];
    foreach ($zones as $i => [$z, $fee]) insert('zones', ['name' => $z, 'fee' => $fee, 'sort' => $i, 'active' => 1]);

    insert('coupons', ['code' => 'WELCOME10', 'type' => 'percent', 'value' => 10, 'min_total' => 10000, 'max_uses' => 100, 'used' => 0, 'expires' => null, 'active' => 1]);
    set_setting('promo_code', 'WELCOME10');
    set_setting('promo_title', 'خصم 10% على أول طلب');
    set_setting('promo_text', 'للطلبات من 10,000 ر.ي، استخدم الكود عند إتمام الطلب');
    $pdo->commit();
}
