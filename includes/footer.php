</main>
<?php require_once __DIR__ . '/assistant.php'; ?>
<footer class="footer<?php if (assistant_enabled()) echo ' has-assistant'; ?>">
    <div class="container footer-container">
        <div class="footer-col">
            <h2><?php echo e(SHOP_NAME); ?></h2>
            <p><strong><?php echo e(DEMO_NOTICE); ?></strong></p>
            <p><?php echo e(NAME_NOTICE); ?></p>
            <p><?php echo e(BRAND_NOTICE); ?></p>
        </div>
        <div class="footer-col">
            <h2>Quick Links</h2>
            <ul>
                <li><a href="index.php">Home</a></li>
                <li><a href="shop.php">Shop</a></li>
                <li><a href="about.php">About</a></li>
                <li><a href="contact.php">Contact</a></li>
                <li><a href="profile.php">My Account</a></li>
                <li><a href="cart.php">View Cart</a></li>
            </ul>
        </div>
        <div class="footer-col">
            <h2>Information</h2>
            <ul>
                <li><a href="privacy.php">Privacy Policy</a></li>
                <li><a href="terms.php">Terms &amp; Conditions</a></li>
                <li><a href="cookies.php">Cookie Notice</a></li>
                <li><a href="returns.php">Returns &amp; Refunds</a></li>
                <li><a href="credits.php">Credits</a></li>
            </ul>
        </div>
    </div>
    <div class="footer-bottom">
        <p>&copy; <?php echo date('Y'); ?> <?php echo e(SHOP_NAME); ?>, a school project</p>
    </div>
</footer>

<script src="assets/js/main.js"></script>
<?php if (assistant_enabled()) require __DIR__ . '/assistant_box.php'; ?>
</body>
</html>
