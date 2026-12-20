<?php
require_once '../config/database.php';
require_once '../includes/auth_check.php';
requireAdmin();

$messages = db_all('SELECT * FROM contact_messages ORDER BY created_at DESC, id DESC');

$page_title = 'Contact Messages';
$active = 'messages';
require '../includes/admin_header.php';
?>
            <h1>Contact Messages</h1>

            <div class="stack">
                <?php foreach ($messages as $msg): ?>
                <div class="card break-word">
                    <div class="card-head">
                        <h2 class="list-title"><?php echo e($msg['subject']); ?></h2>
                        <span class="text-small text-muted"><?php echo date('M j, Y H:i', strtotime($msg['created_at'])); ?></span>
                    </div>
                    <p class="text-muted"><strong>From:</strong> <?php echo e($msg['name']); ?> &lt;<?php echo e($msg['email']); ?>&gt;</p>
                    <p class="message-text"><?php echo nl2br(e($msg['message'])); ?></p>
                    <a href="mailto:<?php echo e($msg['email']); ?>?subject=Re%3A%20<?php echo rawurlencode($msg['subject']); ?>" class="btn btn-outline btn-sm"><i aria-hidden="true" class="fas fa-reply"></i> Reply via Email<span class="visually-hidden"> to <?php echo e($msg['name']); ?></span></a>
                </div>
                <?php endforeach; ?>
                <?php if (!$messages) echo empty_state('fa-envelope', 'No messages yet', 'Messages from the contact form appear here.', '../contact.php', 'Open the contact form'); ?>
            </div>
<?php require '../includes/admin_footer.php'; ?>
