<?php
declare(strict_types=1);
require __DIR__ . '/../src/bootstrap.php';

use PharmaSync\PharmacyRepository;

require_role('admin');

$list = (new PharmacyRepository(db()))->all();

$title = 'Pharmacies';
require __DIR__ . '/../src/views/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Pharmacies</h1>
    <a class="btn btn-primary" href="<?= e(url('pharmacy_form.php')) ?>">Add pharmacy</a>
</div>
<div class="table-responsive">
<table class="table table-striped bg-white align-middle">
    <thead><tr><th>Name</th><th>Address</th><th>Phone</th><th>Status</th><th>In redistribution</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($list as $p): ?>
        <tr>
            <td><?= e($p['name']) ?></td>
            <td><?= e($p['address']) ?></td>
            <td><?= e($p['phone']) ?></td>
            <td><span class="badge bg-<?= $p['is_active'] ? 'success' : 'secondary' ?>"><?= $p['is_active'] ? 'active' : 'inactive' ?></span></td>
            <td><?= $p['in_redistribution'] ? 'Yes' : 'No' ?></td>
            <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="<?= e(url('pharmacy_form.php?id=' . (int)$p['pharmacy_id'])) ?>">Edit</a></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php require __DIR__ . '/../src/views/footer.php'; ?>
