<?php
require_once 'config/database.php';
$page_title = 'About';
require_once 'includes/header.php';
?>

<section class="section">
    <div class="container">
        <div class="page-intro">
            <h1>About <?php echo e(SHOP_NAME); ?></h1>
            <p>A demo online shop, made as a school project.</p>
        </div>

        <div class="split">
            <img src="assets/images/illustrations/scene-shop-counter.svg" alt="Illustration of a shopkeeper behind a counter and a customer paying with a phone" class="split-image">
            <div>
                <h2>What this is</h2>
                <p><?php echo e(SHOP_NAME); ?> shows how an online shop works, from the product list to the admin panel. It is written in PHP and MySQL without a framework.</p>
                <p><?php echo e(DEMO_NOTICE); ?> The products and prices are examples.</p>
                <h2>What you can try</h2>
                <ul class="bullets">
                    <li>Search the products and fill a cart.</li>
                    <li>Create an account and place a demo order.</li>
                    <li>Review a product once your demo order is marked as delivered.</li>
                    <li>Download your data or delete your account on your profile page.</li>
                </ul>
                <p><?php echo e(NAME_NOTICE); ?></p>
            </div>
        </div>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
