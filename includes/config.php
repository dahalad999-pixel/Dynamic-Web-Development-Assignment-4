<?php
/**
 * Lume - Women's Clothing
 * Central settings. Edit this file to change the database or store details.
 */

define('SITE_NAME', 'Lume');
define('SITE_TAGLINE', "Women's Clothing");
define('CURRENCY', 'Rs.');
define('LOW_STOCK_LIMIT', 5);

/* ---------- XAMPP MySQL/MariaDB ----------
 * The database and tables are created automatically.
 */
define('MYSQL_HOST', 'localhost');
define('MYSQL_NAME', 'lume_db');
define('MYSQL_USER', 'root');
define('MYSQL_PASS', '');

/* ---------- Email notifications (Resend) ----------
 * Set RESEND_API_KEY and MAIL_FROM in the PHP process environment.
 * MAIL_FROM must be a sender address verified with Resend.
 */

/* ---------- First-run seller login (change it after signing in) ---------- */
define('DEFAULT_ADMIN_USER', 'admin');
define('DEFAULT_ADMIN_PASS', 'Lume@12345');

/* ---------- Uploads ---------- */
define('UPLOAD_DIR', realpath(__DIR__ . '/..') . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR);
define('MAX_UPLOAD_BYTES', 2 * 1024 * 1024); // 2 MB

/* ---------- Catalogue options ---------- */
const CATEGORIES = ['Dresses', 'Tops', 'Kurtas', 'Bottoms', 'Outerwear', 'Accessories'];
const ALL_SIZES  = ['XS', 'S', 'M', 'L', 'XL', 'XXL', 'One Size'];
const PAYMENT_METHODS = [
    'cod' => 'Cash on Delivery',
    'connect_ips' => 'Connect IPS',
    'mobile_banking' => 'Mobile Banking',
    'fonepay' => 'FonePay',
];

/* ---------- Base URL: works from /, /lume or any sub-folder ---------- */
$__doc  = isset($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
$__root = realpath(__DIR__ . '/..');
$__base = '';
if ($__doc && $__root && strpos($__root, $__doc) === 0) {
    $__base = str_replace('\\', '/', substr($__root, strlen($__doc)));
}
define('BASE_URL', rtrim($__base, '/'));
unset($__doc, $__root, $__base);

date_default_timezone_set('Asia/Kathmandu');
