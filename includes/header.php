<?php
// Shared top of the shop pages. Set $page_title before including it.
require_once __DIR__ . '/auth_check.php';
$cart_count = array_sum($_SESSION['cart']);
$current_page = basename($_SERVER['SCRIPT_NAME']);
$nav_links = ['index.php' => 'Home', 'shop.php' => 'Shop', 'about.php' => 'About', 'contact.php' => 'Contact'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($page_title . ' - ' . SHOP_NAME); ?></title>
    <link rel="icon" href="assets/images/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="assets/fontawesome/css/fontawesome.min.css">
    <link rel="stylesheet" href="assets/fontawesome/css/solid.min.css">
    <link rel="stylesheet" href="assets/fontawesome/css/regular.min.css">
    <link rel="stylesheet" href="assets/css/style.css?v=<?php echo time(); ?>">
</head>
<body>
<a href="#main" class="skip-link">Skip to main content</a>

<header class="navbar">
    <div class="container nav-container">
        <a href="index.php" class="logo"><img src="assets/images/logo.svg" alt="<?php echo e(SHOP_NAME); ?> home" width="148" height="40"></a>

        <nav class="nav-links" id="main-menu" aria-label="Main">
            <?php foreach ($nav_links as $page => $label): ?>
                <a href="<?php echo $page; ?>"<?php if ($page === $current_page) echo ' class="active" aria-current="page"'; ?>><?php echo $label; ?></a>
            <?php endforeach; ?>
            <?php if (isAdmin()): ?>
                <a href="admin/index.php" class="admin-link">Dashboard</a>
            <?php endif; ?>
        </nav>

        <form action="shop.php" method="GET" class="nav-search" role="search">
            <label for="site-search" class="visually-hidden">Search products</label>
            <input type="search" id="site-search" name="search" placeholder="Search products..." value="<?php echo e(input($_GET, 'search')); ?>">
            <button type="submit" aria-label="Search"><i aria-hidden="true" class="fas fa-search"></i></button>
        </form>

        <div class="nav-actions">
            <a href="cart.php" class="cart-icon" aria-label="Cart, <?php echo (int)$cart_count; ?> <?php echo $cart_count === 1 ? 'item' : 'items'; ?>">
                <i aria-hidden="true" class="fas fa-shopping-cart"></i>
                <?php if ($cart_count > 0): ?>
                    <span class="cart-badge" aria-hidden="true"><?php echo (int)$cart_count; ?></span>
                <?php endif; ?>
            </a>

            <?php if (isLoggedIn()): ?>
                <div class="dropdown">
                    <button type="button" class="dropbtn" aria-expanded="false" aria-controls="user-menu">
                        <i aria-hidden="true" class="fas fa-user-circle"></i>
                        <span class="dropbtn-name"><?php echo e(current_user()['username']); ?></span>
                        <i aria-hidden="true" class="fas fa-caret-down"></i>
                    </button>
                    <div class="dropdown-content" id="user-menu">
                        <a href="profile.php">My Profile</a>
                        <form action="logout.php" method="POST">
                            <?php echo csrf_field(); ?>
                            <button type="submit">Logout</button>
                        </form>
                    </div>
                </div>
            <?php else: ?>
                <a href="login.php" class="btn btn-outline">Login</a>
                <a href="register.php" class="btn btn-primary">Register</a>
            <?php endif; ?>

            <button type="button" class="mobile-menu-btn" id="mobile-menu-btn" aria-label="Menu" aria-expanded="false" aria-controls="main-menu">
                <i aria-hidden="true" class="fas fa-bars"></i>
            </button>
        </div>
    </div>
</header>
<main id="main" tabindex="-1">
<?php if (!empty($_SESSION['flash'])): ?>
    <div class="container flash-area">
        <?php show_flash(); ?>
    </div>
<?php endif; ?>
