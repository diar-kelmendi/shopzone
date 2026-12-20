<?php
// Session, login state and CSRF protection. Needs config/database.php first.
require_once __DIR__ . '/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// The cart is a list of product id => quantity. Prices always come from the database.
if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}
foreach ($_SESSION['cart'] as $id => $item) {
    if (is_array($item)) { // carts saved by the older version
        $_SESSION['cart'][$id] = (int)($item['quantity'] ?? 1);
    }
}

// The logged-in user, read from the database so role changes apply at once
function current_user() {
    static $user = false;
    if ($user === false) {
        $user = isset($_SESSION['user_id'])
            ? db_one('SELECT id, username, email, role, created_at FROM users WHERE id = ?', [(int)$_SESSION['user_id']])
            : null;
    }
    return $user;
}

function isLoggedIn() {
    return current_user() !== null;
}

function isAdmin() {
    return isLoggedIn() && current_user()['role'] === 'admin';
}

function requireLogin() {
    if (!isLoggedIn()) {
        redirect(app_prefix() . 'login.php');
    }
}

// Every admin page calls this first, so every admin POST is checked for role and token
function requireAdmin() {
    if (!isLoggedIn()) {
        redirect(app_prefix() . 'login.php');
    }
    if (!isAdmin()) {
        redirect(app_prefix() . 'index.php');
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
    }
}

function log_in_user($id) {
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$id;
    unset($_SESSION['csrf_token']);
}

function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field() {
    return '<input type="hidden" name="csrf_token" value="' . csrf_token() . '">';
}

function csrf_check() {
    if (!hash_equals(csrf_token(), input($_POST, 'csrf_token'))) {
        show_error_page(403, 'This form has expired', 'Please go back, reload the page and try again.');
    }
}

// For pages that only accept a submitted form
function require_post($fallback) {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        redirect($fallback);
    }
    csrf_check();
}
