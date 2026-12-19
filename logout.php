<?php
require_once __DIR__ . '/includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    unset($_SESSION['customer_id'], $_SESSION['customer_name'], $_SESSION['last_order']);
    flash('success', 'You have signed out.');
}

redirect('login.php');
