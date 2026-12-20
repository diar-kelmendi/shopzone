<?php
// Customers delete their own account here. Their orders stay, without any link to a person.
require_once '../config/database.php';
require_once '../includes/auth_check.php';
requireLogin();
require_post('../profile.php');

$user_id = (int)current_user()['id'];
$email = current_user()['email'];

if ($user_id === first_admin_id()) {
    flash('danger', 'The first admin account cannot be deleted.');
    redirect('../profile.php');
}

// Wrong passwords count towards the login limit, so this form can't be used for guessing
$error = null;
if (!login_allowed($email)) {
    $error = 'Too many wrong passwords. Please wait ' . LOGIN_WAIT_MINUTES . ' minutes and try again.';
} elseif (!password_verify(input($_POST, 'delete_password'), db_one('SELECT password FROM users WHERE id = ?', [$user_id])['password'])) {
    $error = 'That password is not correct. Your account was not deleted.';
}
if ($error) {
    remember_form('delete_account', ['delete_password' => $error]);
    redirect('../profile.php#delete-account');
}
clear_login_failures($email); // also removes the stored login attempts for this email

// Everything is deleted together or not at all
mysqli_begin_transaction($connect);
try {
    db_run('UPDATE orders SET user_id = NULL WHERE user_id = ?', [$user_id]);
    db_run('DELETE FROM reviews WHERE user_id = ?', [$user_id]);
    db_run('DELETE FROM contact_messages WHERE user_id = ?', [$user_id]);
    db_run("DELETE FROM assistant_usage WHERE scope = 'user' AND value = ?", [(string)$user_id]);
    db_run('DELETE FROM users WHERE id = ?', [$user_id]);
    mysqli_commit($connect);
} catch (Throwable $e) {
    mysqli_rollback($connect);
    log_exception($e);
    flash('danger', 'Sorry, your account could not be deleted. Nothing was changed. Please try again.');
    redirect('../profile.php');
}

// Log out, but keep an empty session for the confirmation
$_SESSION = [];
session_regenerate_id(true);
flash('success', 'Your account was deleted and you are logged out.');
redirect('../index.php');
