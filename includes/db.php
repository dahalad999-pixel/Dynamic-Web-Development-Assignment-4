<?php
require_once __DIR__ . '/config.php';

/** Returns one shared PDO connection and makes sure the tables exist. */
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $opts = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ];

    try {
        $pdo = new PDO('mysql:host=' . MYSQL_HOST . ';charset=utf8mb4', MYSQL_USER, MYSQL_PASS, $opts);
        $pdo->exec('CREATE DATABASE IF NOT EXISTS `' . MYSQL_NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        $pdo->exec('USE `' . MYSQL_NAME . '`');
    } catch (PDOException $ex) {
        http_response_code(500);
        exit('Database connection failed: ' . htmlspecialchars($ex->getMessage(), ENT_QUOTES, 'UTF-8'));
    }

    init_schema($pdo);
    return $pdo;
}

function init_schema(PDO $pdo): void
{
    $pk     = 'INT AUTO_INCREMENT PRIMARY KEY';
    $suffix = ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4';

    $pdo->exec("CREATE TABLE IF NOT EXISTS admins (
        id $pk,
        username VARCHAR(254) NOT NULL UNIQUE,
        email VARCHAR(254) NULL,
        full_name VARCHAR(100) NULL,
        phone VARCHAR(30) NULL,
        address VARCHAR(255) NULL,
        terms_accepted_at DATETIME NULL,
        status VARCHAR(10) NOT NULL DEFAULT 'active',
        password_hash VARCHAR(255) NOT NULL,
        UNIQUE KEY uq_admins_email (email)
    )$suffix");

    $pdo->exec("CREATE TABLE IF NOT EXISTS customers (
        id $pk,
        full_name VARCHAR(100) NOT NULL,
        phone VARCHAR(30) NOT NULL,
        email VARCHAR(254) NOT NULL,
        username VARCHAR(254) NULL,
        address VARCHAR(255) NOT NULL,
        password_hash VARCHAR(255) NOT NULL,
        terms_accepted_at DATETIME NOT NULL,
        created_at DATETIME NOT NULL,
        UNIQUE KEY uq_customers_email (email),
        UNIQUE KEY uq_customers_username (username)
    )$suffix");

    $pdo->exec("CREATE TABLE IF NOT EXISTS products (
        id $pk,
        seller_id INT NULL,
        name VARCHAR(150) NOT NULL,
        category VARCHAR(60) NOT NULL,
        description TEXT,
        price DECIMAL(10,2) NOT NULL,
        sale_price DECIMAL(10,2) NULL,
        stock INT NOT NULL DEFAULT 0,
        sizes VARCHAR(100) NOT NULL DEFAULT '',
        colors VARCHAR(200) NOT NULL DEFAULT '',
        image VARCHAR(255) NULL,
        featured TINYINT(1) NOT NULL DEFAULT 0,
        status VARCHAR(10) NOT NULL DEFAULT 'active',
        created_at DATETIME NOT NULL,
        updated_at DATETIME NOT NULL,
        KEY idx_products_seller_id (seller_id),
        CONSTRAINT fk_products_seller FOREIGN KEY (seller_id) REFERENCES admins(id) ON DELETE SET NULL
    )$suffix");

    if (!$pdo->query("SHOW COLUMNS FROM customers LIKE 'username'")->fetch()) {
        $pdo->exec('ALTER TABLE customers ADD username VARCHAR(254) NULL');
    }
    if (!$pdo->query("SHOW INDEX FROM customers WHERE Key_name = 'uq_customers_username'")->fetch()) {
        $pdo->exec('ALTER TABLE customers ADD UNIQUE KEY uq_customers_username (username)');
    }

    if (!$pdo->query("SHOW COLUMNS FROM products LIKE 'seller_id'")->fetch()) {
        $pdo->exec('ALTER TABLE products ADD seller_id INT NULL');
    }
    if (!$pdo->query("SHOW INDEX FROM products WHERE Key_name = 'idx_products_seller_id'")->fetch()) {
        $pdo->exec('ALTER TABLE products ADD KEY idx_products_seller_id (seller_id)');
    }
    $sellerConstraint = $pdo->prepare("SELECT COUNT(*) FROM information_schema.KEY_COLUMN_USAGE
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'products' AND CONSTRAINT_NAME = 'fk_products_seller'");
    $sellerConstraint->execute();
    if (!(int)$sellerConstraint->fetchColumn()) {
        $pdo->exec('ALTER TABLE products ADD CONSTRAINT fk_products_seller
            FOREIGN KEY (seller_id) REFERENCES admins(id) ON DELETE SET NULL');
    }

    $pdo->exec("CREATE TABLE IF NOT EXISTS orders (
        id $pk,
        buyer_id INT NULL,
        customer_name VARCHAR(100) NOT NULL,
        phone VARCHAR(30) NOT NULL,
        address VARCHAR(255) NOT NULL,
        total DECIMAL(10,2) NOT NULL,
        status VARCHAR(20) NOT NULL DEFAULT 'new',
        payment_method VARCHAR(30) NOT NULL DEFAULT 'cod',
        created_at DATETIME NOT NULL,
        KEY idx_orders_buyer_id (buyer_id),
        CONSTRAINT fk_orders_buyer FOREIGN KEY (buyer_id) REFERENCES customers(id) ON DELETE SET NULL
    )$suffix");

    if (!$pdo->query("SHOW COLUMNS FROM orders LIKE 'payment_method'")->fetch()) {
        $pdo->exec("ALTER TABLE orders ADD payment_method VARCHAR(30) NOT NULL DEFAULT 'cod'");
    }

    $pdo->exec("CREATE TABLE IF NOT EXISTS order_items (
        id $pk,
        order_id INT NOT NULL,
        product_id INT NULL,
        product_name VARCHAR(150) NOT NULL,
        size VARCHAR(20) NOT NULL DEFAULT '',
        color VARCHAR(40) NOT NULL DEFAULT '',
        qty INT NOT NULL,
        unit_price DECIMAL(10,2) NOT NULL,
        FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
        FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
    )$suffix");

    // First run only: create the seller account and a few sample products.
    if ((int)$pdo->query('SELECT COUNT(*) FROM admins')->fetchColumn() === 0) {
        $st = $pdo->prepare('INSERT INTO admins (username, password_hash) VALUES (?, ?)');
        $st->execute([DEFAULT_ADMIN_USER, password_hash(DEFAULT_ADMIN_PASS, PASSWORD_DEFAULT)]);
        seed_products($pdo);
    }
}

function seed_products(PDO $pdo): void
{
    $rows = [
        ['Linen Wrap Midi Dress', 'Dresses', 'A breathable wrap dress in washed linen with a tie waist and soft flutter sleeves. Falls just below the knee.', 3800, 3200, 14, 'S,M,L,XL', 'Sage,Ivory', 1, 'active'],
        ['Satin Slip Dress', 'Dresses', 'Bias-cut satin with adjustable straps and a gentle sheen. Dress it up with heels or down with a denim jacket.', 4600, null, 9, 'XS,S,M,L', 'Plum,Champagne', 1, 'active'],
        ['Chikankari Cotton Kurta', 'Kurtas', 'Hand-finished chikankari embroidery on soft cotton. Straight cut, side slits and three-quarter sleeves.', 2900, null, 22, 'S,M,L,XL', 'White,Powder Blue', 1, 'active'],
        ['Ribbed Knit Crop Top', 'Tops', 'Stretch rib knit with a square neck. Sits at the waist and pairs well with high-rise bottoms.', 1400, 1100, 3, 'XS,S,M', 'Black,Oat', 0, 'active'],
        ['Wide-Leg Pleated Trousers', 'Bottoms', 'High-waisted trousers with front pleats and a fluid drape. Side pockets and a hidden zip.', 3200, null, 11, 'S,M,L,XL', 'Charcoal,Sand', 0, 'active'],
        ['High-Rise Denim Skirt', 'Bottoms', 'Mid-weight denim midi skirt with a front slit and a button-through front.', 2600, null, 0, 'S,M,L', 'Indigo', 0, 'active'],
        ['Wool Blend Overcoat', 'Outerwear', 'Relaxed, longline coat in a warm wool blend. Notch lapels, two pockets and a full lining.', 9800, 8400, 5, 'S,M,L', 'Camel,Black', 1, 'active'],
        ['Printed Silk Scarf', 'Accessories', 'Lightweight silk-blend scarf with a hand-drawn floral print. Wear it at the neck, in the hair or on a bag.', 1200, null, 30, 'One Size', 'Lilac,Marigold', 0, 'active'],
        ['Festive Embroidered Kurti', 'Kurtas', 'Draft product: not visible on the store until you set the status to Active.', 3400, null, 6, 'S,M,L', 'Maroon', 0, 'draft'],
    ];
    $now = date('Y-m-d H:i:s');
    $sellerId = (int)$pdo->query('SELECT id FROM admins ORDER BY id LIMIT 1')->fetchColumn();
    $st  = $pdo->prepare('INSERT INTO products
        (seller_id, name, category, description, price, sale_price, stock, sizes, colors, featured, status, created_at, updated_at)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)');
    foreach ($rows as $r) {
        $st->execute([$sellerId, $r[0], $r[1], $r[2], $r[3], $r[4], $r[5], $r[6], $r[7], $r[8], $r[9], $now, $now]);
    }
}
