<?php
require_once '../config/database.php';
require_once '../includes/auth_check.php';
require_once '../includes/mailer.php';
requireLogin();
require_post('../cart.php');

// The order and the stock change are saved together or not at all
mysqli_begin_transaction($connect);
try {
    [$lines, $total, $messages] = load_cart(true); // locks these products until we are done
    if ($messages || !$lines) {
        mysqli_rollback($connect);
        foreach ($messages as $message) {
            flash('danger', $message);
        }
        if ($messages) {
            flash('danger', 'Your order was not placed. Please check your cart and try again.');
        }
        redirect('../cart.php');
    }

    db_run(
        "INSERT INTO orders (user_id, total_price, status) VALUES (?, ?, 'pending')",
        [(int)current_user()['id'], number_format($total / 100, 2, '.', '')]
    );
    $order_id = mysqli_insert_id($connect);

    foreach ($lines as $line) {
        db_run(
            'INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)',
            [$order_id, $line['id'], $line['quantity'], $line['price']]
        );
        $update = db_run(
            'UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?',
            [$line['quantity'], $line['id'], $line['quantity']]
        );
        if (mysqli_stmt_affected_rows($update) !== 1) {
            throw new RuntimeException('Stock changed while placing an order');
        }
    }
    mysqli_commit($connect);
} catch (Throwable $e) {
    mysqli_rollback($connect);
    log_exception($e);
    flash('danger', 'Sorry, your order could not be placed. Please try again.');
    redirect('../cart.php');
}

$_SESSION['cart'] = [];
flash('success', 'Thank you! Demo order #' . str_pad($order_id, 5, '0', STR_PAD_LEFT) . ' was placed. No payment was taken and nothing will be delivered.');
// The order is saved; the email can only add a note
if (send_order_email($order_id, true) === 'sent') {
    flash('info', 'We sent a confirmation to your email address.');
} else {
    flash('info', 'We could not send a confirmation email, but your order is saved.');
}
redirect('../profile.php');
