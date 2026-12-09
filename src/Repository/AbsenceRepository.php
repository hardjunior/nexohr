<?php

declare(strict_types=1);

namespace App\Repository;

use PDO;

final class AbsenceRepository
{
    public function __construct(private readonly PDO $pdo) {}

    /** @return array<int, array<string, mixed>> */
    public function listByCompany(int $companyId, string $search = '', string $typeId = ''): array
    {
        $sql = 'SELECT a.*, e.full_name AS employee_name, t.name AS type_name, t.is_paid
                FROM absences a
                JOIN employees e ON e.id = a.employee_id AND e.company_id = a.company_id
                JOIN absence_types t ON t.id = a.absence_type_id AND t.company_id = a.company_id
                WHERE a.company_id = ?';
        $params = [$companyId];

        if ($search !== '') {
            $sql .= ' AND e.full_name ILIKE ?';
            $params[] = '%' . $search . '%';
        }
        if ($typeId !== '') {
            $sql .= ' AND a.absence_type_id = ?';
            $params[] = (int) $typeId;
        }
        $sql .= ' ORDER BY a.start_date DESC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** @return array<int, array<string, mixed>> */
    public function listForEmployee(int $companyId, int $employeeId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT a.*, t.name AS type_name FROM absences a
             JOIN absence_types t ON t.id = a.absence_type_id
             WHERE a.company_id = ? AND a.employee_id = ? ORDER BY a.start_date DESC'
        );
        $stmt->execute([$companyId, $employeeId]);
        return $stmt->fetchAll();
    }

    public function create(int $companyId, int $employeeId, int $typeId, string $start, string $end, float $days, string $notes): void
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO absences (company_id, employee_id, absence_type_id, start_date, end_date, total_days, notes, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')"
        );
        $stmt->execute([$companyId, $employeeId, $typeId, $start, $end, $days, $notes ?: null]);
    }

    public function updateStatus(int $companyId, int $absenceId, string $status, int $approverUserId): void
    {
        if (!in_array($status, ['approved', 'rejected', 'cancelled'], true)) {
            return;
        }
        $stmt = $this->pdo->prepare(
            'UPDATE absences SET status = ?, approved_by_user_id = ? WHERE id = ? AND company_id = ?'
        );
        $stmt->execute([$status, $approverUserId, $absenceId, $companyId]);
    }

    /** @return array<int, array<string, mixed>> */
    public function annualVacationBalance(int $companyId, int $year): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT e.id, e.full_name, e.employee_code, e.annual_vacation_days,
                    COALESCE(SUM(CASE WHEN a.status = 'approved' AND t.name ILIKE '%Férias%' AND EXTRACT(YEAR FROM a.start_date)::int = CAST(? AS INTEGER) THEN a.total_days ELSE 0 END), 0) AS used_days
             FROM employees e
             LEFT JOIN absences a ON a.employee_id = e.id AND a.company_id = e.company_id
             LEFT JOIN absence_types t ON t.id = a.absence_type_id
             WHERE e.company_id = ?
             GROUP BY e.id, e.full_name, e.employee_code, e.annual_vacation_days
             ORDER BY e.full_name ASC"
        );
        $stmt->execute([$year, $companyId]);
        return $stmt->fetchAll();
    }
}
