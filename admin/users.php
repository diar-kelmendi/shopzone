<?php
require_once '../config/database.php';
require_once '../includes/auth_check.php';
requireAdmin();

$my_id = (int)current_user()['id'];
$first_admin_id = first_admin_id();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)input_int($_POST, 'id');
    if (isset($_POST['make_admin'])) {
        db_run("UPDATE users SET role = 'admin' WHERE id = ?", [$id]);
        flash('success', 'The user is an admin now.');
    } elseif (isset($_POST['remove_admin'])) {
        if ($id === $my_id) {
            flash('danger', 'You cannot remove your own admin role.');
        } elseif ($id === $first_admin_id) {
            flash('danger', 'The first admin cannot be removed.');
        } else {
            db_run("UPDATE users SET role = 'user' WHERE id = ?", [$id]);
            flash('success', 'The admin role was removed.');
        }
    }
    redirect('users.php');
}

$users = db_all('SELECT id, username, email, role, created_at FROM users ORDER BY created_at DESC, id DESC');

$page_title = 'Manage Users';
$active = 'users';
require '../includes/admin_header.php';
?>
            <h1>Manage Users</h1>

            <div class="table-responsive" tabindex="0" role="region" aria-label="Users">
                <table>
                    <thead>
                        <tr>
                            <th scope="col">ID</th>
                            <th scope="col">Username</th>
                            <th scope="col">Email</th>
                            <th scope="col">Role</th>
                            <th scope="col">Registered At</th>
                            <th scope="col">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                        <tr>
                            <td><?php echo (int)$user['id']; ?></td>
                            <td><strong><?php echo e($user['username']); ?></strong></td>
                            <td><span class="text-muted"><?php echo e($user['email']); ?></span></td>
                            <td><?php echo role_badge($user['role']); ?></td>
                            <td class="nowrap"><?php echo date('M j, Y', strtotime($user['created_at'])); ?></td>
                            <td>
                                <?php if ($user['role'] === 'user'): ?>
                                    <form action="users.php" method="POST" onsubmit="return confirm('Make this user an admin?');">
                                        <?php echo csrf_field(); ?>
                                        <input type="hidden" name="id" value="<?php echo (int)$user['id']; ?>">
                                        <button type="submit" name="make_admin" class="btn btn-outline btn-sm">Make Admin<span class="visually-hidden">: <?php echo e($user['username']); ?></span></button>
                                    </form>
                                <?php elseif ((int)$user['id'] !== $my_id && (int)$user['id'] !== $first_admin_id): ?>
                                    <form action="users.php" method="POST" onsubmit="return confirm('Remove the admin role from this user?');">
                                        <?php echo csrf_field(); ?>
                                        <input type="hidden" name="id" value="<?php echo (int)$user['id']; ?>">
                                        <button type="submit" name="remove_admin" class="btn btn-danger btn-sm">Remove Admin<span class="visually-hidden">: <?php echo e($user['username']); ?></span></button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
<?php require '../includes/admin_footer.php'; ?>
