<?php

declare(strict_types=1);

namespace App\Repository;

use PDO;

final class ExpenseRepository
{
    public function __construct(private readonly PDO $pdo) {}

    /** @return array<int, array<string, mixed>> */
    public function listByCompany(int $companyId, ?int $employeeId = null, string $from = '', string $to = ''): array
    {
        $sql = 'SELECT x.*, e.full_name AS employee_name
                FROM expenses x
                JOIN employees e ON e.id = x.employee_id AND e.company_id = x.company_id
                WHERE x.company_id = ?';
        $params = [$companyId];

        if ($employeeId !== null) {
            $sql .= ' AND x.employee_id = ?';
            $params[] = $employeeId;
        }
        if ($from !== '') {
            $sql .= ' AND x.expense_date >= ?';
            $params[] = $from;
        }
        if ($to !== '') {
            $sql .= ' AND x.expense_date <= ?';
            $params[] = $to;
        }
        $sql .= ' ORDER BY x.expense_date DESC, x.id DESC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function create(int $companyId, int $employeeId, array $data): void
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO expenses (company_id, employee_id, expense_kind, category, expense_date, description, distance_km, km_rate, amount, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')"
        );
        $stmt->execute([
            $companyId,
            $employeeId,
            $data['expense_kind'],
            $data['category'],
            $data['expense_date'],
            $data['description'],
            $data['distance_km'],
            $data['km_rate'],
            $data['amount'],
        ]);
    }

    public function updateStatus(int $companyId, int $expenseId, string $status, int $approverId): void
    {
        if (!in_array($status, ['approved', 'rejected', 'paid'], true)) {
            return;
        }
        $stmt = $this->pdo->prepare(
            'UPDATE expenses SET status = ?, approved_by_user_id = ? WHERE id = ? AND company_id = ?'
        );
        $stmt->execute([$status, $approverId, $expenseId, $companyId]);
    }
}
