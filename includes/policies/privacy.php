<?php // Text of the Privacy Policy page. The AI assistant reads it too (includes/assistant.php).
require_once __DIR__ . '/../assistant.php'; ?>
            <p><?php echo e(SHOP_NAME); ?> is a school project. This page explains what information the website stores about you, and why. For questions, write to <a href="mailto:<?php echo e(CONTACT_EMAIL); ?>"><?php echo e(CONTACT_EMAIL); ?></a>.</p>

            <h2>What we store</h2>
            <ul>
                <li><strong>Account:</strong> your username, email address, role and the date you registered. Your password is stored only as a hash, so we cannot read it.</li>
                <li><strong>Demo orders:</strong> the products, quantities, prices, date and status. We never ask for a delivery address, phone number or payment details.</li>
                <li><strong>Reviews:</strong> your rating, text and dates. Everyone can see your username next to your review.</li>
                <li><strong>Contact messages:</strong> your name, email address, subject, message and the date. If you are logged in, the message is linked to your account. An attachment is only sent to us by email and is not kept on the website.</li>
                <li><strong>Login attempts:</strong> the email address and IP address used, with a count and the time. This stops password guessing: login pauses for <?php echo LOGIN_WAIT_MINUTES; ?> minutes after <?php echo MAX_LOGIN_FAILURES['email']; ?> failed logins for one email address or <?php echo MAX_LOGIN_FAILURES['ip']; ?> from one IP address.</li>
                <li><strong>AI assistant:</strong> your last <?php echo ASSISTANT_HISTORY; ?> chat messages and answers are kept in your session, not in our database. To limit use, we count how many messages you sent in the last hour, linked to your account or, if you are not logged in, to your IP address. We keep only the count, never the chat.</li>
                <li><strong>Cart and session:</strong> your cart and login are kept in a session file on the server. Our <a href="cookies.php">Cookie Notice</a> describes the cookie that belongs to it.</li>
                <li><strong>Server logs:</strong> the web server records your IP address, the page you asked for and the time. A separate error log records technical errors, with email addresses removed.</li>
            </ul>

            <h2>Why we use it</h2>
            <p>To run your account and cart, handle demo orders, show reviews from buyers, answer your messages and keep the website secure. We do not sell your information or use it for advertising.</p>

            <h2>Who receives it</h2>
            <p>Contact messages and the emails about your demo orders are sent through Gmail (Google).</p>
            <p><strong>AI assistant (NVIDIA):</strong> the assistant is a demo for testing only. When you send a chat message, our server sends it to NVIDIA's API, together with the earlier messages of your chat, the products that match your question (name, price, stock, category and rating) and our shop rules, so that NVIDIA's AI model can write an answer.</p>
            <ul>
                <li>NVIDIA's trial terms allow NVIDIA to use the messages and answers to improve its products, including its AI models, and to log them for security. Please don't type personal details.</li>
                <li>We never send your order details, email address, password or other account details to NVIDIA. If you ask about your orders, our website shows them itself. Email addresses and long numbers that you type are removed before your message is sent.</li>
                <li>Read <a href="https://www.nvidia.com/en-us/about-nvidia/privacy-policy/">NVIDIA's Privacy Policy</a> and the <a href="https://assets.ngc.nvidia.com/products/api-catalog/legal/NVIDIA%20API%20Trial%20Terms%20of%20Service.pdf">NVIDIA API Trial Terms of Service</a>.</li>
            </ul>
            <p>Nothing else is passed to other companies: fonts, icons and images are stored on this website, so your browser does not contact other websites to show our pages. The chat box also talks only to our website.</p>

            <h2>How long we keep it</h2>
            <ul>
                <li>Your account, reviews and contact messages stay until you delete your account. You can also delete a review yourself at any time.</li>
                <li>The count for your email address is deleted when you log in. Other login attempts are deleted after one day, the next time someone tries to log in.</li>
                <li>Session files are removed automatically some time after your last visit. Your chat with the assistant is deleted when you log in, log out, clear the chat or delete your account. The message count is deleted after one hour.</li>
                <li>Emails in our mailbox and server logs are not deleted automatically.</li>
            </ul>

            <h2>Your choices</h2>
            <p>On your <a href="profile.php">profile page</a> you can:</p>
            <ul>
                <li><strong>Change</strong> your username, email address and password.</li>
                <li><strong>Download my data:</strong> saves a JSON file with your account details, orders, reviews, the failed login count for your email address and the contact messages you sent while logged in. It never contains your password or its hash.</li>
                <li><strong>Delete my account:</strong> after you enter your password, this deletes your account, your reviews, the login attempts stored for your email address and the contact messages you sent while logged in. Your orders are kept without any link to you, so the stock history and totals stay correct. The first admin account cannot be deleted.</li>
            </ul>
            <p>These buttons do not cover messages you sent while logged out, because we cannot check who wrote them, or the copies in our mailbox. Write to <a href="mailto:<?php echo e(CONTACT_EMAIL); ?>"><?php echo e(CONTACT_EMAIL); ?></a> to get or delete those.</p>

            <h2>Reviews</h2>
            <p>Only customers with a delivered demo order of a product can review it, once per product. Admins can remove a review but cannot write or change one. We remove a review only if it is abusive, spam or shows private details.</p>

            <h2>Age</h2>
            <p>You must be 16 or older to create an account. We ask you to confirm this when you register.</p>
