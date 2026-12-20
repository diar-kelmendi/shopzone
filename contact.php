<?php
require_once 'config/database.php';
require_once 'includes/auth_check.php';

// Keeps what the visitor typed when something was wrong with the form
[$errors, $old] = recall_form('contact');

$page_title = 'Contact';
require_once 'includes/header.php';
?>

<section class="section">
    <div class="container">
        <div class="page-intro">
            <h1>Contact</h1>
            <p>Questions about this school project? Write to us.</p>
        </div>

        <div class="contact-layout">
            <!-- Contact Info -->
            <div>
                <div class="card">
                    <h2>Email</h2>
                    <p class="break-word"><a href="mailto:<?php echo e(CONTACT_EMAIL); ?>"><?php echo e(CONTACT_EMAIL); ?></a></p>
                </div>
                <div class="contact-notice"><?php echo message_box('info', e(DEMO_NOTICE)); ?></div>
            </div>

            <!-- Contact Form -->
            <div>
                <div class="card">
                    <h2>Send a Message</h2>
                    <p class="text-muted form-lead">All fields are required, except the attachment.</p>

                    <?php echo error_summary($errors); ?>

                    <form action="actions/send_contact.php" method="POST" enctype="multipart/form-data">
                        <?php echo csrf_field(); ?>
                        <div hidden>
                            <label>Leave this empty <input type="text" name="homepage_url" tabindex="-1" autocomplete="off"></label>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="name">Your Name</label>
                                <input type="text" id="name" name="name" class="form-control" maxlength="150" autocomplete="name" value="<?php echo e($old['name'] ?? ''); ?>" required<?php echo field_attributes($errors, 'name'); ?>>
                                <?php echo field_error($errors, 'name'); ?>
                            </div>
                            <div class="form-group">
                                <label for="email">Your Email</label>
                                <input type="email" id="email" name="email" class="form-control" maxlength="190" autocomplete="email" value="<?php echo e($old['email'] ?? ''); ?>" required<?php echo field_attributes($errors, 'email'); ?>>
                                <?php echo field_error($errors, 'email'); ?>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="subject">Subject</label>
                            <input type="text" id="subject" name="subject" class="form-control" maxlength="200" value="<?php echo e($old['subject'] ?? ''); ?>" required<?php echo field_attributes($errors, 'subject'); ?>>
                            <?php echo field_error($errors, 'subject'); ?>
                        </div>
                        <div class="form-group">
                            <label for="message">Message</label>
                            <textarea id="message" name="message" class="form-control" maxlength="5000" required<?php echo field_attributes($errors, 'message'); ?>><?php echo e($old['message'] ?? ''); ?></textarea>
                            <?php echo field_error($errors, 'message'); ?>
                        </div>
                        <div class="form-group">
                            <label for="attachment">Attachment (optional)</label>
                            <input type="file" id="attachment" name="attachment" class="form-control" accept=".jpg,.jpeg,.png,.webp,.gif,.pdf"<?php echo field_attributes($errors, 'attachment', 'attachment-hint'); ?>>
                            <p class="field-hint" id="attachment-hint">One image or PDF, up to 2 MB.</p>
                            <?php echo field_error($errors, 'attachment'); ?>
                        </div>
                        <button type="submit" class="btn btn-primary btn-block"><i aria-hidden="true" class="fas fa-paper-plane"></i> Send Message</button>
                        <p class="field-hint text-center">
                            <?php if (isLoggedIn()): ?>You are logged in, so this message is linked to your account. <?php endif; ?>
                            The <a href="privacy.php">Privacy Policy</a> explains how we use your data.
                        </p>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
