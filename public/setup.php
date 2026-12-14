<?php
declare(strict_types=1);

/**
 * One-time installer: creates the database, the tables and the first Admin account.
 * It refuses to run again once an Admin exists, so it is safe to leave in place.
 */
require __DIR__ . '/../src/bootstrap.php';

use PharmaSync\UserRepository;

$cfg = $GLOBALS['config']['db'];
$errors = [];
$done = false;

/** Open a connection to the MySQL server (the database may not exist yet). */
function server_connection(array $cfg, bool $withDb): PDO
{
    $dsn = 'mysql:host=' . $cfg['host'] . ($withDb ? ';dbname=' . $cfg['name'] : '') . ';charset=' . $cfg['charset'];
    return new PDO($dsn, $cfg['user'], $cfg['pass'], [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
}

// Already installed? Then never run again.
if (setup_done()) {
    $alreadyDone = true;
} else {
    $alreadyDone = false;
}

$form = ['username' => 'admin', 'full_name' => '', 'pharmacy_name' => ''];

if (!$alreadyDone && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $form = [
        'username'      => trim((string)($_POST['username'] ?? '')),
        'full_name'     => trim((string)($_POST['full_name'] ?? '')),
        'pharmacy_name' => trim((string)($_POST['pharmacy_name'] ?? '')),
    ];
    $password = (string)($_POST['password'] ?? '');
    $input = [
        'username'  => $form['username'],
        'password'  => $password,
        'full_name' => $form['full_name'] !== '' ? $form['full_name'] : 'Administrator',
        'role'      => 'admin',
    ];

    try {
        $server = server_connection($cfg, false);
    } catch (PDOException $ex) {
        $server = null;
        $errors[] = 'Cannot connect to MySQL. Start MySQL in XAMPP and check config/config.php. (' . $ex->getMessage() . ')';
    }

    if ($server !== null) {
        // Create the database and tables from database/schema.sql.
        $sql = (string)file_get_contents(__DIR__ . '/../database/schema.sql');
        $sql = preg_replace('/^\s*--.*$/m', '', $sql);
        foreach (array_filter(array_map('trim', explode(';', $sql))) as $statement) {
            $server->exec($statement);
        }

        $pdo = server_connection($cfg, true);
        $repo = new UserRepository($pdo);
        $errors = $repo->validate($input);

        if (!$errors) {
            if ($form['pharmacy_name'] !== '') {
                $pdo->prepare('UPDATE pharmacies SET name = :n ORDER BY pharmacy_id LIMIT 1')
                    ->execute([':n' => $form['pharmacy_name']]);
            }
            $repo->create($input);
            $done = true;
        }
    }
}

$title = 'Setup';
$bodyClass = 'login-page';
$mainClass = 'container-fluid p-0';
require __DIR__ . '/../src/views/header.php';
?>
<div class="hero hero-login">
    <div class="card glass login-card" style="max-width:520px">
        <div>
            <div>
                <div class="text-center">
                    <div class="login-logo"><i class="bi bi-gear-wide-connected"></i></div>
                    <h1 class="h3 login-title">PharmaSync setup</h1>
                </div>

                <?php if ($alreadyDone): ?>
                    <div class="alert alert-info">PharmaSync is already set up.</div>
                    <a class="btn btn-primary" href="<?= e(url('login.php')) ?>">Go to login</a>

                <?php elseif ($done): ?>
                    <div class="alert alert-success">
                        Done. The database and tables are created, and the Admin account
                        <strong><?= e($form['username']) ?></strong> is ready.
                    </div>
                    <a class="btn btn-primary" href="<?= e(url('login.php')) ?>">Go to login</a>

                <?php else: ?>
                    <p class="text-muted">This creates the database, the tables and your Admin account. It runs only once.</p>
                    <?php if ($errors): ?>
                        <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $m): ?><li><?= e($m) ?></li><?php endforeach; ?></ul></div>
                    <?php endif; ?>
                    <form method="post" novalidate>
                        <?= \PharmaSync\Csrf::field() ?>
                        <div class="mb-3">
                            <label class="form-label" for="pharmacy_name">Pharmacy name <small class="text-muted">(optional, can be changed later)</small></label>
                            <input class="form-control" id="pharmacy_name" name="pharmacy_name" value="<?= e($form['pharmacy_name']) ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="full_name">Your full name</label>
                            <input class="form-control" id="full_name" name="full_name" value="<?= e($form['full_name']) ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="username">Admin username</label>
                            <input class="form-control" id="username" name="username" value="<?= e($form['username']) ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="password">Admin password</label>
                            <input class="form-control" id="password" type="password" name="password" autocomplete="new-password" required>
                            <div class="form-text">At least 8 characters.</div>
                        </div>
                        <button class="btn btn-primary" type="submit">Set up PharmaSync</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/../src/views/footer.php'; ?>
