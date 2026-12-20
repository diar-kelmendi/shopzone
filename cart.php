<?php
require_once 'config/database.php';
require_once 'includes/auth_check.php';

[$lines, $total, $messages] = load_cart();
foreach ($messages as $message) {
    flash('danger', $message);
}

$page_title = 'Shopping Cart';
require_once 'includes/header.php';
?>

<section class="section">
    <div class="container">
        <h1 class="section-title">Shopping Cart</h1>
        <?php echo message_box('info', e(DEMO_NOTICE)); ?>

        <?php
        if (!$lines) {
            echo empty_state('fa-shopping-cart', 'Your cart is empty', 'You haven\'t added anything to your cart yet.', 'shop.php', 'Start shopping');
        } else {
        ?>
            <div class="cart-layout">
                <div>
                    <!-- The roles keep this a table for screen readers when phones show it as cards -->
                    <div class="table-responsive cart-box" tabindex="0" role="region" aria-label="Products in your cart">
                        <table class="cart-table" role="table">
                            <thead role="rowgroup">
                                <tr role="row">
                                    <th scope="col" role="columnheader">Product</th>
                                    <th scope="col" role="columnheader">Price</th>
                                    <th scope="col" role="columnheader">Quantity</th>
                                    <th scope="col" role="columnheader">Subtotal</th>
                                    <th scope="col" role="columnheader">Action</th>
                                </tr>
                            </thead>
                            <tbody role="rowgroup">
                                <?php foreach ($lines as $item): ?>
                                <tr role="row">
                                    <td role="cell">
                                        <div class="cart-product">
                                            <img src="<?php echo e(get_image_url($item['image'])); ?>" alt="<?php echo e(product_image_alt($item['image'])); ?>" class="thumb">
                                            <span class="break-word"><?php echo e($item['name']); ?></span>
                                        </div>
                                    </td>
                                    <td role="cell" data-label="Price">$<?php echo number_format($item['price'], 2); ?></td>
                                    <td role="cell" data-label="Quantity">
                                        <form action="actions/update_cart.php" method="POST" class="quantity-form">
                                            <?php echo csrf_field(); ?>
                                            <input type="hidden" name="product_id" value="<?php echo (int)$item['id']; ?>">
                                            <label for="quantity-<?php echo (int)$item['id']; ?>" class="visually-hidden">Quantity of <?php echo e($item['name']); ?></label>
                                            <input type="number" id="quantity-<?php echo (int)$item['id']; ?>" name="quantity" value="<?php echo (int)$item['quantity']; ?>" min="1" max="<?php echo (int)$item['stock']; ?>" class="form-control">
                                            <button type="submit" class="btn btn-outline btn-sm">Update<span class="visually-hidden"> quantity of <?php echo e($item['name']); ?></span></button>
                                        </form>
                                    </td>
                                    <td role="cell" data-label="Subtotal"><strong><?php echo money($item['subtotal']); ?></strong></td>
                                    <td role="cell" class="remove-cell">
                                        <form action="actions/remove_from_cart.php" method="POST">
                                            <?php echo csrf_field(); ?>
                                            <input type="hidden" name="product_id" value="<?php echo (int)$item['id']; ?>">
                                            <button type="submit" class="btn btn-danger btn-sm"><i aria-hidden="true" class="fas fa-trash"></i> Remove<span class="visually-hidden"> <?php echo e($item['name']); ?> from cart</span></button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <p class="cart-back"><a href="shop.php" class="btn btn-outline"><i aria-hidden="true" class="fas fa-arrow-left"></i> Continue shopping</a></p>
                </div>

                <div class="card cart-summary">
                    <h2>Summary</h2>
                    <dl>
                        <div>
                            <dt>Items</dt>
                            <dd><?php echo (int)array_sum(array_column($lines, 'quantity')); ?></dd>
                        </div>
                        <div class="total">
                            <dt>Total</dt>
                            <dd><?php echo money($total); ?></dd>
                        </div>
                    </dl>
                    <?php echo message_box('info', e(DEMO_NOTICE)); ?>
                    <?php if (isLoggedIn()): ?>
                        <form action="actions/place_order.php" method="POST">
                            <?php echo csrf_field(); ?>
                            <button type="submit" class="btn btn-primary btn-block">Place demo order</button>
                        </form>
                        <p class="field-hint">See the <a href="terms.php">Terms &amp; Conditions</a> and <a href="returns.php">Returns &amp; Refunds</a>.</p>
                    <?php else: ?>
                        <a href="login.php" class="btn btn-primary btn-block">Log in to place a demo order</a>
                    <?php endif; ?>
                </div>
            </div>
        <?php } ?>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
