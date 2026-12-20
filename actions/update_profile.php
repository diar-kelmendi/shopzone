<?php
require_once '../config/database.php';
require_once '../includes/auth_check.php';
requireLogin();
require_post('../profile.php');

$user_id = (int)current_user()['id'];
$new_username = trim(input($_POST, 'username'));
$new_email = trim(input($_POST, 'email'));
$new_password = input($_POST, 'password');

$errors = [];
if ($new_username === '' || mb_strlen($new_username) > 100) {
    $errors['username'] = 'Please enter a username (up to 100 characters).';
} elseif (db_one('SELECT id FROM users WHERE username = ? AND id <> ?', [$new_username, $user_id])) {
    $errors['username'] = 'That username is already taken.';
}
if (!is_valid_email($new_email)) {
    $errors['email'] = 'Please enter a valid email address, for example name@example.com.';
} elseif (db_one('SELECT id FROM users WHERE email = ? AND id <> ?', [$new_email, $user_id])) {
    $errors['email'] = 'That email address is already in use.';
}
if ($new_password !== '' && strlen($new_password) < MIN_PASSWORD_LENGTH) {
    $errors['password'] = 'The password must have at least ' . MIN_PASSWORD_LENGTH . ' characters.';
}

if ($errors) {
    remember_form('profile', $errors, ['username' => $new_username, 'email' => $new_email]);
    redirect('../profile.php');
}

db_run('UPDATE users SET username = ?, email = ? WHERE id = ?', [$new_username, $new_email, $user_id]);
if ($new_password !== '') {
    db_run('UPDATE users SET password = ? WHERE id = ?', [password_hash($new_password, PASSWORD_DEFAULT), $user_id]);
    session_regenerate_id(true);
}
flash('success', 'Profile updated successfully!');
redirect('../profile.php');
