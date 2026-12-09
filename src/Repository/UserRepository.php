<?php

declare(strict_types=1);

namespace App\Repository;

use PDO;

final class UserRepository
{
    public function __construct(private readonly PDO $pdo) {}

    public function countAll(): int
    {
        return (int) $this->pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    }

    public function createPlatformOwner(string $name, string $email, string $password): int
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO users (company_id, name, email, password_hash, role, can_sell_companies, is_active)
             VALUES (NULL, ?, ?, ?, 'platform_owner', 1, 1)
             RETURNING id"
        );
        $stmt->execute([$name, strtolower(trim($email)), password_hash($password, PASSWORD_DEFAULT)]);
        return (int) $stmt->fetchColumn();
    }

    public function findByEmail(string $email): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([strtolower(trim($email))]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function recordFailedAttempt(int $userId, int $maxAttempts, int $lockMinutes): void
    {
        $stmt = $this->pdo->prepare(
            "UPDATE users
             SET failed_attempts = failed_attempts + 1,
                 locked_until = CASE
                     WHEN failed_attempts + 1 >= CAST(? AS INTEGER)
                     THEN NOW() + (CAST(? AS INTEGER) * INTERVAL '1 minute')
                     ELSE locked_until
                 END
             WHERE id = ?"
        );
        $stmt->execute([$maxAttempts, $lockMinutes, $userId]);
    }

    public function createVendor(string $name, string $email, string $password): int
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO users (company_id, name, email, password_hash, role, can_sell_companies, is_active)
             VALUES (NULL, ?, ?, ?, 'vendor', 1, 1)
             RETURNING id"
        );
        $stmt->execute([$name, strtolower(trim($email)), password_hash($password, PASSWORD_DEFAULT)]);
        return (int) $stmt->fetchColumn();
    }

    public function toggleVendorSalesPermission(int $userId, int $canSell, int $isActive): void
    {
        $stmt = $this->pdo->prepare(
            "UPDATE users SET can_sell_companies = ?, is_active = ? WHERE id = ? AND role = 'vendor'"
        );
        $stmt->execute([$canSell, $isActive, $userId]);
    }

    /** @return array<int, array<string, mixed>> */
    public function activeSessionsForUser(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM user_sessions WHERE user_id = ? ORDER BY id DESC LIMIT 10'
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }
}
