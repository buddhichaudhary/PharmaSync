<?php
declare(strict_types=1);
require __DIR__ . '/../src/bootstrap.php';

use PharmaSync\PharmacyRepository;

require_role('admin');

$repo = new PharmacyRepository(db());
$id = isset($_GET['id']) ? (int)$_GET['id'] : null;
$existing = $id !== null ? $repo->find($id) : null;
if ($id !== null && $existing === null) {
    http_response_code(404);
    exit('Pharmacy not found.');
}

$errors = [];
$form = $existing ?? ['name' => '', 'address' => '', 'phone' => '', 'is_active' => 1, 'in_redistribution' => 1];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $form = [
        'name'              => trim((string)($_POST['name'] ?? '')),
        'address'           => trim((string)($_POST['address'] ?? '')),
        'phone'             => trim((string)($_POST['phone'] ?? '')),
        'is_active'         => isset($_POST['is_active']) ? 1 : 0,
        'in_redistribution' => isset($_POST['in_redistribution']) ? 1 : 0,
    ];
    $errors = $repo->validate($form);

    if (!$errors) {
        if ($id === null) {
            $repo->create($form);
            flash('Pharmacy added.');
        } else {
            $repo->update($id, $form);
            flash('Pharmacy updated.');
        }
        redirect('pharmacies.php');
    }
}

$title = $id === null ? 'Add pharmacy' : 'Edit pharmacy';
require __DIR__ . '/../src/views/header.php';
?>
<h1 class="h3 mb-3"><?= e($title) ?></h1>
<?php if ($errors): ?>
    <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $m): ?><li><?= e($m) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>
<form method="post" class="card card-body shadow-sm" style="max-width: 560px" novalidate>
    <?= \PharmaSync\Csrf::field() ?>
    <div class="mb-3">
        <label class="form-label" for="name">Pharmacy name</label>
        <input class="form-control" id="name" name="name" value="<?= e($form['name']) ?>" required>
    </div>
    <div class="mb-3">
        <label class="form-label" for="address">Address</label>
        <input class="form-control" id="address" name="address" value="<?= e($form['address']) ?>">
    </div>
    <div class="mb-3">
        <label class="form-label" for="phone">Phone</label>
        <input class="form-control" id="phone" name="phone" value="<?= e($form['phone']) ?>">
    </div>
    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" id="is_active" name="is_active" <?= !empty($form['is_active']) ? 'checked' : '' ?>>
        <label class="form-check-label" for="is_active">Active</label>
    </div>
    <div class="form-check mb-3">
        <input class="form-check-input" type="checkbox" id="in_redistribution" name="in_redistribution" <?= !empty($form['in_redistribution']) ? 'checked' : '' ?>>
        <label class="form-check-label" for="in_redistribution">Takes part in stock redistribution</label>
    </div>
    <div>
        <button class="btn btn-primary" type="submit">Save</button>
        <a class="btn btn-link" href="<?= e(url('pharmacies.php')) ?>">Cancel</a>
    </div>
</form>
<?php require __DIR__ . '/../src/views/footer.php'; ?>
