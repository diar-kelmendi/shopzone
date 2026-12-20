<?php
require_once __DIR__ . '/illustrations.php';

const MAX_IMAGE_BYTES = 3 * 1024 * 1024;
const MAX_ATTACHMENT_BYTES = 2 * 1024 * 1024;
const MIN_PASSWORD_LENGTH = 8;
const MAX_LOGIN_FAILURES = ['email' => 5, 'ip' => 20];
const LOGIN_WAIT_MINUTES = 10;
const MAX_REVIEW_LENGTH = 1000;
const LOW_STOCK = 5; // "Only X left" from this number down
const PER_PAGE = 12;  // products per page in the shop and the admin list

/* ---------- General ---------- */

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// Reads a submitted text value; anything missing or not text becomes ''
function input($source, $key) {
    return isset($source[$key]) && is_string($source[$key]) ? $source[$key] : '';
}

// Reads a whole number, or null if it is not one
function input_int($source, $key) {
    $value = filter_var(trim(input($source, $key)), FILTER_VALIDATE_INT);
    return $value === false ? null : $value;
}

function redirect($url) {
    header('Location: ' . $url);
    exit();
}

function flash($type, $message) {
    $_SESSION['flash'][] = [$type, $message];
}

function show_flash() {
    foreach ($_SESSION['flash'] ?? [] as [$type, $message]) {
        echo message_box($type, e($message), 'role="' . ($type === 'danger' ? 'alert' : 'status') . '"');
    }
    unset($_SESSION['flash']);
}

/* ---------- Display ---------- */

// The one style for all messages. $type is success, danger or info; $html must be escaped already.
function message_box($type, $html, $attributes = '', $class = '') {
    $icons = ['success' => 'fa-check-circle', 'danger' => 'fa-exclamation-circle', 'info' => 'fa-info-circle'];
    return '<div class="' . trim('alert alert-' . e($type) . ' ' . $class) . '" ' . $attributes . '>'
        . '<i aria-hidden="true" class="fas ' . ($icons[$type] ?? $icons['info']) . '"></i><div>' . $html . '</div></div>';
}

// Shown instead of an empty list
function empty_state($icon, $title, $text, $url, $link) {
    return '<div class="empty-state"><i aria-hidden="true" class="fas ' . e($icon) . '"></i>'
        . '<p class="empty-state-title">' . e($title) . '</p><p>' . e($text) . '</p>'
        . '<a href="' . e($url) . '" class="btn btn-primary">' . e($link) . '</a></div>';
}

function badge($type, $icon, $text) {
    return '<span class="badge badge-' . e($type) . '"><i aria-hidden="true" class="fas ' . e($icon) . '"></i> ' . e($text) . '</span>';
}

function stock_badge($stock) {
    if ($stock < 1) {
        return badge('danger', 'fa-times-circle', 'Out of stock');
    }
    return $stock <= LOW_STOCK
        ? badge('warning', 'fa-exclamation-triangle', 'Only ' . (int)$stock . ' left')
        : badge('success', 'fa-check-circle', 'In stock');
}

function status_badge($status) {
    $styles = [
        'pending' => ['warning', 'fa-clock'],
        'processing' => ['info', 'fa-cog'],
        'shipped' => ['info', 'fa-truck'],
        'delivered' => ['success', 'fa-check-circle'],
    ];
    [$type, $icon] = $styles[$status] ?? ['neutral', 'fa-circle'];
    return badge($type, $icon, ucfirst($status));
}

function role_badge($role) {
    return $role === 'admin' ? badge('primary', 'fa-user-shield', 'Admin') : badge('neutral', 'fa-user', 'User');
}

// Which page of a list to show. A page past the end shows the last page.
// Returns [page, number of pages, offset for the database].
function paginate($total, $page) {
    $pages = max(1, (int)ceil($total / PER_PAGE));
    $page = min(max(1, (int)($page ?? 1)), $pages);
    return [$page, $pages, ($page - 1) * PER_PAGE];
}

