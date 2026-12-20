<?php
require_once 'config/database.php';
require_once 'includes/auth_check.php';

// Title, text, search word, link text, background picture, picture, description of the picture
// (pictures are in assets/images)
$slides = [
    ['Gaming <span>Laptops</span>', 'See the demo laptops in our Electronics category.', 'laptop', 'Show laptops', 'illustrations/scene-desk.svg', 'photos/gaming-laptop.jpg', 'Open laptop with a colourful glowing screen and keyboard'],
    ['Phones and <span>More</span>', 'Open a product to see its price, stock and reviews.', 'smartphone', 'Show phones', 'illustrations/scene-devices.svg', 'illustrations/smartphone-rose.svg', 'Illustration of a smartphone'],
    ['Wireless <span>Audio</span>', 'Put a pair of headphones in your cart and place a demo order.', 'headphones', 'Show headphones', 'illustrations/scene-audio.svg', 'illustrations/headphones-slate.svg', 'Illustration of headphones'],
];
$features = [
    ['fa-search', 'Browse and Search', 'Look through the categories or search for a product by name.'],
    ['fa-star', 'Reviews from Buyers', 'Only customers with a delivered demo order of a product can review it.'],
    ['fa-user-shield', 'Your Data, Your Choice', 'Download your data or delete your account on your profile page.'],
];
$products = db_all('SELECT id, name, price, image, stock FROM products ORDER BY created_at DESC, id DESC LIMIT 8');
$ratings = product_ratings($products);

$page_title = 'Home';
require_once 'includes/header.php';
?>

<section class="section">
    <div class="container">
    <div class="page-intro">
        <h1>Welcome to <?php echo e(SHOP_NAME); ?></h1>
        <p>A demo shop to look around, fill a cart and try an order.</p>
    </div>
    <?php echo message_box('info', e(DEMO_NOTICE)); ?>

    <div class="carousel" role="region" aria-roledescription="carousel" aria-label="Product categories">
        <div class="carousel-inner" id="carouselInner">
            <?php foreach ($slides as $i => [$title, $text, $search, $link, $background, $image, $alt]): ?>
                <div class="carousel-item<?php if ($i === 0) echo ' active'; ?>" role="group" aria-roledescription="slide" aria-label="<?php echo $i + 1; ?> of <?php echo count($slides); ?>">
                    <img src="assets/images/<?php echo $background; ?>" class="carousel-bg" alt="">
                    <div class="carousel-content">
                        <h2><?php echo $title; ?></h2>
                        <p><?php echo e($text); ?></p>
                        <a href="shop.php?search=<?php echo $search; ?>" class="btn btn-primary"><?php echo $link; ?> <i aria-hidden="true" class="fas fa-arrow-right"></i></a>
                    </div>
                    <div class="carousel-image">
                        <img src="assets/images/<?php echo $image; ?>" alt="<?php echo e($alt); ?>">
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <button type="button" class="carousel-control prev" id="prevBtn" aria-label="Previous slide"><i aria-hidden="true" class="fas fa-chevron-left"></i></button>
        <button type="button" class="carousel-control next" id="nextBtn" aria-label="Next slide"><i aria-hidden="true" class="fas fa-chevron-right"></i></button>

        <div class="carousel-indicators">
            <button type="button" class="carousel-pause" id="pauseBtn" aria-label="Pause slides"><i aria-hidden="true" class="fas fa-pause"></i></button>
            <?php foreach ($slides as $i => $slide): ?>
                <button type="button" class="indicator<?php if ($i === 0) echo ' active'; ?>" aria-label="Show slide <?php echo $i + 1; ?>"<?php if ($i === 0) echo ' aria-current="true"'; ?>></button>
            <?php endforeach; ?>
        </div>
    </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <h2 class="section-title">Latest Products</h2>
        <div class="products-grid">
            <?php
            foreach ($products as $row) {
                include 'includes/product_card.php';
            }
            if (!$products) {
                echo empty_state('fa-box-open', 'No products yet', 'The shop is still empty. Please come back later.', 'about.php', 'About this project');
            }
            ?>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <h2 class="section-title">What You Can Try</h2>
        <div class="feature-grid">
            <?php foreach ($features as [$icon, $title, $text]): ?>
                <div class="card feature-card">
                    <i aria-hidden="true" class="fas <?php echo $icon; ?>"></i>
                    <h3><?php echo e($title); ?></h3>
                    <p><?php echo e($text); ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
