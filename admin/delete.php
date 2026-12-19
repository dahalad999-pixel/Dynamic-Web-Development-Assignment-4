<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin/index.php');
}
csrf_verify();

$id  = (int)($_POST['id'] ?? 0);
$pdo = db();
$st  = $pdo->prepare('SELECT * FROM products WHERE id = ?');
$st->execute([$id]);
$p = $st->fetch();

if (!$p) {
    flash('error', 'That product no longer exists.');
} else {
    $pdo->prepare('DELETE FROM products WHERE id = ?')->execute([$id]);
    delete_upload($p['image']);
    // Open shopping bags drop this item automatically on the next page load (see cart.php)
    flash('success', '“' . $p['name'] . '” was deleted and is no longer on the store.');
}
redirect('admin/index.php');
