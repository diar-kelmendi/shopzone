<?php
require_once '../config/database.php';
require_once '../includes/auth_check.php';
require_post('../cart.php');

// Go back to where they came from, but only to a page of this site
$back = '../cart.php';
$from = parse_url($_SERVER['HTTP_REFERER'] ?? '');
if (!empty($from['host']) && !empty($from['path'])) {
    $host = $from['host'] . (isset($from['port']) ? ':' . $from['port'] : '');
    if (strcasecmp($host, $_SERVER['HTTP_HOST'] ?? '') === 0) {
        $back = '/' . ltrim($from['path'], '/\\') . (isset($from['query']) ? '?' . $from['query'] : '');
    }
}

$product_id = input_int($_POST, 'product_id');
$quantity = input_int($_POST, 'quantity');
$product = $product_id === null ? null : db_one('SELECT id, name, stock FROM products WHERE id = ?', [$product_id]);

if (!$product) {
    flash('danger', 'This product is not available.');
} elseif ($quantity === null || $quantity < 1) {
    flash('danger', 'The quantity must be at least 1.');
} elseif ($product['stock'] < 1) {
    flash('danger', $product['name'] . ' is out of stock.');
} else {
    $in_cart = $_SESSION['cart'][$product_id] ?? 0;
    if ($quantity > $product['stock'] - $in_cart) {
        $_SESSION['cart'][$product_id] = $product['stock'];
        flash('danger', 'Only ' . $product['stock'] . ' of ' . $product['name'] . ' available. Your cart now has ' . $product['stock'] . '.');
    } else {
        $_SESSION['cart'][$product_id] = $in_cart + $quantity;
        flash('success', $product['name'] . ' was added to your cart.');
    }
}
redirect($back);
