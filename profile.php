<?php
require_once 'config/database.php';
require_once 'includes/auth_check.php';
requireLogin();

$user = current_user();
[$errors, $typed] = recall_form('profile');
[$delete_errors] = recall_form('delete_account');
$is_first_admin = (int)$user['id'] === first_admin_id();
$orders = db_all('SELECT id, total_price, status, created_at FROM orders WHERE user_id = ? ORDER BY created_at DESC, id DESC', [(int)$user['id']]);

$page_title = 'My Profile';
require_once 'includes/header.php';
?>

<section class="section">
    <div class="container">
        <h1 class="section-title">My Profile</h1>
        
        <div class="profile-layout">
            <!-- Account details and settings -->
            <div class="stack">
                <div class="card">
                    <div class="card-head">
                        <h2>Account Details</h2>
                        <?php echo role_badge($user['role']); ?>
                    </div>
                    <dl class="details-list">
                        <div><dt>Username</dt><dd><?php echo e($user['username']); ?></dd></div>
                        <div><dt>Email</dt><dd><?php echo e($user['email']); ?></dd></div>
                        <div><dt>Member since</dt><dd><?php echo date('M j, Y', strtotime($user['created_at'])); ?></dd></div>
                    </dl>
                </div>

                <div class="card">
                    <h2>Account Settings</h2>
                    <?php echo error_summary($errors); ?>
                    <form action="actions/update_profile.php" method="POST">
                        <?php echo csrf_field(); ?>
                        <div class="form-group">
                            <label for="username">Username</label>
                            <input type="text" id="username" name="username" class="form-control" maxlength="100" autocomplete="nickname" value="<?php echo e($typed['username'] ?? $user['username']); ?>" required<?php echo field_attributes($errors, 'username'); ?>>
                            <?php echo field_error($errors, 'username'); ?>
                        </div>
                        <div class="form-group">
                            <label for="email">Email</label>
                            <input type="email" id="email" name="email" class="form-control" maxlength="190" autocomplete="email" value="<?php echo e($typed['email'] ?? $user['email']); ?>" required<?php echo field_attributes($errors, 'email'); ?>>
                            <?php echo field_error($errors, 'email'); ?>
                        </div>
                        <div class="form-group">
                            <label for="password">New Password (optional)</label>
                            <input type="password" id="password" name="password" class="form-control" minlength="<?php echo MIN_PASSWORD_LENGTH; ?>" autocomplete="new-password"<?php echo field_attributes($errors, 'password', 'password-hint'); ?>>
                            <p class="field-hint" id="password-hint">Leave blank to keep your current password. At least <?php echo MIN_PASSWORD_LENGTH; ?> characters.</p>
                            <?php echo field_error($errors, 'password'); ?>
                        </div>
                        <button type="submit" class="btn btn-primary btn-block">Update Profile</button>
                    </form>
                </div>
            </div>

            <!-- Orders, data and account deletion -->
            <div class="stack">
                <div class="card">
                    <h2>Order History</h2>
                    <?php if ($orders): ?>
                        <div class="table-responsive" tabindex="0" role="region" aria-label="Order history">
                            <table>
                                <thead>
                                    <tr>
                                        <th scope="col">Order ID</th>
                                        <th scope="col">Date</th>
                                        <th scope="col">Total</th>
                                        <th scope="col">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($orders as $order): ?>
                                    <tr>
                                        <td>#<?php echo str_pad($order['id'], 5, '0', STR_PAD_LEFT); ?></td>
                                        <td class="nowrap"><?php echo date('M j, Y', strtotime($order['created_at'])); ?></td>
                                        <td><strong>$<?php echo number_format($order['total_price'], 2); ?></strong></td>
                                        <td><?php echo status_badge($order['status']); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <?php echo empty_state('fa-box-open', 'No orders yet', 'Your demo orders and their status will appear here.', 'shop.php', 'Start shopping'); ?>
                    <?php endif; ?>
                </div>

                <div class="card">
                    <h2>Download My Data</h2>
                    <p>Get a JSON file with your account details, orders, reviews, failed logins and the contact messages you sent while logged in. Your password is never included.</p>
                    <form action="actions/download_data.php" method="POST">
                        <?php echo csrf_field(); ?>
                        <button type="submit" class="btn btn-outline"><i aria-hidden="true" class="fas fa-download"></i> Download my data</button>
                    </form>
                </div>

                <div class="card danger-zone" id="delete-account">
                    <h2><i aria-hidden="true" class="fas fa-exclamation-triangle"></i> Danger Zone: Delete My Account</h2>
                    <?php if ($is_first_admin): ?>
                        <p>This is the first admin account. It cannot be deleted, so the shop always has an admin.</p>
                    <?php else: ?>
                        <p>This deletes your account, your reviews, your login attempts and the contact messages you sent while logged in. Your orders stay for the shop's stock history and totals, but without any link to you. This cannot be undone.</p>
                        <?php echo error_summary($delete_errors); ?>
                        <form action="actions/delete_account.php" method="POST" onsubmit="return confirm('Delete your account for good?');">
                            <?php echo csrf_field(); ?>
                            <div class="form-group">
                                <label for="delete_password">Your current password</label>
                                <input type="password" id="delete_password" name="delete_password" class="form-control" autocomplete="current-password" required<?php echo field_attributes($delete_errors, 'delete_password'); ?>>
                                <?php echo field_error($delete_errors, 'delete_password'); ?>
                            </div>
                            <button type="submit" class="btn btn-danger"><i aria-hidden="true" class="fas fa-trash"></i> Delete my account</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
