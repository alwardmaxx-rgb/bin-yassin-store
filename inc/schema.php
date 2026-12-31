<?php
/** إنشاء الجداول تلقائياً عند أول تشغيل (يعمل مع SQLite و MySQL) */
const SCHEMA_VERSION = '7';

function ensure_schema(): void
{
    try {
        if (val("SELECT v FROM settings WHERE k = 'schema_v'") === SCHEMA_VERSION) return;
    } catch (Throwable $e) { /* أول تشغيل */ }
    $pk  = is_mysql() ? 'INT AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
    $eng = is_mysql() ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci' : '';
    $str = 'VARCHAR(190)';

    $tables = [
        "settings (k VARCHAR(100) PRIMARY KEY, v TEXT)",
        "admins (id $pk, name $str NOT NULL, username $str NOT NULL UNIQUE, password_hash $str NOT NULL, created_at VARCHAR(19))",
        "categories (id $pk, name $str NOT NULL, slug $str NOT NULL UNIQUE, sort INT DEFAULT 0, active INT DEFAULT 1)",
        "products (id $pk, category_id INT NULL, name $str NOT NULL, slug $str NOT NULL UNIQUE, description TEXT,
            price INT NOT NULL DEFAULT 0, sale_price INT NULL, sale_ends VARCHAR(19) NULL, stock INT NOT NULL DEFAULT 0,
            is_bundle INT DEFAULT 0, featured INT DEFAULT 0, active INT DEFAULT 1, created_at VARCHAR(19))",
        "product_images (id $pk, product_id INT NOT NULL, path $str NOT NULL, sort INT DEFAULT 0)",
        "product_options (id $pk, product_id INT NOT NULL, name $str NOT NULL, sort INT DEFAULT 0)",
        "product_option_values (id $pk, option_id INT NOT NULL, value $str NOT NULL, price_diff INT DEFAULT 0, stock INT NULL, sort INT DEFAULT 0)",
        "bundle_items (id $pk, bundle_id INT NOT NULL, product_id INT NOT NULL, qty INT NOT NULL DEFAULT 1)",
        "zones (id $pk, name $str NOT NULL, fee INT NOT NULL DEFAULT 0, sort INT DEFAULT 0, active INT DEFAULT 1)",
        "customers (id $pk, name $str NOT NULL, phone VARCHAR(30) NOT NULL UNIQUE, password_hash $str NOT NULL,
            address TEXT, zone_id INT NULL, created_at VARCHAR(19))",
        "coupons (id $pk, code VARCHAR(50) NOT NULL UNIQUE, type VARCHAR(10) NOT NULL DEFAULT 'percent', value INT NOT NULL DEFAULT 0,
            min_total INT DEFAULT 0, max_uses INT NULL, used INT DEFAULT 0, expires VARCHAR(19) NULL, active INT DEFAULT 1)",
        "orders (id $pk, number VARCHAR(30) NOT NULL UNIQUE, customer_id INT NULL, name $str NOT NULL, phone VARCHAR(30) NOT NULL,
            zone_id INT NULL, zone_name $str, address TEXT, notes TEXT, payment VARCHAR(20) NOT NULL, payment_status VARCHAR(20) DEFAULT 'unpaid',
            receipt_path $str NULL, status VARCHAR(20) DEFAULT 'new', subtotal INT DEFAULT 0, discount INT DEFAULT 0, delivery_fee INT DEFAULT 0,
            total INT DEFAULT 0, coupon_code VARCHAR(50) NULL, currency VARCHAR(5) DEFAULT 'YER', rate DECIMAL(12,4) DEFAULT 1,
            created_at VARCHAR(19), updated_at VARCHAR(19))",
        "order_items (id $pk, order_id INT NOT NULL, product_id INT NULL, name $str NOT NULL, options TEXT, option_ids VARCHAR(190) NULL, price INT NOT NULL, qty INT NOT NULL, line_total INT NOT NULL)",
        "pages (id $pk, slug $str NOT NULL UNIQUE, title $str NOT NULL, body TEXT, sort INT DEFAULT 0, active INT DEFAULT 1, updated_at VARCHAR(19))",
        "order_log (id $pk, order_id INT NOT NULL, status VARCHAR(20), note TEXT, admin_id INT NULL, created_at VARCHAR(19))",
    ];
    $tables = array_merge($tables, [
        "messages (id $pk, phone VARCHAR(30), body TEXT, kind VARCHAR(20), status VARCHAR(20), response TEXT, created_at VARCHAR(19))",
        "points_log (id $pk, customer_id INT NOT NULL, order_id INT NULL, points INT NOT NULL, note $str, created_at VARCHAR(19))",
        "abandoned (id $pk, session_key VARCHAR(64) NOT NULL UNIQUE, customer_id INT NULL, name $str, phone VARCHAR(30), cart TEXT, total INT DEFAULT 0,
            created_at VARCHAR(19), updated_at VARCHAR(19), reminded_at VARCHAR(19) NULL, recovered_order_id INT NULL)",
        "stock_alerts (id $pk, product_id INT NOT NULL, phone VARCHAR(30) NOT NULL, created_at VARCHAR(19), notified_at VARCHAR(19) NULL)",
        "reviews (id $pk, product_id INT NOT NULL, order_id INT NULL, customer_id INT NULL, name $str, rating INT NOT NULL, body TEXT, photo $str NULL,
            approved INT DEFAULT 0, created_at VARCHAR(19))",
        "branches (id $pk, name $str NOT NULL, address TEXT, phone VARCHAR(30), pickup INT DEFAULT 1, active INT DEFAULT 1, sort INT DEFAULT 0)",
        "expenses (id $pk, title $str NOT NULL, amount INT NOT NULL, category VARCHAR(60), spent_on VARCHAR(10), note TEXT, admin_id INT NULL, created_at VARCHAR(19))",
        "delivery_apps (id $pk, name $str NOT NULL, phone VARCHAR(30) NULL, mode VARCHAR(10) NOT NULL DEFAULT 'page', auto_on VARCHAR(20) NOT NULL DEFAULT 'manual',
            access_key VARCHAR(64) NOT NULL UNIQUE, pickup_address TEXT, push_url TEXT, push_type VARCHAR(10) DEFAULT 'json', push_headers TEXT, push_body TEXT,
            cancel_url TEXT, status_map TEXT, active INT DEFAULT 1, created_at VARCHAR(19))",
        "deliveries (id $pk, order_id INT NOT NULL, app_id INT NOT NULL, state VARCHAR(20) NOT NULL, tries INT DEFAULT 0, next_try VARCHAR(19) NULL, last_error TEXT,
            ext_ref VARCHAR(100) NULL, tracking_url TEXT, driver_name VARCHAR(100) NULL, driver_phone VARCHAR(30) NULL, reason TEXT, created_at VARCHAR(19), updated_at VARCHAR(19))",
        "app_tokens (id $pk, customer_id INT NOT NULL, token_hash VARCHAR(64) NOT NULL UNIQUE, created_at VARCHAR(19))",
        "app_hits (id $pk, k VARCHAR(64) NOT NULL, t INT NOT NULL)",
        "app_otp (k VARCHAR(64) PRIMARY KEY, v TEXT, t INT NOT NULL)",
        "partners (id $pk, name $str NOT NULL, phone VARCHAR(30), key_hash VARCHAR(64) NOT NULL UNIQUE, key_hint VARCHAR(8), commission INT DEFAULT 0,
            can_order INT DEFAULT 1, active INT DEFAULT 1, webhook_url VARCHAR(500) DEFAULT '', webhook_secret VARCHAR(64), created_at VARCHAR(19), last_seen VARCHAR(19) NULL)",
        "partner_orders (id $pk, partner_id INT NOT NULL, order_id INT NULL UNIQUE, ref VARCHAR(64) NOT NULL, ref_hash VARCHAR(64) NOT NULL UNIQUE,
            commission INT DEFAULT 0, created_at VARCHAR(19))",
        "partner_hooks (id $pk, partner_id INT NOT NULL, order_id INT NOT NULL, status VARCHAR(20), tries INT DEFAULT 0, next_at INT NOT NULL,
            state VARCHAR(10) DEFAULT 'pending', response TEXT, created_at VARCHAR(19))",
    ]);
    foreach ($tables as $t) {
        db()->exec("CREATE TABLE IF NOT EXISTS $t$eng");
    }

    // ترقية تلقائية للنسخ المثبتة سابقاً
    $cols = [
        'products'    => ['sku' => 'VARCHAR(64) NULL', 'barcode' => 'VARCHAR(64) NULL', 'cost' => 'INT DEFAULT 0'],
        'admins'      => ['role' => "VARCHAR(20) DEFAULT 'admin'", 'phone' => 'VARCHAR(30) NULL', 'active' => 'INT DEFAULT 1'],
        'orders'      => ['courier_id' => 'INT NULL', 'collected' => 'INT NULL', 'collected_at' => 'VARCHAR(19) NULL', 'settled' => 'INT DEFAULT 0',
                          'settled_at' => 'VARCHAR(19) NULL', 'branch_id' => 'INT NULL', 'source' => "VARCHAR(10) DEFAULT 'web'",
                          'delivery_type' => "VARCHAR(10) DEFAULT 'delivery'", 'points_used' => 'INT DEFAULT 0', 'points_discount' => 'INT DEFAULT 0',
                          'points_earned' => 'INT DEFAULT 0', 'phone_verified' => 'INT DEFAULT 0', 'session_key' => 'VARCHAR(64) NULL', 'anonymize' => 'INT DEFAULT 0'],
        'order_items' => ['cost' => 'INT DEFAULT 0'],
        'coupons'     => ['influencer' => 'VARCHAR(120) NULL', 'commission' => 'INT DEFAULT 0'],
        'categories'  => ['description' => 'TEXT NULL'],
        'customers'   => ['points' => 'INT DEFAULT 0'],
    ];
    foreach ($cols as $t => $defs) {
        $have = table_columns($t);
        foreach ($defs as $c => $def) {
            if (!in_array($c, $have, true)) db()->exec("ALTER TABLE $t ADD COLUMN $c $def");
        }
    }
    if (!is_mysql()) {
        $idx = [
            'products(category_id)', 'product_images(product_id)', 'product_options(product_id)',
            'product_option_values(option_id)', 'orders(status)', 'orders(created_at)', 'order_items(order_id)', 'orders(customer_id)',
            'products(sku)', 'products(barcode)', 'orders(courier_id)', 'reviews(product_id)', 'stock_alerts(product_id)',
            'orders(session_key)', 'app_hits(k)', 'deliveries(order_id)', 'deliveries(app_id)', 'partner_orders(partner_id)', // الجديد في الآخر: الفهارس مسماة بترتيبها
        ];
        foreach ($idx as $i => $def) {
            db()->exec("CREATE INDEX IF NOT EXISTS ix_$i ON $def");
        }
    }
    q('DELETE FROM settings WHERE k = ?', ['schema_v']);
    q('INSERT INTO settings (k, v) VALUES (?, ?)', ['schema_v', SCHEMA_VERSION]);
}

function table_columns(string $t): array
{
    if (is_mysql()) return array_column(rows("SHOW COLUMNS FROM $t"), 'Field');
    return array_column(rows("PRAGMA table_info($t)"), 'name');
}
