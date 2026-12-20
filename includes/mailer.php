<?php
// Email: the contact form and the emails about orders. Needs config/mail_config.php.
require_once __DIR__ . '/../phpmailer/Exception.php';
require_once __DIR__ . '/../phpmailer/PHPMailer.php';
require_once __DIR__ . '/../phpmailer/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;

const ORDER_EMAILS_PER_HOUR = 5; // "Order received" emails per account, so the shop can't be used for spam
const ORDER_DEMO_LINE = 'This is a demo order from a school project. No payment was taken and nothing will be delivered.';

// A mailer with our SMTP settings, sending from SMTP_USER. Throws if the settings are missing.
function new_mailer() {
    $config = __DIR__ . '/../config/mail_config.php';
    if (!is_file($config)) {
        throw new RuntimeException('config/mail_config.php is missing');
    }
    require_once $config;

    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host = SMTP_HOST;
    $mail->SMTPAuth = true;
    $mail->Username = SMTP_USER;
    $mail->Password = SMTP_PASS;
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = SMTP_PORT;
    $mail->Timeout = 15;
    $mail->CharSet = PHPMailer::CHARSET_UTF8;
    $mail->setFrom(SMTP_USER, SHOP_NAME);
    return $mail;
}

function order_number($id) {
    return '#' . str_pad((string)(int)$id, 5, '0', STR_PAD_LEFT);
}

// The email about an order, or null when the customer deleted their account.
// $placed is true for "Order received", false for a status change.
function order_email($order_id, $placed) {
    $order = db_one(
        'SELECT o.id, o.total_price, o.status, o.created_at, u.username, u.email
         FROM orders o JOIN users u ON u.id = o.user_id WHERE o.id = ?',
        [(int)$order_id]
    );
    if (!$order) {
        return null;
    }
    $items = db_all(
        'SELECT i.quantity, i.price, p.name FROM order_items i
         LEFT JOIN products p ON p.id = i.product_id WHERE i.order_id = ? ORDER BY i.id',
        [(int)$order_id]
    );

    $number = order_number($order['id']);
    $status = ucfirst($order['status']);
    $date = date('M j, Y', strtotime($order['created_at']));
    $intro = $placed
        ? 'Thank you for your demo order. We received it, and we will email you when its status changes.'
        : 'The status of your demo order changed to: ' . $status . '.';

    $rows = '';
    $lines = '';
    foreach ($items as $item) {
        $name = $item['name'] ?? 'A product that is no longer in the shop';
        $price = '$' . number_format($item['price'], 2);
        $subtotal = '$' . number_format($item['price'] * $item['quantity'], 2);
        $rows .= '<tr><td style="padding:6px 8px;border-bottom:1px solid #fecdd3">' . e($name) . '</td>'
            . '<td style="padding:6px 8px;border-bottom:1px solid #fecdd3;text-align:right">' . (int)$item['quantity'] . '</td>'
            . '<td style="padding:6px 8px;border-bottom:1px solid #fecdd3;text-align:right">' . e($price) . '</td>'
            . '<td style="padding:6px 8px;border-bottom:1px solid #fecdd3;text-align:right">' . e($subtotal) . '</td></tr>';
        $lines .= '- ' . $name . ': ' . (int)$item['quantity'] . ' x ' . $price . ' = ' . $subtotal . "\n";
    }
    $total = '$' . number_format($order['total_price'], 2);

    $html = '<div style="font-family:Arial,sans-serif;color:#4c0519;max-width:600px">'
        . '<p>Hi ' . e($order['username']) . ',</p>'
        . '<p>' . e($intro) . '</p>'
        . '<p><strong>Order:</strong> ' . e($number) . '<br><strong>Date:</strong> ' . e($date)
        . '<br><strong>Status:</strong> ' . e($status) . '</p>'
        . '<table style="border-collapse:collapse;width:100%"><thead><tr>'
        . '<th style="padding:6px 8px;text-align:left;border-bottom:2px solid #be123c">Product</th>'
        . '<th style="padding:6px 8px;text-align:right;border-bottom:2px solid #be123c">Quantity</th>'
        . '<th style="padding:6px 8px;text-align:right;border-bottom:2px solid #be123c">Price</th>'
        . '<th style="padding:6px 8px;text-align:right;border-bottom:2px solid #be123c">Subtotal</th>'
        . '</tr></thead><tbody>' . $rows . '</tbody></table>'
        . '<p style="font-size:18px"><strong>Total: ' . e($total) . '</strong></p>'
        . '<p><strong>' . e(ORDER_DEMO_LINE) . '</strong></p>'
        . '<p>Questions? Just reply to this email.</p>'
        . '<p>' . e(SHOP_NAME) . ', a school project</p></div>';

    $text = "Hi {$order['username']},\n\n$intro\n\nOrder: $number\nDate: $date\nStatus: $status\n\n"
        . $lines . "\nTotal: $total\n\n" . ORDER_DEMO_LINE . "\n\nQuestions? Just reply to this email.\n\n"
        . SHOP_NAME . ', a school project';

    return [
        'to' => $order['email'],
        'name' => $order['username'],
        'subject' => SHOP_NAME . ' demo order ' . $number . ': ' . ($placed ? 'Order received' : $status),
        'html' => $html,
        'text' => $text,
    ];
}

// Sends the email about an order. Never throws, because the order is already saved.
// Returns 'sent', 'failed' or 'no account' (deleted account: no email).
// A failed or skipped email is logged and marked on the order for the admin.
function send_order_email($order_id, $placed) {
    try {
        $email = order_email($order_id, $placed);
        if ($email === null) {
            return 'no account';
        }
        if ($placed) {
            $recent = db_one(
                'SELECT COUNT(*) AS n FROM orders WHERE user_id = (SELECT user_id FROM orders WHERE id = ?)
                 AND created_at > NOW() - INTERVAL 1 HOUR',
                [(int)$order_id]
            );
            if ($recent['n'] > ORDER_EMAILS_PER_HOUR) {
                throw new RuntimeException('Order email skipped: more than ' . ORDER_EMAILS_PER_HOUR . ' orders from one account in an hour');
            }
        }
        $mail = new_mailer();
        $mail->addAddress($email['to'], $email['name']);
        $mail->isHTML(true);
        $mail->Subject = $email['subject'];
        $mail->Body = $email['html'];
        $mail->AltBody = $email['text'];
        $mail->send();
        db_run('UPDATE orders SET email_failed = 0 WHERE id = ?', [(int)$order_id]);
        return 'sent';
    } catch (Throwable $e) {
        log_exception($e);
        try {
            db_run('UPDATE orders SET email_failed = 1 WHERE id = ?', [(int)$order_id]);
        } catch (Throwable $e) {
            log_exception($e);
        }
        return 'failed';
    }
}
