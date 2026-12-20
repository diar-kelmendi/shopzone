<?php
require_once '../config/database.php';
require_once '../includes/auth_check.php';
require_post('../cart.php');

$product_id = input_int($_POST, 'product_id');
$quantity = input_int($_POST, 'quantity');

if ($product_id !== null && isset($_SESSION['cart'][$product_id])) {
    if ($quantity === null || $quantity < 1) {
        flash('danger', 'The quantity must be at least 1. Use the bin button to remove a product.');
    } else {
        // cart.php lowers this to the available stock and says so
        $_SESSION['cart'][$product_id] = $quantity;
    }
}
redirect('../cart.php');
