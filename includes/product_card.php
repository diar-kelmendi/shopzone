<?php // One product tile. Needs $row (a product) and $ratings (from product_ratings). ?>
<div class="product-card">
    <div class="product-image">
        <img src="<?php echo e(get_image_url($row['image'])); ?>" alt="<?php echo e(product_image_alt($row['image'])); ?>">
    </div>
    <div class="product-info">
        <h3 class="product-title"><a href="product.php?id=<?php echo (int)$row['id']; ?>"><?php echo e($row['name']); ?></a></h3>
        <?php echo rating_line($ratings[$row['id']] ?? null); ?>
        <p class="product-price">$<?php echo number_format($row['price'], 2); ?></p>
        <?php echo stock_badge($row['stock']); ?>
        <?php if ($row['stock'] > 0): ?>
            <form action="actions/add_to_cart.php" method="POST">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="product_id" value="<?php echo (int)$row['id']; ?>">
                <input type="hidden" name="quantity" value="1">
                <button type="submit" class="btn btn-primary btn-block">Add to cart<span class="visually-hidden">: <?php echo e($row['name']); ?></span></button>
            </form>
        <?php endif; ?>
    </div>
</div>
