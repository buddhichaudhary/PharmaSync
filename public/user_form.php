<?php
declare(strict_types=1);
require __DIR__ . '/../src/bootstrap.php';

use PharmaSync\PharmacyRepository;
use PharmaSync\UserRepository;

require_role('admin');

$pharmacies = (new PharmacyRepository(db()))->allActive();
$id = isset($_GET['id']) ? (int)$_GET['id'] : null;
$existing = $id !== null ? users()->findById($id) : null;
if ($id !== null && $existing === null) {
    http_response_code(404);
    exit('User not found.');
}

$errors = [];
$form = $existing ?? ['username' => '', 'full_name' => '', 'role' => 'cashier', 'pharmacy_id' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $form = [
        'username'    => trim((string)($_POST['username'] ?? '')),
        'full_name'   => trim((string)($_POST['full_name'] ?? '')),
        'role'        => (string)($_POST['role'] ?? ''),
        'pharmacy_id' => $_POST['pharmacy_id'] ?? '',
        'password'    => (string)($_POST['password'] ?? ''),
    ];
    $errors = users()->validate($form, $id);

    if (!$errors) {
        if ($id === null) {
            users()->create($form);
            flash('User created.');
        } else {
            users()->update($id, $form);
            flash('User updated.');
        }
        redirect('users.php');
    }
}

$title = $id === null ? 'Add user' : 'Edit user';
require __DIR__ . '/../src/views/header.php';
?>
<h1 class="h3 mb-3"><?= e($title) ?></h1>
<?php if ($errors): ?>
    <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $m): ?><li><?= e($m) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>
<form method="post" class="card card-body shadow-sm" style="max-width: 560px" novalidate>
    <?= \PharmaSync\Csrf::field() ?>
    <div class="mb-3">
        <label class="form-label" for="username">Username</label>
        <input class="form-control" id="username" name="username" value="<?= e($form['username']) ?>" required>
    </div>
    <div class="mb-3">
        <label class="form-label" for="full_name">Full name</label>
        <input class="form-control" id="full_name" name="full_name" value="<?= e($form['full_name']) ?>" required>
    </div>
    <div class="mb-3">
        <label class="form-label" for="role">Role</label>
        <select class="form-select" id="role" name="role">
            <?php foreach (UserRepository::ROLES as $r): ?>
                <option value="<?= e($r) ?>" <?= $form['role'] === $r ? 'selected' : '' ?>><?= e(ucfirst($r)) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="mb-3">
        <label class="form-label" for="pharmacy_id">Pharmacy <small class="text-muted">(not needed for Admin)</small></label>
        <select class="form-select" id="pharmacy_id" name="pharmacy_id">
            <option value="">-- none --</option>
            <?php foreach ($pharmacies as $p): ?>
                <option value="<?= (int)$p['pharmacy_id'] ?>" <?= (string)$form['pharmacy_id'] === (string)$p['pharmacy_id'] ? 'selected' : '' ?>><?= e($p['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="mb-3">
        <label class="form-label" for="password">Password <?= $id !== null ? '<small class="text-muted">(leave empty to keep the current one)</small>' : '' ?></label>
        <input class="form-control" id="password" type="password" name="password" autocomplete="new-password">
        <div class="form-text">At least 8 characters.</div>
    </div>
    <div>
        <button class="btn btn-primary" type="submit">Save</button>
        <a class="btn btn-link" href="<?= e(url('users.php')) ?>">Cancel</a>
    </div>
</form>
<?php require __DIR__ . '/../src/views/footer.php'; ?>
