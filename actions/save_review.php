<?php
require_once '../config/database.php';
require_once '../includes/auth_check.php';
requireLogin();
require_post('../shop.php');

$product_id = input_int($_POST, 'product_id');
if ($product_id === null || !db_one('SELECT id FROM products WHERE id = ?', [$product_id])) {
    redirect('../shop.php');
}

$rating = input_int($_POST, 'rating');
$comment = trim(str_replace("\r\n", "\n", input($_POST, 'comment')));

if (!can_review($product_id)) {
    flash('danger', 'Only customers who received this product can review it.');
} elseif ($rating === null || $rating < 1 || $rating > 5) {
    remember_form('review', ['rating' => 'Please choose a rating from 1 to 5 stars.'], ['rating' => 0, 'comment' => mb_substr($comment, 0, MAX_REVIEW_LENGTH)]);
} elseif (mb_strlen($comment) > MAX_REVIEW_LENGTH) {
    remember_form('review', ['comment' => 'Your review can have up to ' . MAX_REVIEW_LENGTH . ' characters.'], ['rating' => $rating, 'comment' => $comment]);
} else {
    // One review per customer and product: sending again changes the old one
    db_run(
        'INSERT INTO reviews (product_id, user_id, rating, comment) VALUES (?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE rating = ?, comment = ?',
        [$product_id, (int)current_user()['id'], $rating, $comment, $rating, $comment]
    );
    flash('success', 'Thank you! Your review was saved.');
}
redirect('../product.php?id=' . $product_id);
