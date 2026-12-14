<?php
declare(strict_types=1);
require __DIR__ . '/../src/bootstrap.php';

// Logout is a POST with a CSRF token, so another site cannot log a user out by embedding a link.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    auth()->logout();
    session_start();
    flash('You have been logged out.', 'info');
}
redirect('login.php');
