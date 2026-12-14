<?php
declare(strict_types=1);

namespace PharmaSync;

/**
 * Login, logout, session timeout and role checks (FR-01, FR-03).
 * Pure helpers (isExpired, roleAllowed) are static so they can be unit-tested without a session.
 */
final class Auth
{
    public function __construct(private UserRepository $users, private int $lifetime = 1800)
    {
    }

    /** Returns true and starts a logged-in session when the credentials are valid and the user is active. */
    public function attempt(string $username, string $password): bool
    {
        $user = $this->users->findByUsername(trim($username));

        // Always run one password_verify so a wrong username takes about as long as a wrong password.
        $hash = $user['password_hash'] ?? password_hash('dummy-password', PASSWORD_DEFAULT);
        $ok   = password_verify($password, $hash);

        if ($user === null || !$ok || $user['status'] !== 'active') {
            return false;
        }

        session_regenerate_id(true);   // stop session fixation
        $_SESSION['user'] = [
            'id'          => (int)$user['user_id'],
            'username'    => $user['username'],
            'full_name'   => $user['full_name'],
            'role'        => $user['role'],
            'pharmacy_id' => $user['pharmacy_id'] !== null ? (int)$user['pharmacy_id'] : null,
        ];
        $_SESSION['last_activity'] = time();

        // Upgrade the hash if PHP's default algorithm or cost changed since it was stored.
        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            $this->users->update((int)$user['user_id'], [
                'username' => $user['username'], 'full_name' => $user['full_name'],
                'role' => $user['role'], 'pharmacy_id' => $user['pharmacy_id'], 'password' => $password,
            ]);
        }
        return true;
    }

    /** True when someone is logged in and the session has not timed out. Refreshes the activity time. */
    public function check(): bool
    {
        if (empty($_SESSION['user'])) {
            return false;
        }
        if (self::isExpired((int)($_SESSION['last_activity'] ?? 0), time(), $this->lifetime)) {
            $this->logout();
            return false;
        }
        $_SESSION['last_activity'] = time();

        // The account may have been deactivated or changed since login.
        $fresh = $this->users->findById((int)$_SESSION['user']['id']);
        if ($fresh === null || $fresh['status'] !== 'active') {
            $this->logout();
            return false;
        }
        $_SESSION['user']['role']        = $fresh['role'];
        $_SESSION['user']['pharmacy_id'] = $fresh['pharmacy_id'] !== null ? (int)$fresh['pharmacy_id'] : null;
        return true;
    }

    public function user(): ?array
    {
        return $_SESSION['user'] ?? null;
    }

    public function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }

    public static function isExpired(int $lastActivity, int $now, int $lifetime): bool
    {
        return ($now - $lastActivity) > $lifetime;
    }

    /** @param string[] $allowed */
    public static function roleAllowed(?string $role, array $allowed): bool
    {
        return $role !== null && in_array($role, $allowed, true);
    }

    /** Admin sees every pharmacy; other roles only their own (BR-09). */
    public static function canAccessPharmacy(array $user, int $pharmacyId): bool
    {
        return $user['role'] === 'admin' || (int)($user['pharmacy_id'] ?? 0) === $pharmacyId;
    }
}
