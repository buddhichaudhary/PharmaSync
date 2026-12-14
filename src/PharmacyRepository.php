<?php
declare(strict_types=1);

namespace PharmaSync;

use PDO;

/** All database access for the pharmacies table (FR-04). */
final class PharmacyRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    public function all(): array
    {
        return $this->pdo->query('SELECT * FROM pharmacies ORDER BY name')->fetchAll();
    }

    public function allActive(): array
    {
        return $this->pdo->query('SELECT * FROM pharmacies WHERE is_active = 1 ORDER BY name')->fetchAll();
    }

    public function find(int $id): ?array
    {
        $st = $this->pdo->prepare('SELECT * FROM pharmacies WHERE pharmacy_id = :id');
        $st->execute([':id' => $id]);
        return $st->fetch() ?: null;
    }

    public function validate(array $in): array
    {
        $errors = [];
        $name = trim((string)($in['name'] ?? ''));
        if ($name === '' || mb_strlen($name) > 100) {
            $errors[] = 'Pharmacy name is required (max 100 characters).';
        }
        if (mb_strlen((string)($in['address'] ?? '')) > 255) {
            $errors[] = 'Address is too long (max 255 characters).';
        }
        if (mb_strlen((string)($in['phone'] ?? '')) > 30) {
            $errors[] = 'Phone is too long (max 30 characters).';
        }
        return $errors;
    }

    public function create(array $in): int
    {
        $st = $this->pdo->prepare(
            'INSERT INTO pharmacies (name, address, phone, is_active, in_redistribution)
             VALUES (:n, :a, :p, :act, :red)'
        );
        $st->execute($this->params($in));
        return (int)$this->pdo->lastInsertId();
    }

    public function update(int $id, array $in): void
    {
        $st = $this->pdo->prepare(
            'UPDATE pharmacies SET name = :n, address = :a, phone = :p, is_active = :act,
                    in_redistribution = :red WHERE pharmacy_id = :id'
        );
        $st->execute($this->params($in) + [':id' => $id]);
    }

    private function params(array $in): array
    {
        return [
            ':n'   => trim((string)$in['name']),
            ':a'   => trim((string)($in['address'] ?? '')),
            ':p'   => trim((string)($in['phone'] ?? '')),
            ':act' => !empty($in['is_active']) ? 1 : 0,
            ':red' => !empty($in['in_redistribution']) ? 1 : 0,
        ];
    }
}
