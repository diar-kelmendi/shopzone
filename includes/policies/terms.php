<?php // Text of the Terms & Conditions page. The AI assistant reads it too (includes/assistant.php). ?>
            <?php echo message_box('info', e(DEMO_NOTICE)); ?>

            <h2>A demo shop</h2>
            <p><?php echo e(NAME_NOTICE); ?></p>
            <p>The products, prices and stock are examples. A demo order is not a purchase: you don't have to pay anything, and we don't have to deliver anything.</p>

            <h2>Brands</h2>
            <p><?php echo e(BRAND_NOTICE); ?> The prices are made up for the demo and are not the brands' prices. The product pictures are simple drawings made for this project, not photos of the real products.</p>

            <h2>Who can use it</h2>
            <p>Anyone can look around. You must be at least 16 years old to create an account.</p>

            <h2>Your account</h2>
            <ul>
                <li>Use an email address that belongs to you, and keep your password to yourself.</li>
                <li>Don't use a password that you also use somewhere else.</li>
                <li>You can delete your account on your <a href="profile.php">profile page</a> at any time.</li>
            </ul>

            <h2>Reviews and messages</h2>
            <p>You can review a product after a demo order of it is marked as delivered. Don't post anything abusive, illegal or private, and no spam. We may remove reviews that break this rule.</p>

            <h2>Fair use</h2>
            <p>Please don't try to break into the website, overload it or use other people's accounts.</p>

            <h2>No guarantee</h2>
            <p>This website was made for learning. It may contain mistakes, change or go offline at any time.</p>

            <h2>More information</h2>
            <p>See also the <a href="privacy.php">Privacy Policy</a>, <a href="cookies.php">Cookie Notice</a> and <a href="returns.php">Returns &amp; Refunds</a>. Questions? Write to <a href="mailto:<?php echo e(CONTACT_EMAIL); ?>"><?php echo e(CONTACT_EMAIL); ?></a>.</p>
