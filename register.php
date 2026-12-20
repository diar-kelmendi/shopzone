<?php
require_once 'config/database.php';
require_once 'includes/auth_check.php';

if (isLoggedIn()) {
    redirect('index.php');
}

$errors = [];
$new_username = '';
$new_email = '';
$accepted = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $new_username = trim(input($_POST, 'username'));
    $new_email = trim(input($_POST, 'email'));
    $new_password = input($_POST, 'password_1');
    $accepted = input($_POST, 'accept_terms') === '1';

    if ($new_username === '' || mb_strlen($new_username) > 100) {
        $errors['username'] = 'Please enter a username (up to 100 characters).';
    }
    if (!is_valid_email($new_email)) {
        $errors['email'] = 'Please enter a valid email address, for example name@example.com.';
    }
    if (strlen($new_password) < MIN_PASSWORD_LENGTH) {
        $errors['password_1'] = 'The password must have at least ' . MIN_PASSWORD_LENGTH . ' characters.';
    }
    if ($new_password !== input($_POST, 'password_2')) {
        $errors['password_2'] = 'The two passwords do not match.';
    }
    if (!$accepted) {
        $errors['accept_terms'] = 'Please confirm that you are 16 or older and accept the Terms and the Privacy Policy.';
    }

    if (!$errors) {
        try {
            db_run(
                "INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, 'user')",
                [$new_username, $new_email, password_hash($new_password, PASSWORD_DEFAULT)]
            );
            log_in_user(mysqli_insert_id($connect));
            redirect('index.php');
        } catch (mysqli_sql_exception $e) {
            if ($e->getCode() !== 1062) { // 1062 = already in use
                throw $e;
            }
            $errors['username'] = 'That email or username is already taken.';
        }
    }
}

$page_title = 'Register';
require_once 'includes/header.php';
?>

<section class="section">
    <div class="container">
        <div class="card card-narrow">
            <div class="form-intro">
                <h1>Create an Account</h1>
                <p>All fields are required.</p>
            </div>

            <?php echo error_summary($errors); ?>

            <form action="register.php" method="POST">
                <?php echo csrf_field(); ?>
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" class="form-control" maxlength="100" autocomplete="nickname" value="<?php echo e($new_username); ?>" required<?php echo field_attributes($errors, 'username', 'username-hint'); ?>>
                    <p class="field-hint" id="username-hint">Shown next to reviews you write, so you don't need to use your real name.</p>
                    <?php echo field_error($errors, 'username'); ?>
                </div>
                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" class="form-control" maxlength="190" autocomplete="email" value="<?php echo e($new_email); ?>" required<?php echo field_attributes($errors, 'email'); ?>>
                    <?php echo field_error($errors, 'email'); ?>
                </div>
                <div class="form-group">
                    <label for="password_1">Password</label>
                    <input type="password" id="password_1" name="password_1" class="form-control" minlength="<?php echo MIN_PASSWORD_LENGTH; ?>" autocomplete="new-password" required<?php echo field_attributes($errors, 'password_1', 'password-hint'); ?>>
                    <p class="field-hint" id="password-hint">At least <?php echo MIN_PASSWORD_LENGTH; ?> characters.</p>
                    <?php echo field_error($errors, 'password_1'); ?>
                </div>
                <div class="form-group">
                    <label for="password_2">Confirm Password</label>
                    <input type="password" id="password_2" name="password_2" class="form-control" minlength="<?php echo MIN_PASSWORD_LENGTH; ?>" autocomplete="new-password" required<?php echo field_attributes($errors, 'password_2'); ?>>
                    <?php echo field_error($errors, 'password_2'); ?>
                </div>
                <div class="form-group">
                    <div class="checkbox-row">
                        <input type="checkbox" id="accept_terms" name="accept_terms" value="1"<?php if ($accepted) echo ' checked'; ?> required<?php echo field_attributes($errors, 'accept_terms'); ?>>
                        <label for="accept_terms">I am 16 or older and accept the <a href="terms.php">Terms</a> and the <a href="privacy.php">Privacy Policy</a></label>
                    </div>
                    <?php echo field_error($errors, 'accept_terms'); ?>
                </div>
                <button type="submit" class="btn btn-primary btn-block">Create Account</button>
            </form>

            <p class="form-footer">Already have an account? <a href="login.php">Login here</a></p>
        </div>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
