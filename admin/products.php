<?php
require_once '../config/database.php';
require_once '../includes/auth_check.php';
requireAdmin();

$categories = db_all('SELECT id, name FROM categories ORDER BY name');
$search = mb_substr(trim(input($_GET, 'search')), 0, 100);
$category_id = input_int($_GET, 'category'); // 0 = products without a category

$where = [];
$params = [];
if ($search !== '') {
    $where[] = 'p.name LIKE ?';
    $params[] = '%' . addcslashes($search, '\\%_') . '%';
}
if ($category_id === 0) {
    $where[] = 'p.category_id IS NULL';
} elseif ($category_id !== null) {
    $where[] = 'p.category_id = ?';
    $params[] = $category_id;
}
$from = ' FROM products p LEFT JOIN categories c ON p.category_id = c.id' . ($where ? ' WHERE ' . implode(' AND ', $where) : '');
$total = (int)db_one('SELECT COUNT(*) AS n' . $from, $params)['n'];
[$page_no, $pages, $offset] = paginate($total, input_int($_GET, 'page'));
$products = db_all('SELECT p.*, c.name AS category_name' . $from . ' ORDER BY p.id DESC LIMIT ? OFFSET ?', [...$params, PER_PAGE, $offset]);
$filtered = $search !== '' || $category_id !== null;

$page_title = 'Manage Products';
$active = 'products';
require '../includes/admin_header.php';
?>
            <div class="page-head">
                <h1>Manage Products</h1>
                <a href="add_product.php" class="btn btn-primary"><i aria-hidden="true" class="fas fa-plus"></i> Add Product</a>
            </div>

            <form action="products.php" method="GET" class="card filter-form" role="search" aria-label="Find products">
                <div class="form-group">
                    <label for="search">Name</label>
                    <input type="search" id="search" name="search" class="form-control" value="<?php echo e($search); ?>">
                </div>
                <div class="form-group">
                    <label for="category">Category</label>
                    <select id="category" name="category" class="form-control">
                        <option value="">All categories</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo (int)$cat['id']; ?>"<?php if ($category_id === (int)$cat['id']) echo ' selected'; ?>><?php echo e($cat['name']); ?></option>
                        <?php endforeach; ?>
                        <option value="0"<?php if ($category_id === 0) echo ' selected'; ?>>Uncategorized</option>
                    </select>
                </div>
                <div class="btn-row">
                    <button type="submit" class="btn btn-primary">Filter</button>
                    <?php if ($filtered): ?><a href="products.php" class="btn btn-outline">Show all</a><?php endif; ?>
                </div>
            </form>

            <?php if (!$products && $filtered): ?>
                <?php echo empty_state('fa-search', 'No products found', 'No product matches this name and category.', 'products.php', 'Show all products'); ?>
            <?php elseif (!$products): ?>
                <?php echo empty_state('fa-box-open', 'No products yet', 'Add the first product to fill the shop.', 'add_product.php', 'Add product'); ?>
            <?php else: ?>
            <p class="shop-count"><?php echo showing_count($page_no, $total, count($products)); ?></p>
            <div class="table-responsive" tabindex="0" role="region" aria-label="Products">
                <table>
                    <thead>
                        <tr>
                            <th scope="col">Image</th>
                            <th scope="col">Name</th>
                            <th scope="col">Category</th>
                            <th scope="col">Price</th>
                            <th scope="col">Stock</th>
                            <th scope="col">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($products as $row): ?>
                        <tr>
                            <td><img src="<?php echo e(get_image_url($row['image'])); ?>" alt="<?php echo e(product_image_alt($row['image'])); ?>" class="thumb"></td>
                            <td><strong><?php echo e($row['name']); ?></strong></td>
                            <td><?php echo e($row['category_name'] ?? 'Uncategorized'); ?></td>
                            <td>$<?php echo number_format($row['price'], 2); ?></td>
                            <td class="nowrap"><?php echo (int)$row['stock'] . ' ' . stock_badge($row['stock']); ?></td>
                            <td>
                                <div class="btn-row nowrap-row">
                                    <a href="edit_product.php?update=<?php echo (int)$row['id']; ?>" class="btn btn-outline btn-sm">Edit<span class="visually-hidden"> <?php echo e($row['name']); ?></span></a>
                                    <form action="delete_product.php" method="POST" onsubmit="return confirm('Are you sure you want to delete this product?');">
                                        <?php echo csrf_field(); ?>
                                        <input type="hidden" name="id" value="<?php echo (int)$row['id']; ?>">
                                        <button type="submit" class="btn btn-danger btn-sm">Delete<span class="visually-hidden"> <?php echo e($row['name']); ?></span></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php echo pagination($page_no, $pages, 'products.php', ['search' => $search, 'category' => $category_id], 'Product list pages'); ?>
            <?php endif; ?>
<?php require '../includes/admin_footer.php'; ?>
