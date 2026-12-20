<?php
require_once '../config/database.php';
require_once '../includes/auth_check.php';
require_once '../includes/mailer.php';
requireAdmin();

$statuses = ['pending', 'processing', 'shipped', 'delivered'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $order_id = input_int($_POST, 'order_id');
    $new_status = input($_POST, 'status');
    if ($order_id !== null && in_array($new_status, $statuses, true)) {
        // Only a real change sends an email to the customer
        $update = db_run('UPDATE orders SET status = ? WHERE id = ? AND status <> ?', [$new_status, $order_id, $new_status]);
        if (mysqli_stmt_affected_rows($update) !== 1) {
            flash('info', 'Nothing changed: the order already has that status.');
        } else {
            $email = send_order_email($order_id, false);
            if ($email === 'sent') {
                flash('success', 'Order status updated. The customer was emailed.');
            } elseif ($email === 'no account') {
                flash('success', 'Order status updated. No email was sent, because the account was deleted.');
            } else {
                flash('danger', 'Order status updated, but the email to the customer was not sent. The error is in logs/error.log.');
            }
        }
    } else {
        flash('danger', 'That order status is not valid.');
    }
    redirect('orders.php');
}

$orders = db_all('SELECT o.*, u.username, u.email FROM orders o LEFT JOIN users u ON o.user_id = u.id ORDER BY o.created_at DESC, o.id DESC');

$page_title = 'Manage Orders';
$active = 'orders';
require '../includes/admin_header.php';
?>
            <h1>Manage Orders</h1>

            <?php if (!$orders): ?>
                <?php echo empty_state('fa-shopping-cart', 'No orders yet', 'New demo orders appear here, and you can change their status.', '../shop.php', 'Open the shop'); ?>
            <?php else: ?>
            <div class="table-responsive" tabindex="0" role="region" aria-label="Orders">
                <table>
                    <thead>
                        <tr>
                            <th scope="col">ID</th>
                            <th scope="col">Customer</th>
                            <th scope="col">Date</th>
                            <th scope="col">Total Price</th>
                            <th scope="col">Status</th>
                            <th scope="col">Update Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $order): ?>
                        <tr>
                            <td>#<?php echo str_pad($order['id'], 5, '0', STR_PAD_LEFT); ?></td>
                            <td>
                                <?php if ($order['user_id'] === null): ?>
                                    <span class="text-muted">Deleted account</span>
                                <?php else: ?>
                                    <strong><?php echo e($order['username']); ?></strong><br>
                                    <span class="text-muted"><?php echo e($order['email']); ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="nowrap"><?php echo date('M j, Y H:i', strtotime($order['created_at'])); ?></td>
                            <td>$<?php echo number_format($order['total_price'], 2); ?></td>
                            <td>
                                <?php echo status_badge($order['status']); ?>
                                <?php if ($order['email_failed'] && $order['user_id'] !== null): ?>
                                    <span class="email-note"><i aria-hidden="true" class="fas fa-envelope"></i> Email not sent</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <form action="orders.php" method="POST" class="status-form">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="order_id" value="<?php echo (int)$order['id']; ?>">
                                    <label for="status-<?php echo (int)$order['id']; ?>" class="visually-hidden">New status of order <?php echo (int)$order['id']; ?></label>
                                    <select id="status-<?php echo (int)$order['id']; ?>" name="status" class="form-control">
                                        <?php foreach ($statuses as $status): ?>
                                            <option value="<?php echo e($status); ?>"<?php if ($order['status'] === $status) echo ' selected'; ?>><?php echo e(ucfirst($status)); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" name="update_status" class="btn btn-outline btn-sm">Update<span class="visually-hidden"> order <?php echo (int)$order['id']; ?></span></button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
<?php require '../includes/admin_footer.php'; ?>
