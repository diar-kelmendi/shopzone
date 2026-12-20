<?php
// Sends the customer a JSON file with everything stored about their account
require_once '../config/database.php';
require_once '../includes/auth_check.php';
requireLogin();
require_post('../profile.php');

$user = current_user(); // does not contain the password hash
$user_id = (int)$user['id'];

$orders = db_all('SELECT id, total_price, status, created_at FROM orders WHERE user_id = ? ORDER BY id', [$user_id]);
foreach ($orders as &$order) {
    $order['items'] = db_all(
        'SELECT p.name AS product, i.quantity, i.price
         FROM order_items i LEFT JOIN products p ON p.id = i.product_id
         WHERE i.order_id = ? ORDER BY i.id',
        [(int)$order['id']]
    );
}
unset($order);

$data = [
    'shop' => SHOP_NAME,
    'created' => date('c'),
    'account' => [
        'username' => $user['username'],
        'email' => $user['email'],
        'role' => $user['role'],
        'member_since' => $user['created_at'],
    ],
    'orders' => $orders,
    'reviews' => db_all(
        'SELECT p.name AS product, r.rating, r.comment, r.created_at, r.updated_at
         FROM reviews r JOIN products p ON p.id = r.product_id WHERE r.user_id = ? ORDER BY r.id',
        [$user_id]
    ),
    'contact_messages' => db_all(
        'SELECT name, email, subject, message, created_at FROM contact_messages WHERE user_id = ? ORDER BY id',
        [$user_id]
    ),
    'failed_logins' => db_all(
        'SELECT failures, last_attempt, locked_until FROM login_attempts WHERE scope = ? AND value = ?',
        login_keys($user['email'])[0]
    ),
];

header('Content-Type: application/json; charset=UTF-8');
header('Content-Disposition: attachment; filename="my-data.json"');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
