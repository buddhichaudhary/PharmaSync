<?php
declare(strict_types=1);
require __DIR__ . '/../src/bootstrap.php';

$user = require_login();
$role = $user['role'];

// [icon, title, description, link or null (null = coming soon), colour, roles that see it]
$tiles = [
    ['bi-people',           'Users',                 'Add staff, assign roles, deactivate accounts.', 'users.php',      '',      ['admin']],
    ['bi-shop',             'Pharmacies',            'Manage branches and redistribution status.',    'pharmacies.php', '',      ['admin']],
    ['bi-capsule',          'Medicines & Suppliers', 'Catalogue, search and supplier records.',       null,             '',      ['admin', 'pharmacist']],
    ['bi-boxes',            'Inventory & Purchases', 'Stock levels, receipts and low-stock alerts.',  null,             '',      ['admin', 'pharmacist']],
    ['bi-receipt',          'Sales & Billing',       'Create sales and print invoices.',              null,             'green', ['admin', 'pharmacist', 'cashier']],
    ['bi-hourglass-split',  'Expiry Monitoring',     'Batches that are near or past expiry.',         null,             '',      ['admin', 'pharmacist']],
    ['bi-arrow-left-right', 'Stock Redistribution',  'Review transfer recommendations.',              null,             'green', ['admin', 'pharmacist']],
    ['bi-graph-up-arrow',   'Demand Forecasting',    'Seasonal stock-up suggestions.',                null,             'green', ['admin', 'pharmacist']],
];
$tiles = array_filter($tiles, static fn(array $t): bool => in_array($role, $t[5], true));

$title = 'Dashboard';
require __DIR__ . '/../src/views/header.php';
?>
<section class="hero hero-banner mb-4" style="min-height: 230px;">
    <div class="hero-text">
        <span class="role-chip"><i class="bi bi-shield-check me-1"></i><?= e(ucfirst($role)) ?></span>
        <h1 class="h2">Welcome back, <?= e($user['full_name']) ?></h1>
        <p>Everything you need to run your pharmacy, in one place.</p>
    </div>
</section>

<div class="row g-4">
    <?php foreach ($tiles as [$icon, $name, $desc, $link, $color]): ?>
        <div class="col-sm-6 col-lg-4">
            <?php if ($link !== null): ?>
                <a class="tile <?= e($color) ?>" href="<?= e(url($link)) ?>">
            <?php else: ?>
                <div class="tile soon <?= e($color) ?>">
                    <span class="soon-badge">Coming soon</span>
            <?php endif; ?>
                    <div class="tile-icon"><i class="bi <?= e($icon) ?>"></i></div>
                    <h3><?= e($name) ?></h3>
                    <p><?= e($desc) ?></p>
            <?= $link !== null ? '</a>' : '</div>' ?>
        </div>
    <?php endforeach; ?>
</div>
<?php require __DIR__ . '/../src/views/footer.php'; ?>
