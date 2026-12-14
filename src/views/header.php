<?php
/**
 * Shared page header.
 * Optional variables a page can set before including this file:
 *   $title      page title
 *   $bodyClass  default 'app-bg' (themed page); the login/setup pages use 'login-page'
 *   $mainClass  default 'container pb-5'; the login/setup pages use a full-width wrapper
 */
$u = $_SESSION['user'] ?? null;   // no database call here, so the setup page works before the DB exists
$flash = flash();
$bodyClass = $bodyClass ?? 'app-bg';
$mainClass = $mainClass ?? 'container pb-5';
$current = basename($_SERVER['SCRIPT_NAME'] ?? '');
$navActive = static fn(string ...$pages): string => in_array($current, $pages, true) ? ' active' : '';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'PharmaSync') ?> - PharmaSync</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= e(url('assets/css/theme.css')) ?>" rel="stylesheet">
</head>
<body class="<?= e($bodyClass) ?>">
<?php if ($u): ?>
<nav class="navbar navbar-expand-md navbar-dark ps-navbar mb-4">
    <div class="container">
        <a class="navbar-brand" href="<?= e(url('dashboard.php')) ?>">
            <span class="brand-mark"><i class="bi bi-capsule-pill"></i></span> PharmaSync
        </a>
        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#nav" aria-label="Menu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="nav">
            <ul class="navbar-nav me-auto ms-md-3 gap-md-1">
                <li class="nav-item"><a class="nav-link<?= $navActive('dashboard.php') ?>" href="<?= e(url('dashboard.php')) ?>"><i class="bi bi-grid-1x2 me-1"></i>Dashboard</a></li>
                <?php if ($u['role'] === 'admin'): ?>
                    <li class="nav-item"><a class="nav-link<?= $navActive('users.php', 'user_form.php') ?>" href="<?= e(url('users.php')) ?>"><i class="bi bi-people me-1"></i>Users</a></li>
                    <li class="nav-item"><a class="nav-link<?= $navActive('pharmacies.php', 'pharmacy_form.php') ?>" href="<?= e(url('pharmacies.php')) ?>"><i class="bi bi-shop me-1"></i>Pharmacies</a></li>
                <?php endif; ?>
            </ul>
            <span class="user-pill me-md-3 my-2 my-md-0 d-inline-block"><i class="bi bi-person-circle me-1"></i><?= e($u['full_name']) ?> &middot; <?= e(ucfirst($u['role'])) ?></span>
            <form method="post" action="<?= e(url('logout.php')) ?>" class="d-inline">
                <?= \PharmaSync\Csrf::field() ?>
                <button class="btn btn-light btn-sm" type="submit"><i class="bi bi-box-arrow-right me-1"></i>Log out</button>
            </form>
        </div>
    </div>
</nav>
<?php endif; ?>
<main class="<?= e($mainClass) ?>">
<?php if ($flash): ?>
    <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show" role="alert">
        <?= e($flash['message']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>
