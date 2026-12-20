<?php
require_once '../config/database.php';
require_once '../includes/auth_check.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_category'])) {
        $name = trim(input($_POST, 'name'));
        $description = trim(input($_POST, 'description'));
        $errors = [];
        if ($name === '' || mb_strlen($name) > 100) {
            $errors['name'] = 'Please enter a name (up to 100 characters).';
        }
        if (mb_strlen($description) > 5000) {
            $errors['description'] = 'The description can have up to 5000 characters.';
        }
        if ($errors) {
            remember_form('category', $errors, ['name' => $name, 'description' => $description]);
        } else {
            db_run('INSERT INTO categories (name, description) VALUES (?, ?)', [$name, $description]);
            flash('success', 'Category added.');
        }
    } elseif (isset($_POST['delete_category'])) {
        db_run('DELETE FROM categories WHERE id = ?', [(int)input_int($_POST, 'id')]);
        flash('success', 'Category deleted.');
    }
    redirect('categories.php');
}

[$errors, $typed] = recall_form('category');
$categories = db_all('SELECT * FROM categories ORDER BY name');

$page_title = 'Manage Categories';
$active = 'categories';
require '../includes/admin_header.php';
?>
            <h1>Manage Categories</h1>

            <div class="admin-split">
                <div>
                    <div class="card">
                        <h2>Add New Category</h2>
                        <?php echo error_summary($errors); ?>
                        <form action="categories.php" method="POST">
                            <?php echo csrf_field(); ?>
                            <div class="form-group">
                                <label for="name">Name</label>
                                <input type="text" id="name" name="name" class="form-control" maxlength="100" value="<?php echo e($typed['name'] ?? ''); ?>" required<?php echo field_attributes($errors, 'name'); ?>>
                                <?php echo field_error($errors, 'name'); ?>
                            </div>
                            <div class="form-group">
                                <label for="description">Description (optional)</label>
                                <textarea id="description" name="description" class="form-control" rows="3"<?php echo field_attributes($errors, 'description'); ?>><?php echo e($typed['description'] ?? ''); ?></textarea>
                                <?php echo field_error($errors, 'description'); ?>
                            </div>
                            <button type="submit" name="add_category" class="btn btn-primary">Add Category</button>
                        </form>
                    </div>
                </div>

                <div>
                    <?php if (!$categories): ?>
                        <?php echo empty_state('fa-tags', 'No categories yet', 'Products need a category, so add one first.', '#name', 'Add a category'); ?>
                    <?php else: ?>
                    <div class="table-responsive" tabindex="0" role="region" aria-label="Categories">
                        <table>
                            <thead>
                                <tr>
                                    <th scope="col">ID</th>
                                    <th scope="col">Name</th>
                                    <th scope="col">Description</th>
                                    <th scope="col">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($categories as $row): ?>
                                <tr>
                                    <td><?php echo (int)$row['id']; ?></td>
                                    <td><strong><?php echo e($row['name']); ?></strong></td>
                                    <td><?php echo e($row['description']); ?></td>
                                    <td>
                                        <form action="categories.php" method="POST" onsubmit="return confirm('Delete category? Products in this category will be uncategorized.');">
                                            <?php echo csrf_field(); ?>
                                            <input type="hidden" name="id" value="<?php echo (int)$row['id']; ?>">
                                            <button type="submit" name="delete_category" class="btn btn-danger btn-sm">Delete<span class="visually-hidden"> <?php echo e($row['name']); ?></span></button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
<?php require '../includes/admin_footer.php'; ?>
