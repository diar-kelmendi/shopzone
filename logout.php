<?php
require_once 'config/database.php';
require_once 'includes/auth_check.php';
require_post('index.php');

$_SESSION = [];
session_regenerate_id(true);
$cookie = session_get_cookie_params();
setcookie(session_name(), '', [
    'expires' => time() - 3600,
    'path' => $cookie['path'],
    'domain' => $cookie['domain'],
    'secure' => $cookie['secure'],
    'httponly' => $cookie['httponly'],
    'samesite' => $cookie['samesite'],
]);
session_destroy();
redirect('index.php');
