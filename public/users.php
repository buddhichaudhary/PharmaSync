<?php
declare(strict_types=1);
require __DIR__ . '/../src/bootstrap.php';

$me = require_role('admin');

// Activate / deactivate (BR-01: users are never deleted).
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $id     = (int)($_POST['user_id'] ?? 0);
    $action = (string)($_POST['action'] ?? '');
    $target = users()->findById($id);

    if ($target === null) {
        flash('User not found.', 'danger');
    } elseif ($id === $me['id']) {
        flash('You cannot deactivate your own account.', 'danger');
    } elseif ($action === 'deactivate') {
        if ($target['role'] === 'admin' && users()->countActiveAdmins() <= 1) {
            flash('There must be at least one active Admin.', 'danger');
        } else {
            users()->setStatus($id, 'inactive');
            flash('User deactivated.');
        }
    } elseif ($action === 'activate') {
        users()->setStatus($id, 'active');
        flash('User activated.');
    }
    redirect('users.php');
}

$list = users()->all();

$title = 'Users';
require __DIR__ . '/../src/views/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Users</h1>
    <a class="btn btn-primary" href="<?= e(url('user_form.php')) ?>">Add user</a>
</div>
<div class="table-responsive">
<table class="table table-striped bg-white align-middle">
    <thead><tr><th>Username</th><th>Full name</th><th>Role</th><th>Pharmacy</th><th>Status</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($list as $row): ?>
        <tr>
            <td><?= e($row['username']) ?></td>
            <td><?= e($row['full_name']) ?></td>
            <td><?= e(ucfirst($row['role'])) ?></td>
            <td><?= e($row['pharmacy_name'] ?? 'All pharmacies') ?></td>
            <td><span class="badge bg-<?= $row['status'] === 'active' ? 'success' : 'secondary' ?>"><?= e($row['status']) ?></span></td>
            <td class="text-end">
                <a class="btn btn-sm btn-outline-primary" href="<?= e(url('user_form.php?id=' . (int)$row['user_id'])) ?>">Edit</a>
                <?php if ((int)$row['user_id'] !== $me['id']): ?>
                <form method="post" class="d-inline">
                    <?= \PharmaSync\Csrf::field() ?>
                    <input type="hidden" name="user_id" value="<?= (int)$row['user_id'] ?>">
                    <?php if ($row['status'] === 'active'): ?>
                        <button class="btn btn-sm btn-outline-danger" name="action" value="deactivate" type="submit">Deactivate</button>
                    <?php else: ?>
                        <button class="btn btn-sm btn-outline-success" name="action" value="activate" type="submit">Activate</button>
                    <?php endif; ?>
                </form>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php require __DIR__ . '/../src/views/footer.php'; ?>
