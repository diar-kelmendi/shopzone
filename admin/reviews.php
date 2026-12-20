<?php
require_once '../config/database.php';
require_once '../includes/auth_check.php';
requireAdmin();

// Admins can only remove reviews, never write or change them
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    db_run('DELETE FROM reviews WHERE id = ?', [(int)input_int($_POST, 'id')]);
    flash('success', 'Review removed.');
    redirect('reviews.php');
}

$reviews = db_all(
    'SELECT r.*, u.username, p.name AS product_name
     FROM reviews r JOIN users u ON u.id = r.user_id JOIN products p ON p.id = r.product_id
     ORDER BY r.created_at DESC, r.id DESC'
);

$page_title = 'Product Reviews';
$active = 'reviews';
require '../includes/admin_header.php';
?>
            <h1>Product Reviews</h1>
            <?php echo message_box('info', 'Remove a review only if it is abusive, spam or shows private details, not because it is negative.'); ?>

            <div class="stack">
                <?php foreach ($reviews as $review): ?>
                <div class="card review break-word">
                    <h2 class="list-title"><a href="../product.php?id=<?php echo (int)$review['product_id']; ?>"><?php echo e($review['product_name']); ?></a></h2>
                    <p><?php echo stars((int)$review['rating']); ?> by <strong><?php echo e($review['username']); ?></strong>, <?php echo date('M j, Y', strtotime($review['created_at'])); ?></p>
                    <?php if ($review['comment'] !== ''): ?>
                        <p><?php echo nl2br(e($review['comment'])); ?></p>
                    <?php endif; ?>
                    <form action="reviews.php" method="POST" onsubmit="return confirm('Remove this review?');">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="id" value="<?php echo (int)$review['id']; ?>">
                        <button type="submit" class="btn btn-danger btn-sm"><i aria-hidden="true" class="fas fa-trash"></i> Remove<span class="visually-hidden"> review by <?php echo e($review['username']); ?> of <?php echo e($review['product_name']); ?></span></button>
                    </form>
                </div>
                <?php endforeach; ?>
                <?php if (!$reviews) echo empty_state('fa-star', 'No reviews yet', 'Customers can review a product after a demo order is marked as delivered.', 'orders.php', 'Go to orders'); ?>
            </div>
<?php require '../includes/admin_footer.php'; ?>
