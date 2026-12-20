<?php
// Shared top of the admin pages. Set $page_title and, for pages with a sidebar, $active.
$admin_links = [
    'index' => ['fa-home', 'Dashboard'],
    'products' => ['fa-box', 'Products'],
    'categories' => ['fa-tags', 'Categories'],
    'orders' => ['fa-shopping-cart', 'Orders'],
    'users' => ['fa-users', 'Users'],
    'messages' => ['fa-envelope', 'Messages'],
    'reviews' => ['fa-star', 'Reviews'],
];
$active = $active ?? null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($page_title . ' - ' . SHOP_NAME . ' Admin'); ?></title>
    <link rel="icon" href="../assets/images/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="../assets/fontawesome/css/fontawesome.min.css">
    <link rel="stylesheet" href="../assets/fontawesome/css/solid.min.css">
    <link rel="stylesheet" href="../assets/fontawesome/css/regular.min.css">
    <link rel="stylesheet" href="../assets/css/style.css?v=<?php echo time(); ?>">
</head>
<body>
<a href="#main" class="skip-link">Skip to main content</a>

<header class="navbar">
    <div class="container nav-container">
        <a href="index.php" class="logo"><img src="../assets/images/logo.svg" alt="<?php echo e(SHOP_NAME); ?>" width="148" height="40"> Admin</a>
        <div class="nav-actions">
            <?php if (!$active): ?>
                <a href="products.php" class="btn btn-outline"><i aria-hidden="true" class="fas fa-arrow-left"></i> Back to Products</a>
            <?php endif; ?>
            <a href="../index.php" class="btn btn-outline"><i aria-hidden="true" class="fas fa-store"></i> View Store</a>
            <form action="../logout.php" method="POST">
                <?php echo csrf_field(); ?>
                <button type="submit" class="btn btn-danger"><i aria-hidden="true" class="fas fa-sign-out-alt"></i> Logout</button>
            </form>
        </div>
    </div>
</header>

<?php if ($active): ?>
<div class="container admin-page">
    <div class="admin-layout">
        <nav class="card admin-sidebar" aria-label="Admin">
            <?php foreach ($admin_links as $page => [$icon, $label]): ?>
                <a href="<?php echo $page; ?>.php"<?php if ($page === $active) echo ' class="active" aria-current="page"'; ?>><i aria-hidden="true" class="fas <?php echo $icon; ?>"></i> <?php echo $label; ?></a>
            <?php endforeach; ?>
        </nav>

        <main class="admin-content" id="main" tabindex="-1">
<?php else: ?>
<div class="container admin-page">
    <div class="admin-form">
        <main id="main" tabindex="-1">
<?php endif; ?>
<?php show_flash(); ?>
