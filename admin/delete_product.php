<?php
require_once '../config/database.php';
require_once '../includes/auth_check.php';
requireAdmin();

$id = $_SERVER['REQUEST_METHOD'] === 'POST' ? input_int($_POST, 'id') : null;
$product = $id === null ? null : db_one('SELECT image FROM products WHERE id = ?', [$id]);

if ($product) {
    db_run('DELETE FROM products WHERE id = ?', [$id]);
    delete_upload($product['image']); // only removes image files inside uploads/
    flash('success', 'Product deleted.');
}
redirect('products.php');
