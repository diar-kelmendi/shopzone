<?php
require_once 'config/database.php';
require_once 'includes/auth_check.php';

// Only these values can reach ORDER BY: the visitor picks a key, never SQL
$sorts = [
    'newest' => ['Newest', 'p.created_at DESC, p.id DESC'],
    'price_asc' => ['Price: low to high', 'p.price ASC, p.id ASC'],
    'price_desc' => ['Price: high to low', 'p.price DESC, p.id DESC'],
    'name' => ['Name: A to Z', 'p.name ASC, p.id ASC'],
];
$sort = input($_GET, 'sort');
if (!isset($sorts[$sort])) {
    $sort = 'newest';
}

$categories = db_all('SELECT id, name FROM categories ORDER BY id');
$category_id = input_int($_GET, 'category');
$category = null;
foreach ($categories as $cat) {
    if ((int)$cat['id'] === $category_id) {
        $category = $cat;
    }
}
$search = mb_substr(trim(input($_GET, 'search')), 0, 100);

// Category and search can be combined. The search looks in names, descriptions and category names.
$where = [];
$params = [];
if ($category_id !== null) {
    $where[] = 'p.category_id = ?';
    $params[] = $category_id;
}
if ($search !== '') {
    $like = '%' . addcslashes($search, '\\%_') . '%';
    $where[] = '(p.name LIKE ? OR p.description LIKE ? OR c.name LIKE ?)';
    array_push($params, $like, $like, $like);
}
$from = ' FROM products p LEFT JOIN categories c ON c.id = p.category_id' . ($where ? ' WHERE ' . implode(' AND ', $where) : '');

$total = (int)db_one('SELECT COUNT(*) AS n' . $from, $params)['n'];
[$page_no, $pages, $offset] = paginate($total, input_int($_GET, 'page'));
$products = db_all(
    'SELECT p.id, p.name, p.price, p.image, p.stock' . $from . ' ORDER BY ' . $sorts[$sort][1] . ' LIMIT ? OFFSET ?',
    [...$params, PER_PAGE, $offset]
);
$ratings = product_ratings($products);

// What the links on this page keep from the current URL
$keep = ['category' => $category_id, 'search' => $search, 'sort' => $sort === 'newest' ? null : $sort];
function shop_url($params) {
    $query = http_build_query(array_filter($params, fn($value) => $value !== null && $value !== ''));
    return 'shop.php' . ($query !== '' ? '?' . $query : '');
}

$icons = ['fa-bolt', 'fa-tshirt', 'fa-home', 'fa-keyboard', 'fa-utensils', 'fa-futbol', 'fa-pen', 'fa-suitcase', 'fa-puzzle-piece'];

$page_title = ($search !== '' ? 'Search results' : ($category ? $category['name'] : 'Shop'))
    . ($pages > 1 ? ' - page ' . $page_no . ' of ' . $pages : '');
require_once 'includes/header.php';
?>

<section class="section">
    <div class="container">
        <h1 class="section-title">Our Shop</h1>

        <div class="shop-layout">
            <!-- Sidebar / Filters -->
            <nav class="card shop-sidebar" aria-labelledby="category-title">
                    <h2 id="category-title">Categories</h2>
                    <ul>
                        <li>
                            <a href="<?php echo e(shop_url(['category' => null] + $keep)); ?>"<?php if ($category_id === null) echo ' class="active" aria-current="page"'; ?>><i aria-hidden="true" class="fas fa-th-large"></i> All Products</a>
                        </li>
                        <?php foreach ($categories as $i => $cat): ?>
                            <li>
                                <a href="<?php echo e(shop_url(['category' => (int)$cat['id']] + $keep)); ?>"<?php if ($category_id === (int)$cat['id']) echo ' class="active" aria-current="page"'; ?>><i aria-hidden="true" class="fas <?php echo $icons[$i % count($icons)]; ?>"></i> <?php echo e($cat['name']); ?></a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
            </nav>

            <!-- Product Grid -->
            <div>
                <h2 class="visually-hidden"><?php echo e($category ? $category['name'] : 'Products'); ?></h2>
                <?php
                if ($search !== '') {
                    $found = $total . ($total === 1 ? ' result' : ' results');
                    $where_text = $category ? ' in <strong>' . e($category['name']) . '</strong>' : '';
                    echo message_box('info', $found . ' for <strong>' . e($search) . '</strong>' . $where_text . '. <a href="' . e(shop_url(['search' => null] + $keep)) . '">Clear search</a>', 'role="status"');
                }
                ?>
                <?php if ($total > 0): ?>
                    <div class="shop-toolbar">
                        <p class="shop-count"><?php echo showing_count($page_no, $total, count($products)); ?></p>
                        <form action="shop.php" method="GET" class="sort-form">
                            <?php if ($category_id !== null): ?><input type="hidden" name="category" value="<?php echo (int)$category_id; ?>"><?php endif; ?>
                            <?php if ($search !== ''): ?><input type="hidden" name="search" value="<?php echo e($search); ?>"><?php endif; ?>
                            <label for="sort">Sort by</label>
                            <select id="sort" name="sort" class="form-control">
                                <?php foreach ($sorts as $key => [$label]): ?>
                                    <option value="<?php echo e($key); ?>"<?php if ($key === $sort) echo ' selected'; ?>><?php echo e($label); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="btn btn-outline">Apply</button>
                        </form>
                    </div>
                <?php endif; ?>
                <div class="products-grid">
                    <?php
                    foreach ($products as $row) {
                        include 'includes/product_card.php';
                    }
                    if (!$products) {
                        if ($search !== '') {
                            echo empty_state('fa-search', 'No products found', 'Try a shorter or different word, or look through all products.', 'shop.php', 'Show all products');
                        } elseif ($category_id !== null) {
                            echo empty_state('fa-box-open', 'No products here yet', 'There is nothing in this category at the moment.', 'shop.php', 'Show all products');
                        } else {
                            echo empty_state('fa-box-open', 'No products yet', 'The shop is still empty. Please come back later.', 'about.php', 'About this project');
                        }
                    }
                    ?>
                </div>
                <?php echo pagination($page_no, $pages, 'shop.php', $keep, 'Product pages'); ?>
            </div>
        </div>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
