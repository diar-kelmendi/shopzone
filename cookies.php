<?php
require_once 'config/database.php';
$page_title = 'Cookie Notice';
require_once 'includes/policy_start.php';
?>
            <p>This website uses one cookie. It is needed for the shop to work, so there is no cookie banner.</p>

            <div class="table-responsive" tabindex="0" role="region" aria-label="Cookies">
                <table>
                    <thead>
                        <tr>
                            <th scope="col">Name</th>
                            <th scope="col">What it does</th>
                            <th scope="col">How long it lasts</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><?php echo e(session_name()); ?></td>
                            <td>Contains a random number. It connects you to your cart, login and chat with the AI assistant, and protects our forms against misuse.</td>
                            <td>Until you log out or close your browser. Some browsers keep it if they restore your last session.</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <p>The cookie is set by this website on your first visit. Scripts cannot read it, and it contains no personal details.</p>

            <h2>What we don't use</h2>
            <p>There are no tracking, statistics or advertising cookies, and no cookies from other companies.</p>

            <h2>Blocking the cookie</h2>
            <p>You can block or delete it in your browser. You can still look at products, but the cart, login and forms will not work.</p>
<?php require_once 'includes/policy_end.php'; ?>
