<?php
require_once '../config/database.php';
require_once '../includes/auth_check.php';
require_post('../cart.php');

$product_id = input_int($_POST, 'product_id');
if ($product_id !== null) {
    unset($_SESSION['cart'][$product_id]);
}
redirect('../cart.php');
