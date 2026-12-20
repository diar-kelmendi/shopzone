<?php
require_once 'config/database.php';
require_once 'includes/auth_check.php';

$product_id = input_int($_GET, 'id');
if ($product_id === null) {
    redirect('shop.php');
}

$product = db_one(
    'SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.id = ?',
    [$product_id]
);

if (!$product) {
    http_response_code(404);
    $page_title = 'Product not found';
    require_once 'includes/header.php';
    echo '<section class="section"><div class="container"><h1 class="section-title">Product not found</h1>'
        . empty_state('fa-box-open', 'We can\'t find this product', 'It does not exist or is no longer in the shop.', 'shop.php', 'Back to the shop')
        . '</div></section>';
    require_once 'includes/footer.php';
    exit();
}

// Other products, the same category first
$related = db_all(
    'SELECT id, name, price, image, stock FROM products WHERE id <> ? ORDER BY (category_id <=> ?) DESC, RAND() LIMIT 4',
    [$product_id, $product['category_id']]
);

$ratings = product_ratings([$product, ...$related]);

$page_title = $product['name'];
require_once 'includes/header.php';
?>

<section class="section">
    <div class="container">
        <div class="product-detail">
            <div class="product-image">
                <img src="<?php echo e(get_image_url($product['image'])); ?>" alt="<?php echo e(product_image_alt($product['image'], $product['name'])); ?>">
            </div>

            <div>
                <?php echo badge('neutral', 'fa-tag', $product['category_name'] ? $product['category_name'] : 'Uncategorized'); ?>
                <h1><?php echo e($product['name']); ?></h1>
                <?php echo rating_line($ratings[$product['id']] ?? null); ?>
                <p class="product-price">$<?php echo number_format($product['price'], 2); ?></p>
                <p>
                    <?php echo stock_badge($product['stock']); ?>
                    <?php if ($product['stock'] > LOW_STOCK): ?>
                        <span class="text-small text-muted"><?php echo (int)$product['stock']; ?> available</span>
                    <?php endif; ?>
                </p>

                <p class="product-description"><?php echo nl2br(e($product['description'])); ?></p>

                <?php if ($product['stock'] > 0): ?>
                    <form action="actions/add_to_cart.php" method="POST" class="buy-form">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="product_id" value="<?php echo (int)$product['id']; ?>">
                        <div class="quantity">
                            <label for="quantity" class="field-label">Quantity</label>
                            <input type="number" id="quantity" name="quantity" value="1" min="1" max="<?php echo (int)$product['stock']; ?>" class="form-control">
                        </div>
                        <button type="submit" class="btn btn-primary"><i aria-hidden="true" class="fas fa-shopping-cart"></i> Add to Cart</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<?php include 'includes/reviews.php'; ?>

<?php if ($related): ?>
<section class="section">
    <div class="container">
        <h2 class="section-title">You Would Also Like</h2>
        <div class="products-grid">
            <?php
            foreach ($related as $row) {
                include 'includes/product_card.php';
            }
            ?>
        </div>
    </div>
</section>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>
