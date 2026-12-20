<?php
require_once 'config/database.php';
require_once 'includes/auth_check.php';

if (isLoggedIn()) {
    redirect('index.php');
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = trim(input($_POST, 'email'));

    if (!login_allowed($email)) {
        $error = 'Too many failed logins. Please wait ' . LOGIN_WAIT_MINUTES . ' minutes and try again.';
    } else {
        $account = db_one('SELECT id, password FROM users WHERE email = ?', [$email]);
        // Unknown emails are checked against a dummy hash so both cases take equally long
        $hash = $account['password'] ?? '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhWy';
        if (password_verify(input($_POST, 'password'), $hash) && $account) {
            clear_login_failures($email);
            log_in_user($account['id']);
            redirect('index.php');
        }
        $error = 'Wrong email or password.';
    }
}
// One message for both fields, so it doesn't reveal which emails have an account
$field_state = $error !== '' ? ' aria-invalid="true" aria-describedby="login-error"' : '';

$page_title = 'Login';
require_once 'includes/header.php';
?>

<section class="section">
    <div class="container">
        <div class="card card-narrow">
            <div class="form-intro">
                <h1>Login</h1>
                <p>Log in to your account to continue</p>
            </div>

            <form action="login.php" method="POST">
                <?php
                echo csrf_field();
                if ($error !== '') {
                    echo message_box('danger', e($error), 'id="login-error" role="alert" aria-live="assertive" tabindex="-1"', 'error-summary');
                }
                ?>
                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" class="form-control" autocomplete="username" value="<?php echo e($email); ?>" required<?php echo $field_state; ?>>
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" class="form-control" autocomplete="current-password" required<?php echo $field_state; ?>>
                </div>
                <button type="submit" class="btn btn-primary btn-block">Login</button>
            </form>

            <p class="form-footer">Don't have an account? <a href="register.php">Register here</a></p>
        </div>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
