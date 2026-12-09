<?php

declare(strict_types=1);

namespace App\Repository;

use PDO;

final class AuditRepository
{
    public function __construct(private readonly PDO $pdo) {}

    public function log(?int $companyId, ?int $userId, string $eventType, string $description): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO audit_logs (company_id, user_id, event_type, description, ip_address) VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([$companyId, $userId, $eventType, substr($description, 0, 255), client_ip()]);
    }

    /** @return array<int, array<string, mixed>> */
    public function recentForCompany(int $companyId, int $limit = 30): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT a.*, u.email AS user_email
             FROM audit_logs a
             LEFT JOIN users u ON u.id = a.user_id
             WHERE a.company_id = ?
             ORDER BY a.id DESC LIMIT ?'
        );
        $stmt->bindValue(1, $companyId, PDO::PARAM_INT);
        $stmt->bindValue(2, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