// Links to the other pages. $params are the other values the URL keeps (filters, sorting).
function pagination($page, $pages, $file, $params, $label = 'Pages') {
    if ($pages < 2) {
        return '';
    }
    $url = function ($n) use ($file, $params) {
        $query = http_build_query(array_filter($params + ['page' => $n > 1 ? $n : null], fn($value) => $value !== null && $value !== ''));
        return $file . ($query !== '' ? '?' . $query : '');
    };
    $numbers = array_values(array_unique(array_filter([1, $page - 1, $page, $page + 1, $pages], fn($n) => $n >= 1 && $n <= $pages)));
    sort($numbers);

    $html = '<nav class="pagination" aria-label="' . e($label) . '"><ul>';
    if ($page > 1) {
        $html .= '<li><a href="' . e($url($page - 1)) . '" rel="prev"><i aria-hidden="true" class="fas fa-chevron-left"></i> Previous<span class="visually-hidden"> page</span></a></li>';
    }
    $last = 0;
    foreach ($numbers as $n) {
        if ($n - $last > 1) {
            $html .= '<li class="pagination-gap" aria-hidden="true">&hellip;</li>';
        }
        $html .= '<li><a href="' . e($url($n)) . '"' . ($n === $page ? ' aria-current="page"' : '') . '><span class="visually-hidden">Page </span>' . $n . '</a></li>';
        $last = $n;
    }
    if ($page < $pages) {
        $html .= '<li><a href="' . e($url($page + 1)) . '" rel="next">Next<span class="visually-hidden"> page</span> <i aria-hidden="true" class="fas fa-chevron-right"></i></a></li>';
    }
    return $html . '</ul></nav>';
}

// "Showing 13–24 of 156 products"
function showing_count($page, $total, $count, $noun = 'products') {
    if ($total === 0) {
        return '';
    }
    $first = ($page - 1) * PER_PAGE + 1;
    return 'Showing ' . $first . '&ndash;' . ($first + $count - 1) . ' of ' . $total . ' ' . e($total === 1 ? rtrim($noun, 's') : $noun);
}

/* ---------- Form errors ---------- */

// Errors are a list of field id => message. These helpers connect each one to its field.

// Keeps errors and typed values for the page the visitor is sent back to
function remember_form($form, $errors, $values = []) {
    $_SESSION['forms'][$form] = [$errors, $values];
}

function recall_form($form) {
    $saved = $_SESSION['forms'][$form] ?? [[], []];
    unset($_SESSION['forms'][$form]);
    return $saved;
}

// Extra attributes for a field. $hint is the id of a help text, if there is one.
function field_attributes($errors, $id, $hint = '') {
    $described_by = trim((isset($errors[$id]) ? $id . '-error ' : '') . $hint);
    return (isset($errors[$id]) ? ' aria-invalid="true"' : '')
        . ($described_by !== '' ? ' aria-describedby="' . e($described_by) . '"' : '');
}

function field_error($errors, $id) {
    return isset($errors[$id]) ? '<p class="field-error" id="' . e($id) . '-error">' . e($errors[$id]) . '</p>' : '';
}

// The box above a form. It is announced at once and links to each field.
function error_summary($errors) {
    if (!$errors) {
        return '';
    }
    $items = '';
    foreach ($errors as $id => $message) {
        $items .= '<li><a href="#' . e($id) . '">' . e($message) . '</a></li>';
    }
    return message_box(
        'danger',
        '<p><strong>Please check the form:</strong></p><ul>' . $items . '</ul>',
        'role="alert" aria-live="assertive" tabindex="-1"',
        'error-summary'
    );
}

/* ---------- Database ---------- */

