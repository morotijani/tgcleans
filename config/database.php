<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

/**
 * Returns a singleton PDO connection and automatically bootstraps
 * the database, tables, and default seed data on first run.
 */
function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    try {
        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME);
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    } catch (PDOException $e) {
        // Error 1049: Unknown database -> create it automatically
        if ((int)($e->errorInfo[1] ?? 0) === 1049 || str_contains($e->getMessage(), 'Unknown database')) {
            $serverDsn = sprintf('mysql:host=%s;port=%s;charset=utf8mb4', DB_HOST, DB_PORT);
            $bootstrap = new PDO($serverDsn, DB_USER, DB_PASS, $options);
            $safeDb = preg_replace('/[^a-zA-Z0-9_]/', '', DB_NAME);
            $bootstrap->exec("CREATE DATABASE IF NOT EXISTS `{$safeDb}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            $bootstrap = null;

            $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME);
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } else {
            throw $e;
        }
    }

    ensure_schema($pdo);
    return $pdo;
}

/**
 * Ensures required tables exist and default settings/items are seeded once.
 */
function ensure_schema(PDO $pdo): void
{
    static $checked = false;
    if ($checked) {
        return;
    }

    $tableCheck = $pdo->query("SHOW TABLES LIKE 'orders'")->fetchColumn();
    if ($tableCheck === false) {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `settings` (
              `setting_key` VARCHAR(64) NOT NULL,
              `setting_value` TEXT NOT NULL,
              PRIMARY KEY (`setting_key`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `clothing_items` (
              `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
              `name` VARCHAR(100) NOT NULL,
              `category` VARCHAR(50) NOT NULL DEFAULT 'General',
              `unit_price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
              `is_active` TINYINT(1) NOT NULL DEFAULT 1,
              `sort_order` INT NOT NULL DEFAULT 0,
              `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
              `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`),
              UNIQUE KEY `uniq_clothing_name` (`name`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `customers` (
              `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
              `name` VARCHAR(120) NOT NULL,
              `phone` VARCHAR(30) NOT NULL,
              `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
              `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`),
              UNIQUE KEY `uniq_customer_phone` (`phone`),
              KEY `idx_customer_name` (`name`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `orders` (
              `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
              `invoice_number` VARCHAR(20) NOT NULL,
              `customer_id` INT UNSIGNED NULL,
              `customer_name` VARCHAR(120) NOT NULL,
              `customer_phone` VARCHAR(30) NOT NULL,
              `order_date` DATE NOT NULL,
              `subtotal` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
              `penalty_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
              `discount_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
              `total_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
              `amount_paid` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
              `payment_status` ENUM('unpaid','partial','paid') NOT NULL DEFAULT 'unpaid',
              `paid_at` DATETIME NULL,
              `laundry_status` ENUM('received','washing','ready','collected') NOT NULL DEFAULT 'received',
              `collected_at` DATETIME NULL,
              `notes` VARCHAR(255) NULL,
              `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
              `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`),
              UNIQUE KEY `uniq_invoice_number` (`invoice_number`),
              KEY `idx_order_date` (`order_date`),
              KEY `idx_laundry_status` (`laundry_status`),
              KEY `idx_payment_status` (`payment_status`),
              KEY `idx_customer_phone` (`customer_phone`),
              CONSTRAINT `fk_orders_customer`
                FOREIGN KEY (`customer_id`) REFERENCES `customers`(`id`)
                ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `order_items` (
              `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
              `order_id` INT UNSIGNED NOT NULL,
              `clothing_item_id` INT UNSIGNED NULL,
              `description` VARCHAR(120) NOT NULL,
              `quantity` INT UNSIGNED NOT NULL DEFAULT 1,
              `unit_price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
              `line_total` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
              PRIMARY KEY (`id`),
              KEY `idx_order_items_order` (`order_id`),
              CONSTRAINT `fk_order_items_order`
                FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`)
                ON DELETE CASCADE,
              CONSTRAINT `fk_order_items_clothing`
                FOREIGN KEY (`clothing_item_id`) REFERENCES `clothing_items`(`id`)
                ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $defaultSettings = [
            'shop_name' => DEFAULT_SHOP_NAME,
            'shop_location' => DEFAULT_SHOP_LOCATION,
            'shop_phone' => DEFAULT_SHOP_PHONE,
            'shop_whatsapp' => DEFAULT_SHOP_WHATSAPP,
            'shop_email' => DEFAULT_SHOP_EMAIL,
            'currency_symbol' => DEFAULT_CURRENCY_SYMBOL,
            'next_invoice_number' => '454',
            'lost_invoice_fine' => '2.00',
            'receipt_notes' => "Come with your invoice before coming for your laundry.\nLaundry left in our office for 2 to 3 weeks requires penalty.\nIf you leave your laundry with us for more than 2 to 3 months don't hold us responsible when some of the items are missing.\nIf you lost your invoice you will fine 2.00",
        ];

        $stmtSetting = $pdo->prepare('INSERT IGNORE INTO settings (setting_key, setting_value) VALUES (?, ?)');
        foreach ($defaultSettings as $k => $v) {
            $stmtSetting->execute([$k, $v]);
        }

        $defaultItems = [
            ['Round Neck Shirt', 'Tops', 2.00, 1],
            ['Polo / T-Shirt', 'Tops', 3.00, 2],
            ['Long Sleeve Shirt', 'Tops', 4.00, 3],
            ['Hoodie', 'Tops', 8.00, 4],
            ['Trousers', 'Bottoms', 5.00, 5],
            ['Jeans', 'Bottoms', 6.00, 6],
            ['Shorts', 'Bottoms', 3.00, 7],
            ['Dress / Gown', 'Formal', 10.00, 8],
            ['Suit (2-Piece)', 'Formal', 25.00, 9],
            ['Bedsheet', 'Bedding', 10.00, 10],
            ['Blanket', 'Bedding', 20.00, 11],
            ['Duvet', 'Bedding', 25.00, 12],
            ['Pillowcase', 'Bedding', 2.00, 13],
            ['Towel', 'Other', 5.00, 14],
            ['Curtain', 'Other', 15.00, 15],
        ];

        $stmtItem = $pdo->prepare(
            'INSERT IGNORE INTO clothing_items (name, category, unit_price, sort_order) VALUES (?, ?, ?, ?)'
        );
        foreach ($defaultItems as $item) {
            $stmtItem->execute($item);
        }
    }

    $checked = true;
}
