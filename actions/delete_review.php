<?php
// Customers delete their own review here. Admins use admin/reviews.php.
require_once '../config/database.php';
require_once '../includes/auth_check.php';
requireLogin();
require_post('../shop.php');

$product_id = input_int($_POST, 'product_id');
if ($product_id === null) {
    redirect('../shop.php');
}
db_run('DELETE FROM reviews WHERE product_id = ? AND user_id = ?', [$product_id, (int)current_user()['id']]);
flash('success', 'Your review was deleted.');
redirect('../product.php?id=' . $product_id);
