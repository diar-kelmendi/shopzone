<?php
require_once '../config/database.php';
require_once '../includes/auth_check.php';
requireAdmin();

$is_post = $_SERVER['REQUEST_METHOD'] === 'POST';
$id = $is_post ? input_int($_POST, 'id') : input_int($_GET, 'update');
$saved = $id === null ? null : db_one('SELECT * FROM products WHERE id = ?', [$id]);
if (!$saved) {
    flash('danger', 'That product does not exist.');
    redirect('products.php');
}

$errors = [];
$product = $saved;

if ($is_post) {
    [$product, $errors] = read_product_form();
    $upload = null;
    if (!$errors && was_file_sent($_FILES['image'] ?? [])) {
        [$upload, $error] = save_uploaded_image($_FILES['image']);
        if ($error) {
            $errors['image'] = $error;
        }
    }
    if (!$errors) {
        $image = $upload ?? $saved['image'];
        try {
            db_run(
                'UPDATE products SET name = ?, description = ?, price = ?, category_id = ?, stock = ?, image = ? WHERE id = ?',
                [$product['name'], $product['description'], $product['price'], $product['category_id'], $product['stock'], $image, $id]
            );
        } catch (mysqli_sql_exception $e) {
            delete_upload($upload);
            throw $e;
        }
        if ($image !== $saved['image']) {
            delete_upload($saved['image']);
        }
        flash('success', 'Product updated successfully!');
        redirect('edit_product.php?update=' . $id);
    }
}

$categories = db_all('SELECT id, name FROM categories ORDER BY name');

$page_title = 'Edit Product';
require '../includes/admin_header.php';
?>
    <h1>Edit Product</h1>

    <?php echo error_summary($errors); ?>

    <div class="card">
        <form action="edit_product.php" method="POST" enctype="multipart/form-data">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="id" value="<?php echo (int)$id; ?>">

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
                <p class="field-label">Current Image</p>
                <img src="<?php echo e(get_image_url($saved['image'])); ?>" alt="Current image of <?php echo e($saved['name']); ?><?php $illustration = product_image_alt($saved['image']); if ($illustration !== '') echo ': ' . e(lcfirst($illustration)); ?>" class="thumb thumb-lg">
            </div>

            <div class="form-group">
                <label for="image">New Image (leave empty to keep the current one)</label>
                <input type="file" id="image" name="image" class="form-control" accept="image/jpeg,image/png,image/webp,image/gif"<?php echo field_attributes($errors, 'image', 'image-hint'); ?>>
                <p class="field-hint" id="image-hint">JPG, PNG, WebP or GIF, up to 3 MB. Only use images you are allowed to use.</p>
                <?php echo field_error($errors, 'image'); ?>
            </div>

            <div class="form-group">
                <label for="description">Description (optional)</label>
                <textarea id="description" name="description" class="form-control" rows="5"<?php echo field_attributes($errors, 'description'); ?>><?php echo e($product['description']); ?></textarea>
                <?php echo field_error($errors, 'description'); ?>
            </div>

            <button type="submit" name="update" class="btn btn-primary"><i aria-hidden="true" class="fas fa-save"></i> Update Product</button>
        </form>
    </div>
<?php require '../includes/admin_footer.php'; ?>
