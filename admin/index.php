<?php
require_once '../config/database.php';
require_once '../includes/auth_check.php';
requireAdmin();

$product_count = db_one('SELECT COUNT(*) AS n FROM products')['n'];
$order_count = db_one('SELECT COUNT(*) AS n FROM orders')['n'];
$user_count = db_one("SELECT COUNT(*) AS n FROM users WHERE role = 'user'")['n'];
$revenue = db_one("SELECT SUM(total_price) AS n FROM orders WHERE status = 'delivered'")['n'];
$recent_orders = db_all('SELECT o.*, u.username FROM orders o LEFT JOIN users u ON o.user_id = u.id ORDER BY o.created_at DESC, o.id DESC LIMIT 5');

$page_title = 'Admin Dashboard';
$active = 'index';
require '../includes/admin_header.php';
?>
            <h1>Dashboard Overview</h1>

            <div class="stats-grid">
                <div class="card stat-card">
                    <div class="stat-icon"><i aria-hidden="true" class="fas fa-box"></i></div>
                    <div>
                        <p class="stat-number"><?php echo (int)$product_count; ?></p>
                        <p class="stat-label">Total Products</p>
                    </div>
                </div>
                <div class="card stat-card">
                    <div class="stat-icon"><i aria-hidden="true" class="fas fa-shopping-bag"></i></div>
                    <div>
                        <p class="stat-number"><?php echo (int)$order_count; ?></p>
                        <p class="stat-label">Total Orders</p>
                    </div>
                </div>
                <div class="card stat-card">
                    <div class="stat-icon"><i aria-hidden="true" class="fas fa-users"></i></div>
                    <div>
                        <p class="stat-number"><?php echo (int)$user_count; ?></p>
                        <p class="stat-label">Registered Users</p>
                    </div>
                </div>
                <div class="card stat-card">
                    <div class="stat-icon"><i aria-hidden="true" class="fas fa-dollar-sign"></i></div>
                    <div>
                        <p class="stat-number">$<?php echo number_format($revenue ?: 0, 2); ?></p>
                        <p class="stat-label">Delivered Order Total (demo)</p>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-head">
                    <h2>Recent Orders</h2>
                    <a href="orders.php" class="btn btn-outline btn-sm">View All<span class="visually-hidden"> orders</span></a>
                </div>
                <?php if (!$recent_orders): ?>
                    <?php echo empty_state('fa-shopping-cart', 'No orders yet', 'New demo orders appear here.', '../shop.php', 'Open the shop'); ?>
                <?php else: ?>
                <div class="table-responsive" tabindex="0" role="region" aria-label="Recent orders">
                    <table>
                        <thead>
                            <tr>
                                <th scope="col">Order ID</th>
                                <th scope="col">Customer</th>
                                <th scope="col">Date</th>
                                <th scope="col">Total</th>
                                <th scope="col">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_orders as $order): ?>
                            <tr>
                                <td>#<?php echo str_pad($order['id'], 5, '0', STR_PAD_LEFT); ?></td>
                                <td><?php echo e($order['username'] ?? 'Deleted account'); ?></td>
                                <td class="nowrap"><?php echo date('M j, Y', strtotime($order['created_at'])); ?></td>
                                <td>$<?php echo number_format($order['total_price'], 2); ?></td>
                                <td><?php echo status_badge($order['status']); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
<?php require '../includes/admin_footer.php'; ?>
