<?php
require_once '../config/database.php';
require_once '../includes/auth_check.php';
require_once '../includes/mailer.php';

require_post('../contact.php');

// Hidden field: people never see it, bots fill it in
if (input($_POST, 'homepage_url') !== '') {
    flash('danger', 'Your message was not accepted. Please type it again without filling in any hidden field.');
    redirect('../contact.php');
}

// Line breaks and other control characters could inject email headers
function one_line($text) {
    return trim(preg_replace('/[\x00-\x1F\x7F]+/', ' ', $text));
}

// Returns [extension, error]; both null when no file was sent
function check_attachment($file) {
    if (!was_file_sent($file)) {
        return [null, null];
    }
    if (in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $file['size'] > MAX_ATTACHMENT_BYTES) {
        return [null, 'The attachment is too large. The maximum is 2 MB.'];
    }
    if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        return [null, 'The attachment did not upload. Please try again.'];
    }
    if ((new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']) === 'application/pdf') {
        return ['pdf', null];
    }
    $extension = detect_image_extension($file['tmp_name']);
    return $extension ? [$extension, null] : [null, 'The attachment must be an image (JPG, PNG, WebP, GIF) or a PDF.'];
}

$name = one_line(input($_POST, 'name'));
$email = trim(input($_POST, 'email'));
$subject = one_line(input($_POST, 'subject'));
$message = trim(input($_POST, 'message'));
$attachment = $_FILES['attachment'] ?? [];
[$extension, $attachment_error] = check_attachment($attachment);

$errors = [];
if ($name === '' || mb_strlen($name) > 150) {
    $errors['name'] = 'Please enter your name (up to 150 characters).';
}
if (!is_valid_email($email)) {
    $errors['email'] = 'Please enter a valid email address, for example name@example.com.';
}
if ($subject === '' || mb_strlen($subject) > 200) {
    $errors['subject'] = 'Please enter a subject (up to 200 characters).';
}
if ($message === '' || mb_strlen($message) > 5000) {
    $errors['message'] = 'Please enter a message of up to 5000 characters.';
}
if ($attachment_error) {
    $errors['attachment'] = $attachment_error;
}
if ($errors) {
    remember_form('contact', $errors, ['name' => $name, 'email' => $email, 'subject' => $subject, 'message' => mb_substr($message, 0, 5000)]);
    redirect('../contact.php');
}

// Only messages from a logged-in customer are linked to an account. The typed email
// address proves nothing, because anyone can type someone else's.
$user_id = isLoggedIn() ? (int)current_user()['id'] : null;
db_run(
    'INSERT INTO contact_messages (user_id, name, email, subject, message) VALUES (?, ?, ?, ?, ?)',
    [$user_id, $name, $email, $subject, $message]
);

try {
    $mail = new_mailer();
    $mail->addAddress(ADMIN_EMAIL, SHOP_NAME);
    $mail->addReplyTo($email, $name);

    if ($extension) {
        $mail->addAttachment($attachment['tmp_name'], 'attachment.' . $extension);
    }

    $mail->isHTML(true);
    $mail->Subject = 'New Contact Form Submission: ' . $subject;
    $mail->Body = '<h3>New Message from ' . e($name) . ' (' . e($email) . ')</h3>'
        . '<p><strong>Subject:</strong> ' . e($subject) . '</p>'
        . '<p><strong>Message:</strong></p><p>' . nl2br(e($message)) . '</p>';
    $mail->AltBody = "New Message from $name ($email)\nSubject: $subject\nMessage: $message";
    $mail->send();
} catch (Throwable $e) {
    // The message itself is already saved for the admin panel
    log_exception($e);
    flash('success', 'Your message was received and saved.');
    if ($extension) {
        flash('danger', 'Your attachment could not be delivered and was not kept. Please try it again later.');
    }
    redirect('../contact.php');
}

flash('success', 'Your message was sent. Thank you!');
redirect('../contact.php');
