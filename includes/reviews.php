<?php // Reviews of one product. Needs $product. Only real buyers can write one.
$product_id = (int)$product['id'];
$reviews = db_all(
    'SELECT r.rating, r.comment, r.created_at, r.updated_at, u.username
     FROM reviews r JOIN users u ON u.id = r.user_id
     WHERE r.product_id = ? ORDER BY r.created_at DESC, r.id DESC',
    [$product_id]
);
$average = $reviews ? array_sum(array_column($reviews, 'rating')) / count($reviews) : 0;
$may_review = can_review($product_id);
$mine = $may_review
    ? db_one('SELECT rating, comment FROM reviews WHERE product_id = ? AND user_id = ?', [$product_id, (int)current_user()['id']])
    : null;
[$errors, $typed] = recall_form('review');
$form_values = $typed ?: ($mine ?? ['rating' => 0, 'comment' => '']);
$rating_labels = [5 => 'Excellent', 4 => 'Good', 3 => 'Okay', 2 => 'Poor', 1 => 'Bad'];
?>
<section class="section" id="reviews">
    <div class="container">
        <h2 class="section-title">Customer Reviews</h2>

        <?php if ($reviews): ?>
            <p class="review-summary">
                <?php echo stars((int)round($average)); ?>
                <strong><?php echo number_format($average, 1); ?> out of 5</strong>
                (<?php echo count($reviews); ?> <?php echo count($reviews) === 1 ? 'review' : 'reviews'; ?>)
            </p>
        <?php endif; ?>

        <div class="review-layout<?php if (!$may_review) echo ' single'; ?>">
            <?php if ($may_review): ?>
                <div class="card">
                    <h3><?php echo $mine ? 'Change your review' : 'Write a review'; ?></h3>
                    <?php echo error_summary($errors); ?>
                    <form action="actions/save_review.php" method="POST">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="product_id" value="<?php echo $product_id; ?>">
                        <div class="form-group">
                            <label for="rating">Rating</label>
                            <select id="rating" name="rating" class="form-control" required<?php echo field_attributes($errors, 'rating'); ?>>
                                <option value="">Choose a rating</option>
                                <?php foreach ($rating_labels as $value => $label): ?>
                                    <option value="<?php echo $value; ?>"<?php if ((int)$form_values['rating'] === $value) echo ' selected'; ?>><?php echo $value . ' - ' . $label; ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?php echo field_error($errors, 'rating'); ?>
                        </div>
                        <div class="form-group">
                            <label for="comment">Your review (optional)</label>
                            <textarea id="comment" name="comment" class="form-control" maxlength="<?php echo MAX_REVIEW_LENGTH; ?>"<?php echo field_attributes($errors, 'comment', 'comment-hint'); ?>><?php echo e($form_values['comment']); ?></textarea>
                            <p class="field-hint" id="comment-hint">Up to <?php echo MAX_REVIEW_LENGTH; ?> characters. Your username is shown next to your review.</p>
                            <?php echo field_error($errors, 'comment'); ?>
                        </div>
                        <button type="submit" class="btn btn-primary btn-block">Save Review</button>
                    </form>
                    <?php if ($mine): ?>
                        <form action="actions/delete_review.php" method="POST" class="second-form" onsubmit="return confirm('Delete your review?');">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="product_id" value="<?php echo $product_id; ?>">
                            <button type="submit" class="btn btn-outline btn-block">Delete My Review</button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <div class="review-list">
                <?php
                if (!$reviews) {
                    if ($may_review) {
                        echo empty_state('fa-comment', 'No reviews yet', 'You received this product, so you can write the first one.', '#rating', 'Write a review');
                    } elseif (isLoggedIn()) {
                        echo empty_state('fa-comment', 'No reviews yet', 'Only customers who bought and received this product can review it.', 'profile.php', 'See my orders');
                    } else {
                        echo empty_state('fa-comment', 'No reviews yet', 'Only customers who bought and received this product can review it. Log in if that is you.', 'login.php', 'Log in');
                    }
                } elseif (!$may_review) {
                    echo message_box('info', 'Only customers who bought and received this product can review it.' . (isLoggedIn() ? '' : ' <a href="login.php">Log in</a> if that is you.'));
                }
                ?>
                <?php foreach ($reviews as $review): ?>
                    <div class="card review">
                        <div class="card-head">
                            <strong class="break-word"><?php echo e($review['username']); ?></strong>
                            <span class="text-small text-muted">
                                <?php echo date('M j, Y', strtotime($review['created_at'])); ?><?php if ($review['updated_at'] !== $review['created_at']) echo ' (edited)'; ?>
                            </span>
                        </div>
                        <p>
                            <?php echo stars((int)$review['rating']); ?>
                            <span class="verified"><i aria-hidden="true" class="fas fa-check-circle"></i> Verified purchase</span>
                        </p>
                        <?php if ($review['comment'] !== ''): ?>
                            <p class="break-word"><?php echo nl2br(e($review['comment'])); ?></p>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>