function db_run($sql, $params = []) {
    global $connect;
    $stmt = mysqli_prepare($connect, $sql);
    if ($params) {
        $types = '';
        foreach ($params as $param) {
            $types .= is_int($param) ? 'i' : 's';
        }
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    mysqli_stmt_execute($stmt);
    return $stmt;
}

function db_all($sql, $params = []) {
    return mysqli_fetch_all(mysqli_stmt_get_result(db_run($sql, $params)), MYSQLI_ASSOC);
}

function db_one($sql, $params = []) {
    return mysqli_fetch_assoc(mysqli_stmt_get_result(db_run($sql, $params))) ?: null;
}

/* ---------- Accounts ---------- */

function is_valid_email($email) {
    return strlen($email) <= 190 && filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

// Failures are counted separately for the email and for the IP address
function login_keys($email) {
    return [
        ['email', mb_substr(mb_strtolower($email), 0, 190)],
        ['ip', $_SERVER['REMOTE_ADDR'] ?? ''],
    ];
}

// Counts this attempt before the password is checked; false means "wait"
function login_allowed($email) {
    $allowed = true;
    foreach (login_keys($email) as $key) {
        if (db_one('SELECT 1 FROM login_attempts WHERE scope = ? AND value = ? AND locked_until > NOW()', $key)) {
            $allowed = false;
        }
    }
    if (!$allowed) {
        return false;
    }
    db_run('DELETE FROM login_attempts WHERE last_attempt < NOW() - INTERVAL 1 DAY');
    foreach (login_keys($email) as $key) {
        db_run(
            'INSERT INTO login_attempts (scope, value, failures, last_attempt) VALUES (?, ?, 1, NOW())
             ON DUPLICATE KEY UPDATE
                failures = IF(last_attempt <= NOW() - INTERVAL ' . LOGIN_WAIT_MINUTES . ' MINUTE, 1, failures + 1),
                locked_until = IF(failures >= ' . MAX_LOGIN_FAILURES[$key[0]] . ', NOW() + INTERVAL ' . LOGIN_WAIT_MINUTES . ' MINUTE, NULL),
                last_attempt = NOW()',
            $key
        );
        // More than the limit here means several attempts arrived at the same moment
        $row = db_one('SELECT failures FROM login_attempts WHERE scope = ? AND value = ?', $key);
        if ($row && $row['failures'] > MAX_LOGIN_FAILURES[$key[0]]) {
            $allowed = false;
        }
    }
    return $allowed;
}

// After a correct password. The email starts fresh, but for the IP address only this
// attempt is taken back: otherwise logging in to your own account would reset the limit.
function clear_login_failures($email) {
    [$email_key, $ip_key] = login_keys($email);
    db_run('DELETE FROM login_attempts WHERE scope = ? AND value = ?', $email_key);
    db_run('UPDATE login_attempts SET failures = failures - 1, locked_until = NULL WHERE scope = ? AND value = ? AND failures > 0', $ip_key);
    db_run('DELETE FROM login_attempts WHERE scope = ? AND value = ? AND failures = 0', $ip_key);
}

// The first admin always stays, so the shop is never without one
function first_admin_id() {
    return (int)db_one("SELECT MIN(id) AS id FROM users WHERE role = 'admin'")['id'];
}

/* ---------- Images ---------- */

// A plain image file name, without folders, so it can only point into uploads/
function is_upload_name($name) {
    return preg_match('/^[A-Za-z0-9_-]+\.(jpg|jpeg|png|webp|gif)$/iD', (string)$name) === 1;
}

// Product images are always local: an upload, a demo illustration ("illustrations/name.svg"),
// an older demo photo ("photos/name.jpg") or the placeholder
function get_image_url($img) {
    $path = null;
    if (is_upload_name($img)) {
        $path = 'uploads/' . $img;
    } elseif (preg_match('#^(photos/[a-z0-9-]+\.jpg|illustrations/[a-z0-9-]+\.svg)$#D', (string)$img)) {
        $path = 'assets/images/' . $img;
    }
    if ($path === null || !is_file(__DIR__ . '/../' . $path)) {
        $path = 'assets/images/placeholder.svg';
    }
    return app_prefix() . $path;
}

// Alt text for a product image: "Illustration of a smartphone" for a demo illustration,
// otherwise $fallback (the product name, or '' where the name is right next to the image)
function product_image_alt($img, $fallback = '') {
    if (preg_match('#^illustrations/([a-z0-9]+)-[a-z]+\.svg$#D', (string)$img, $match) && isset(ILLUSTRATIONS[$match[1]])) {
        return 'Illustration of ' . ILLUSTRATIONS[$match[1]];
    }
    return $fallback;
}

function delete_upload($name) {
    if (!is_upload_name($name)) {
        return;
    }
    $folder = realpath(__DIR__ . '/../uploads');
    $path = realpath($folder . DIRECTORY_SEPARATOR . $name);
    if ($path !== false && is_file($path) && dirname($path) === $folder) {
        unlink($path);
    }
}

function was_file_sent($file) {
    return isset($file['error']) && !is_array($file['error']) && $file['error'] !== UPLOAD_ERR_NO_FILE;
}

// Returns the right extension for a real image, or null
function detect_image_extension($path) {
    $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($path);
    $size = @getimagesize($path);
    if (!isset($types[$mime]) || !$size || $size['mime'] !== $mime) {
        return null;
    }
    [$width, $height] = $size;
    if ($width < 10 || $height < 10 || $width > 8000 || $height > 8000) {
        return null;
    }
    return $types[$mime];
}

// Stores an uploaded image under a random name. Returns [file name, error].
function save_uploaded_image($file) {
    if (in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $file['size'] > MAX_IMAGE_BYTES) {
        return [null, 'The image is too large. The maximum is 3 MB.'];
    }
    if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        return [null, 'The upload did not finish. Please try again.'];
    }
    $extension = detect_image_extension($file['tmp_name']);
    if ($extension === null) {
        return [null, 'Please choose a real image (JPG, PNG, WebP or GIF) between 10 and 8000 pixels wide and high.'];
    }
    $name = bin2hex(random_bytes(16)) . '.' . $extension;
    if (!move_uploaded_file($file['tmp_name'], __DIR__ . '/../uploads/' . $name)) {
        return [null, 'The image could not be saved. Please try again.'];
    }
    return [$name, null];
}

/* ---------- Products ---------- */

// Checks the add/edit product form. Returns [values, errors].
function read_product_form() {
    $values = [
        'name' => trim(input($_POST, 'name')),
        'description' => trim(input($_POST, 'description')),
        'price' => trim(input($_POST, 'price')),
        'stock' => input_int($_POST, 'stock'),
        'category_id' => input_int($_POST, 'category_id'),
    ];

    $errors = [];
    if ($values['name'] === '' || mb_strlen($values['name']) > 255) {
        $errors['name'] = 'Please enter a product name (up to 255 characters).';
    }
    if (!preg_match('/^\d{1,8}(\.\d{1,2})?$/D', $values['price'])) {
        $errors['price'] = 'Please enter a valid price, for example 19.99.';
    }
    if ($values['stock'] === null || $values['stock'] < 0 || $values['stock'] > 1000000) {
        $errors['stock'] = 'Stock must be a whole number from 0 to 1000000.';
    }
    if ($values['category_id'] === null || !db_one('SELECT id FROM categories WHERE id = ?', [$values['category_id']])) {
        $errors['category_id'] = 'Please choose a category.';
    }
    if (strlen($values['description']) > 60000) {
        $errors['description'] = 'The description is too long.';
    }
    return [$values, $errors];
}

/* ---------- Reviews ---------- */

// Real buyers only: a delivered order with this product. Staff cannot review.
function can_review($product_id) {
    if (!isLoggedIn() || isAdmin()) {
        return false;
    }
    return db_one(
        "SELECT 1 FROM order_items i JOIN orders o ON o.id = i.order_id
         WHERE o.user_id = ? AND i.product_id = ? AND o.status = 'delivered' LIMIT 1",
        [(int)current_user()['id'], (int)$product_id]
    ) !== null;
}

function stars($rating) {
    $html = '<span role="img" class="stars" aria-label="' . (int)$rating . ' out of 5 stars">';
    for ($i = 1; $i <= 5; $i++) {
        $html .= '<i aria-hidden="true" class="' . ($i <= $rating ? 'fas' : 'far') . ' fa-star"></i>';
    }
    return $html . '</span>';
}

// Average rating and number of reviews for these products, as product id => row
function product_ratings($products) {
    $ids = array_map('intval', array_column($products, 'id'));
    if (!$ids) {
        return [];
    }
    $marks = implode(',', array_fill(0, count($ids), '?'));
    return array_column(
        db_all("SELECT product_id, AVG(rating) AS average, COUNT(*) AS total FROM reviews WHERE product_id IN ($marks) GROUP BY product_id", $ids),
        null,
        'product_id'
    );
}

// $rating is a row from product_ratings(), or null without reviews
function rating_line($rating) {
    if (!$rating) {
        return '<p class="rating">No reviews yet</p>';
    }
    return '<p class="rating">' . stars((int)round($rating['average'])) . ' ' . number_format($rating['average'], 1)
        . ' (' . (int)$rating['total'] . ((int)$rating['total'] === 1 ? ' review' : ' reviews') . ')</p>';
}

/* ---------- Cart ---------- */

// Reads the cart with current names, prices and stock, and corrects the quantities.
// Returns [lines, total in cents, messages about what had to change].
function load_cart($lock = false) {
    $ids = array_map('intval', array_keys($_SESSION['cart']));
    if (!$ids) {
        return [[], 0, []];
    }
    $marks = implode(',', array_fill(0, count($ids), '?'));
    $products = array_column(
        db_all("SELECT id, name, price, image, stock FROM products WHERE id IN ($marks) ORDER BY id" . ($lock ? ' FOR UPDATE' : ''), $ids),
        null,
        'id'
    );

    $lines = [];
    $total = 0;
    $messages = [];
    foreach ($_SESSION['cart'] as $id => $quantity) {
        $product = $products[$id] ?? null;
        if (!$product) {
            unset($_SESSION['cart'][$id]);
            $messages[] = 'A product in your cart is no longer sold, so we removed it.';
            continue;
        }
        if ($product['stock'] < 1) {
            unset($_SESSION['cart'][$id]);
            $messages[] = $product['name'] . ' is out of stock now, so we removed it from your cart.';
            continue;
        }
        if ($quantity > $product['stock']) {
            $messages[] = 'Only ' . $product['stock'] . ' of ' . $product['name'] . ' left, so we lowered the quantity in your cart from ' . $quantity . ' to ' . $product['stock'] . '.';
            $quantity = (int)$product['stock'];
        }
        $quantity = max(1, (int)$quantity);
        $_SESSION['cart'][$id] = $quantity;

        $product['quantity'] = $quantity;
        $product['subtotal'] = (int)round($product['price'] * 100) * $quantity;
        $total += $product['subtotal'];
        $lines[] = $product;
    }
    return [$lines, $total, $messages];
}

function money($cents) {
    return '$' . number_format($cents / 100, 2);
}
