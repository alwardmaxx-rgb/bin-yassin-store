<?php
/** إنشاء الجداول تلقائياً عند أول تشغيل (يعمل مع SQLite و MySQL) */
function ensure_schema(): void
{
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
    foreach ($tables as $t) {
        db()->exec("CREATE TABLE IF NOT EXISTS $t$eng");
    }
    if (!is_mysql()) {
        $idx = [
            'products(category_id)', 'product_images(product_id)', 'product_options(product_id)',
            'product_option_values(option_id)', 'orders(status)', 'orders(created_at)', 'order_items(order_id)', 'orders(customer_id)',
        ];
        foreach ($idx as $i => $def) {
            db()->exec("CREATE INDEX IF NOT EXISTS ix_$i ON $def");
        }
    }
}
