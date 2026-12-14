<?php
declare(strict_types=1);
require __DIR__ . '/../src/bootstrap.php';

if (!setup_done()) {
    redirect('setup.php');
}
if (auth()->check()) {
    redirect('dashboard.php');
}

$error = null;
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if (auth()->attempt($username, $password)) {
        redirect('dashboard.php');
    }
    // One general message: never reveal whether the username or the password was wrong.
    $error = 'Invalid username or password, or the account is inactive.';
}

$title = 'Log in';
$bodyClass = 'login-page';
$mainClass = 'container-fluid p-0';
require __DIR__ . '/../src/views/header.php';
?>
<div class="hero hero-login">
    <div class="card glass login-card">
        <div class="text-center">
            <div class="login-logo"><i class="bi bi-capsule-pill"></i></div>
            <h1 class="h3 login-title">PharmaSync</h1>
            <p class="login-sub">Smart pharmacy stock management</p>
        </div>
        <?php if ($error): ?><div class="alert alert-danger py-2"><i class="bi bi-exclamation-circle me-1"></i><?= e($error) ?></div><?php endif; ?>
        <form method="post" novalidate>
            <?= \PharmaSync\Csrf::field() ?>
            <div class="mb-3">
                <label class="form-label" for="username">Username</label>
                <div class="input-icon">
                    <i class="bi bi-person"></i>
                    <input class="form-control" id="username" name="username" value="<?= e($username) ?>" autocomplete="username" autofocus required>
                </div>
            </div>
            <div class="mb-4">
                <label class="form-label" for="password">Password</label>
                <div class="input-icon">
                    <i class="bi bi-lock"></i>
                    <input class="form-control" id="password" type="password" name="password" autocomplete="current-password" required>
                </div>
            </div>
            <button class="btn btn-primary w-100 py-2" type="submit">Log in <i class="bi bi-arrow-right ms-1"></i></button>
        </form>
    </div>
</div>
<?php require __DIR__ . '/../src/views/footer.php'; ?>
