<?php
declare(strict_types=1);
require __DIR__ . '/../src/bootstrap.php';

if (!setup_done()) {
    redirect('setup.php');
}
redirect(auth()->check() ? 'dashboard.php' : 'login.php');
