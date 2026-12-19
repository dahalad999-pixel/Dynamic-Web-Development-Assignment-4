<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

/* Fallbacks so the site also runs on servers without the mbstring extension */
if (!function_exists('mb_strlen')) {
    function mb_strlen($s) { return strlen((string)$s); }
}
if (!function_exists('mb_substr')) {
    function mb_substr($s, $start, $len = null) { return $len === null ? substr((string)$s, $start) : substr((string)$s, $start, $len); }
}

/* ---------- Basics ---------- */
function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function url(string $path = ''): string { return BASE_URL . '/' . ltrim($path, '/'); }
function redirect(string $path)
{
    header('Location: ' . url($path));
    exit;
}
function money($n): string
{
    $n = (float)$n;
    return CURRENCY . ' ' . number_format($n, floor($n) == $n ? 0 : 2);
}

/* ---------- CSRF ---------- */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'; }
function csrf_verify(): void
{
    $t = $_POST['csrf'] ?? '';
    if (!is_string($t) || !hash_equals($_SESSION['csrf'] ?? '', $t)) {
        http_response_code(419);
        exit('Your session expired. Go back, refresh the page and try again.');
    }
}

/* ---------- Flash messages ---------- */
function flash(string $type, string $msg): void { $_SESSION['flash'][] = ['t' => $type, 'm' => $msg]; }
function flash_render(): string
{
    if (empty($_SESSION['flash'])) {
        return '';
    }
    $out = '';
    foreach ($_SESSION['flash'] as $f) {
        $out .= '<div class="flash flash-' . e($f['t']) . '" role="status">' . e($f['m']) . '</div>';
    }
    unset($_SESSION['flash']);
    return $out;
}

/* ---------- Auth ---------- */
function is_admin(): bool { return !empty($_SESSION['admin_id']); }
function is_customer(): bool { return !empty($_SESSION['customer_id']); }

function require_admin(): void
{
    if (!is_admin()) {
        redirect('admin/login.php');
    }
}

function require_customer(): void
{
    if (!is_customer()) {
        redirect('login.php');
    }
}

function require_store_login(): void
{
    if (!is_customer() && !is_admin()) {
        redirect('login.php');
    }
}

/* ---------- Product helpers ---------- */
function split_list(?string $csv): array
{
    $parts = array_map('trim', explode(',', (string)$csv));
    return array_values(array_filter($parts, fn($x) => $x !== ''));
}

function on_sale(array $p): bool
{
    return $p['sale_price'] !== null && (float)$p['sale_price'] > 0 && (float)$p['sale_price'] < (float)$p['price'];
}
function effective_price(array $p): float { return on_sale($p) ? (float)$p['sale_price'] : (float)$p['price']; }

function price_html(array $p): string
{
    if (on_sale($p)) {
        return '<span class="price"><span class="now">' . e(money($p['sale_price'])) . '</span> <s class="was">' . e(money($p['price'])) . '</s></span>';
    }
    return '<span class="price"><span class="now">' . e(money($p['price'])) . '</span></span>';
}

/** Returns [label, css-class] describing stock. */
function stock_status(array $p): array
{
    $s = (int)$p['stock'];
    if ($s <= 0) return ['Sold out', 'out'];
    if ($s <= LOW_STOCK_LIMIT) return ['Only ' . $s . ' left', 'low'];
    return ['In stock', 'in'];
}

function product_image(array $p, string $class = ''): string
{
    $alt = e($p['name']);
    if (!empty($p['image']) && is_file(UPLOAD_DIR . basename($p['image']))) {
        $v = strtotime($p['updated_at']) ?: 1;
        return '<img class="' . e($class) . '" src="' . e(url('uploads/' . rawurlencode(basename($p['image'])))) . '?v=' . $v . '" alt="' . $alt . '" loading="lazy">';
    }
    $n = ((int)($p['id'] ?? 0)) % 6;
    return '<div class="ph ph-' . $n . ' ' . e($class) . '" role="img" aria-label="' . $alt . ' (photo not added yet)">'
        . '<svg viewBox="0 0 64 64" width="52" height="52" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
        . '<path d="M32 22a5 5 0 1 0-5-5"/><path d="M32 22v4L6 44a3 3 0 0 0 2 5h48a3 3 0 0 0 2-5L32 26"/></svg></div>';
}

function product_card(array $p): string
{
    $badges = '';
    if ((int)$p['stock'] <= 0) {
        $badges = '<span class="badge badge-out">Sold out</span>';
    } elseif (on_sale($p)) {
        $badges = '<span class="badge badge-sale">Sale</span>';
    }
    return '<a class="card" href="' . e(url('product.php?id=' . (int)$p['id'])) . '">'
        . '<div class="card-media">' . product_image($p) . $badges . '</div>'
        . '<h3>' . e($p['name']) . '</h3>'
        . '<p class="card-meta">' . e($p['category']) . '</p>'
        . price_html($p)
        . '</a>';
}

/* ---------- Uploads ---------- */
/**
 * Saves an uploaded image. Returns the stored file name, or null when nothing
 * was uploaded or validation failed (then $error is set).
 */
function save_upload(array $file, ?string &$error): ?string
{
    $error = null;
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $error = 'The image could not be uploaded. Try a smaller file.';
        return null;
    }
    if ($file['size'] > MAX_UPLOAD_BYTES) {
        $error = 'Image is too large. Maximum size is 2 MB.';
        return null;
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($file['tmp_name']);
    $map   = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($map[$mime]) || @getimagesize($file['tmp_name']) === false) {
        $error = 'Use a JPG, PNG or WEBP image.';
        return null;
    }
    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0775, true);
    }
    $name = bin2hex(random_bytes(10)) . '.' . $map[$mime];
    if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . $name)) {
        $error = 'The image could not be saved. Check that the uploads folder is writable.';
        return null;
    }
    return $name;
}
function delete_upload(?string $name): void
{
    if ($name) {
        $path = UPLOAD_DIR . basename($name);
        if (is_file($path)) {
            @unlink($path);
        }
    }
}

/* ---------- Cart (stored in the session) ---------- */
function cart_get(): array { return $_SESSION['cart'] ?? []; }
function cart_count(): int
{
    $n = 0;
    foreach (cart_get() as $line) {
        $n += (int)$line['qty'];
    }
    return $n;
}
