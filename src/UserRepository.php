<?php
declare(strict_types=1);

namespace PharmaSync;

use PDO;

/** All database access for the users table (prepared statements only). */
final class UserRepository
{
    public const ROLES = ['admin', 'pharmacist', 'cashier'];

    public function __construct(private PDO $pdo)
    {
    }

    public function findByUsername(string $username): ?array
    {
        $st = $this->pdo->prepare('SELECT * FROM users WHERE username = :u');
        $st->execute([':u' => $username]);
        return $st->fetch() ?: null;
    }

    public function findById(int $id): ?array
    {
        $st = $this->pdo->prepare('SELECT * FROM users WHERE user_id = :id');
        $st->execute([':id' => $id]);
        return $st->fetch() ?: null;
    }

    public function all(): array
    {
        return $this->pdo->query(
            'SELECT u.user_id, u.username, u.full_name, u.role, u.status, u.pharmacy_id, p.name AS pharmacy_name
               FROM users u LEFT JOIN pharmacies p ON p.pharmacy_id = u.pharmacy_id
              ORDER BY u.username'
        )->fetchAll();
    }

    /**
     * Validate the fields of a user form. Returns a list of error messages (empty = valid).
     * $existingId is the user being edited (null when creating).
     */
    public function validate(array $in, ?int $existingId = null): array
    {
        $errors = [];
        $username = trim((string)($in['username'] ?? ''));
        $fullName = trim((string)($in['full_name'] ?? ''));
        $role     = (string)($in['role'] ?? '');
        $password = (string)($in['password'] ?? '');

        if ($username === '' || !preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $username)) {
            $errors[] = 'Username must be 3-50 characters: letters, numbers, dot, dash or underscore.';
        } else {
            $other = $this->findByUsername($username);
            if ($other !== null && (int)$other['user_id'] !== (int)$existingId) {
                $errors[] = 'This username is already taken.';
            }
        }
        if ($fullName === '' || mb_strlen($fullName) > 100) {
            $errors[] = 'Full name is required (max 100 characters).';
        }
        if (!in_array($role, self::ROLES, true)) {
            $errors[] = 'Choose a valid role.';
        }
        if ($role !== 'admin' && empty($in['pharmacy_id'])) {
            $errors[] = 'Pharmacist and Cashier must be assigned to a pharmacy.';
        }
        if ($existingId === null && strlen($password) < 8) {
            $errors[] = 'Password must be at least 8 characters.';
        }
        if ($existingId !== null && $password !== '' && strlen($password) < 8) {
            $errors[] = 'New password must be at least 8 characters.';
        }
        return $errors;
    }

    public function create(array $in): int
    {
        $st = $this->pdo->prepare(
            'INSERT INTO users (pharmacy_id, username, password_hash, full_name, role, status)
             VALUES (:ph, :u, :h, :n, :r, :s)'
        );
        $st->execute([
            ':ph' => $this->pharmacyFor($in),
            ':u'  => trim((string)$in['username']),
            ':h'  => password_hash((string)$in['password'], PASSWORD_DEFAULT),
            ':n'  => trim((string)$in['full_name']),
            ':r'  => (string)$in['role'],
            ':s'  => 'active',
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    public function update(int $id, array $in): void
    {
        $st = $this->pdo->prepare(
            'UPDATE users SET pharmacy_id = :ph, username = :u, full_name = :n, role = :r WHERE user_id = :id'
        );
        $st->execute([
            ':ph' => $this->pharmacyFor($in),
            ':u'  => trim((string)$in['username']),
            ':n'  => trim((string)$in['full_name']),
            ':r'  => (string)$in['role'],
            ':id' => $id,
        ]);
        if ((string)($in['password'] ?? '') !== '') {
            $this->pdo->prepare('UPDATE users SET password_hash = :h WHERE user_id = :id')
                ->execute([':h' => password_hash((string)$in['password'], PASSWORD_DEFAULT), ':id' => $id]);
        }
    }

    /** Users are deactivated, never deleted (BR-01). */
    public function setStatus(int $id, string $status): void
    {
        if (!in_array($status, ['active', 'inactive'], true)) {
            throw new \InvalidArgumentException('Invalid status');
        }
        $this->pdo->prepare('UPDATE users SET status = :s WHERE user_id = :id')
            ->execute([':s' => $status, ':id' => $id]);
    }

    public function countActiveAdmins(): int
    {
        return (int)$this->pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin' AND status = 'active'")->fetchColumn();
    }

    private function pharmacyFor(array $in): ?int
    {
        return (($in['role'] ?? '') === 'admin' || empty($in['pharmacy_id'])) ? null : (int)$in['pharmacy_id'];
    }
}
