<?php // Text of the Returns & Refunds page. The AI assistant reads it too (includes/assistant.php). ?>
            <?php echo message_box('info', e(DEMO_NOTICE)); ?>

            <h2>Returns</h2>
            <p>There is nothing to send back, because no products are shipped. An order marked "shipped" or "delivered" only shows how an order status works.</p>

            <h2>Refunds</h2>
            <p>There is nothing to refund, because you never pay. We don't ask for card or bank details. If a page that looks like this shop asks for them, don't enter them.</p>

            <h2>Demo order by mistake?</h2>
            <p>You don't need to do anything: a demo order has no cost and no obligations. If you want a mistake corrected, write to <a href="mailto:<?php echo e(CONTACT_EMAIL); ?>"><?php echo e(CONTACT_EMAIL); ?></a>.</p>
