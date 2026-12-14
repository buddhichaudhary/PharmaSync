<?php
declare(strict_types=1);

use PharmaSync\Auth;
use PharmaSync\Database;
use PharmaSync\UserRepository;

// Load classes from src/ (namespace PharmaSync\) without needing Composer at runtime.
spl_autoload_register(function (string $class): void {
    $prefix = 'PharmaSync\\';
    if (strncmp($class, $prefix, strlen($prefix)) === 0) {
        $file = __DIR__ . '/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
        if (is_file($file)) {
            require $file;
        }
    }
});

$GLOBALS['config'] = require __DIR__ . '/../config/config.php';

// Secure session cookie: HttpOnly + SameSite (+ Secure when served over HTTPS).
$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'secure'   => $https,
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');

/** Escape text for HTML output (stops XSS). */
function e(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function url(string $path = ''): string
{
    return rtrim($GLOBALS['config']['base_url'], '/') . '/' . ltrim($path, '/');
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

function db(): PDO
{
    return Database::connection($GLOBALS['config']['db']);
}

function users(): UserRepository
{
    static $repo = null;
    return $repo ??= new UserRepository(db());
}

function auth(): Auth
{
    static $auth = null;
    return $auth ??= new Auth(users(), (int)$GLOBALS['config']['session_lifetime']);
}

/** True when the database exists and at least one user (the Admin) has been created. */
function setup_done(): bool
{
    try {
        return (int)db()->query('SELECT COUNT(*) FROM users')->fetchColumn() > 0;
    } catch (PDOException) {
        return false;
    }
}

function flash(?string $message = null, string $type = 'success'): ?array
{
    if ($message !== null) {
        $_SESSION['flash'] = ['message' => $message, 'type' => $type];
        return null;
    }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

/** Send the visitor to the login page unless they are logged in. */
function require_login(): array
{
    if (!auth()->check()) {
        redirect('login.php');
    }
    return auth()->user();
}

/** Allow only the listed roles; everyone else gets 403. */
function require_role(string ...$roles): array
{
    $user = require_login();
    if (!Auth::roleAllowed($user['role'], $roles)) {
        http_response_code(403);
        exit('403 Forbidden: your role cannot open this page.');
    }
    return $user;
}

/** Stop a POST request that has no valid CSRF token. */
function require_csrf(): void
{
    if (!\PharmaSync\Csrf::verify($_POST['csrf'] ?? null)) {
        http_response_code(400);
        exit('Invalid or missing security token. Go back, reload the page and try again.');
    }
}
