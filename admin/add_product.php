<?php
require_once '../config/database.php';
require_once '../includes/auth_check.php';
requireAdmin();

$errors = [];
$product = ['name' => '', 'description' => '', 'price' => '', 'stock' => 0, 'category_id' => 0];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    [$product, $errors] = read_product_form();
    $upload = null;
    if (!$errors && was_file_sent($_FILES['image'] ?? [])) {
        [$upload, $error] = save_uploaded_image($_FILES['image']);
        if ($error) {
            $errors['image'] = $error;
        }
    }
    if (!$errors) {
        try {
            db_run(
                'INSERT INTO products (name, description, price, image, category_id, stock) VALUES (?, ?, ?, ?, ?, ?)',
                [$product['name'], $product['description'], $product['price'], $upload, $product['category_id'], $product['stock']]
            );
        } catch (mysqli_sql_exception $e) {
            delete_upload($upload);
            throw $e;
        }
        flash('success', 'Product added successfully!');
        redirect('products.php');
    }
}

$categories = db_all('SELECT id, name FROM categories ORDER BY name');

$page_title = 'Add Product';
require '../includes/admin_header.php';
?>
    <h1>Add New Product</h1>

    <?php echo error_summary($errors); ?>

    <div class="card">
        <form action="add_product.php" method="POST" enctype="multipart/form-data">
            <?php echo csrf_field(); ?>
            <div class="form-group">
                <label for="name">Product Name</label>
                <input type="text" id="name" name="name" class="form-control" maxlength="255" value="<?php echo e($product['name']); ?>" required<?php echo field_attributes($errors, 'name'); ?>>
                <?php echo field_error($errors, 'name'); ?>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="price">Price ($)</label>
                    <input type="number" id="price" step="0.01" min="0" name="price" class="form-control" value="<?php echo e($product['price']); ?>" required<?php echo field_attributes($errors, 'price'); ?>>
                    <?php echo field_error($errors, 'price'); ?>
                </div>
                <div class="form-group">
                    <label for="stock">Stock Quantity</label>
                    <input type="number" id="stock" min="0" name="stock" class="form-control" value="<?php echo e($product['stock']); ?>" required<?php echo field_attributes($errors, 'stock'); ?>>
                    <?php echo field_error($errors, 'stock'); ?>
                </div>
            </div>

            <div class="form-group">
                <label for="category_id">Category</label>
                <select id="category_id" name="category_id" class="form-control" required<?php echo field_attributes($errors, 'category_id'); ?>>
                    <option value="">Select Category</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo (int)$cat['id']; ?>"<?php if ((int)$cat['id'] === (int)$product['category_id']) echo ' selected'; ?>><?php echo e($cat['name']); ?></option>
                    <?php endforeach; ?>
                </select>
                <?php echo field_error($errors, 'category_id'); ?>
            </div>

            <div class="form-group">
                <label for="image">Product Image (optional)</label>
                <input type="file" id="image" name="image" class="form-control" accept="image/jpeg,image/png,image/webp,image/gif"<?php echo field_attributes($errors, 'image', 'image-hint'); ?>>
                <p class="field-hint" id="image-hint">JPG, PNG, WebP or GIF, up to 3 MB. Only use images you are allowed to use.</p>
                <?php echo field_error($errors, 'image'); ?>
            </div>

            <div class="form-group">
                <label for="description">Description (optional)</label>
                <textarea id="description" name="description" class="form-control" rows="5"<?php echo field_attributes($errors, 'description'); ?>><?php echo e($product['description']); ?></textarea>
                <?php echo field_error($errors, 'description'); ?>
            </div>

            <button type="submit" name="add" class="btn btn-primary"><i aria-hidden="true" class="fas fa-save"></i> Save Product</button>
        </form>
    </div>
<?php require '../includes/admin_footer.php'; ?>
