<?php

declare(strict_types=1);

namespace App\Repository;

use PDO;

final class EmployeeRepository
{
    public function __construct(private readonly PDO $pdo) {}

    /** @return array<int, array<string, mixed>> */
    public function listByCompany(int $companyId, string $search = '', string $status = ''): array
    {
        $sql = 'SELECT e.*, m.full_name AS manager_name, u.role AS account_role, u.email AS account_email
                FROM employees e
                LEFT JOIN employees m ON m.id = e.manager_id AND m.company_id = e.company_id
                LEFT JOIN users u ON u.id = e.user_id
                WHERE e.company_id = ?';
        $params = [$companyId];

        if ($search !== '') {
            $sql .= ' AND (e.full_name ILIKE ? OR e.job_title ILIKE ? OR e.employee_code ILIKE ?)';
            $like = '%' . $search . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }
        if ($status !== '') {
            $sql .= ' AND e.status = ?';
            $params[] = $status;
        }
        $sql .= ' ORDER BY e.full_name ASC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function countByCompany(int $companyId): int
    {
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM employees WHERE company_id = ? AND status = 'active'");
        $stmt->execute([$companyId]);
        return (int) $stmt->fetchColumn();
    }

    public function findInCompany(int $companyId, int $employeeId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT e.*, m.full_name AS manager_name, u.email AS account_email, u.role AS account_role, u.is_active AS account_active, u.language AS account_language
             FROM employees e
             LEFT JOIN employees m ON m.id = e.manager_id AND m.company_id = e.company_id
             LEFT JOIN users u ON u.id = e.user_id
             WHERE e.id = ? AND e.company_id = ? LIMIT 1'
        );
        $stmt->execute([$employeeId, $companyId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findByUserId(int $companyId, int $userId): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM employees WHERE company_id = ? AND user_id = ? LIMIT 1');
        $stmt->execute([$companyId, $userId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(int $companyId, array $data): int
    {
        $this->pdo->beginTransaction();
        try {
            $userId = null;
            if (!empty($data['create_login']) && !empty($data['email']) && !empty($data['password'])) {
                $role = in_array($data['role'] ?? '', ['company_admin', 'hr_manager', 'team_manager', 'employee'], true)
                    ? $data['role']
                    : 'employee';
                $insU = $this->pdo->prepare(
                    'INSERT INTO users (company_id, name, email, password_hash, role, can_sell_companies, is_active)
                     VALUES (?, ?, ?, ?, ?, 0, 1)
                     RETURNING id'
                );
                $insU->execute([
                    $companyId,
                    $data['full_name'],
                    strtolower(trim($data['email'])),
                    password_hash($data['password'], PASSWORD_DEFAULT),
                    $role,
                ]);
                $userId = (int) $insU->fetchColumn();
            }

            $stmt = $this->pdo->prepare(
                "INSERT INTO employees (company_id, user_id, manager_id, employee_code, full_name, job_title, work_email, work_phone, annual_vacation_days, country, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active')
                 RETURNING id"
            );
            $stmt->execute([
                $companyId,
                $userId,
                !empty($data['manager_id']) ? (int) $data['manager_id'] : null,
                $data['employee_code'] ?: null,
                $data['full_name'],
                $data['job_title'] ?: null,
                $data['email'] ?: null,
                $data['work_phone'] ?: null,
                (int) ($data['annual_vacation_days'] ?? 22),
                $data['country'] ?: 'Portugal',
            ]);
            $empId = (int) $stmt->fetchColumn();
            $this->pdo->commit();
            return $empId;
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function updatePersonal(int $companyId, int $employeeId, array $d): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE employees SET
                full_name = ?, marital_status = ?, nationality = ?, birth_date = ?, about_me = ?,
                personal_email = ?, personal_phone = ?, personal_address = ?,
                emergency_name = ?, emergency_relation = ?, emergency_phone = ?,
                national_id = ?, tax_number = ?, social_security_number = ?,
                bank_name = ?, iban = ?, swift_code = ?
             WHERE id = ? AND company_id = ?'
        );
        $stmt->execute([
            $d['full_name'], $d['marital_status'] ?: null, $d['nationality'] ?: null,
            $d['birth_date'] ?: null, $d['about_me'] ?: null,
            $d['personal_email'] ?: null, $d['personal_phone'] ?: null, $d['personal_address'] ?: null,
            $d['emergency_name'] ?: null, $d['emergency_relation'] ?: null, $d['emergency_phone'] ?: null,
            $d['national_id'] ?: null, $d['tax_number'] ?: null, $d['social_security_number'] ?: null,
            $d['bank_name'] ?: null, $d['iban'] ?: null, $d['swift_code'] ?: null,
            $employeeId, $companyId,
        ]);
    }

    public function updateProfessional(int $companyId, int $employeeId, array $d): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE employees SET
                employee_code = ?, tags = ?, cost_center = ?, work_phone = ?, work_email = ?,
                job_title = ?, manager_id = ?, job_description = ?,
                base_salary = ?, meal_allowance = ?, hourly_rate = ?,
                annual_vacation_days = ?, contract_end_date = ?, country = ?, region = ?
             WHERE id = ? AND company_id = ?'
        );
        $stmt->execute([
            $d['employee_code'] ?: null, $d['tags'] ?: null, $d['cost_center'] ?: null,
            $d['work_phone'] ?: null, $d['work_email'] ?: null,
            $d['job_title'] ?: null, !empty($d['manager_id']) ? (int) $d['manager_id'] : null,
            $d['job_description'] ?: null,
            $d['base_salary'] !== '' ? $d['base_salary'] : null,
            $d['meal_allowance'] !== '' ? $d['meal_allowance'] : null,
            $d['hourly_rate'] !== '' ? $d['hourly_rate'] : null,
            (int) ($d['annual_vacation_days'] ?? 22),
            $d['contract_end_date'] ?: null,
            $d['country'] ?: 'Portugal', $d['region'] ?: null,
            $employeeId, $companyId,
        ]);
    }

    public function updateAccountRole(int $companyId, int $employeeId, string $role, int $isActive): void
    {
        $emp = $this->findInCompany($companyId, $employeeId);
        if (!$emp || empty($emp['user_id'])) {
            return;
        }
        $allowed = ['company_admin', 'hr_manager', 'team_manager', 'employee'];
        if (!in_array($role, $allowed, true)) {
            $role = 'employee';
        }
        $stmt = $this->pdo->prepare('UPDATE users SET role = ?, is_active = ? WHERE id = ? AND company_id = ?');
        $stmt->execute([$role, $isActive, (int) $emp['user_id'], $companyId]);
    }

    /** @return array<int, array<string, mixed>> */
    public function listTeams(int $companyId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT t.*, (SELECT COUNT(*) FROM team_members tm WHERE tm.team_id = t.id) AS members_count
             FROM teams t WHERE t.company_id = ? ORDER BY t.name ASC'
        );
        $stmt->execute([$companyId]);
        return $stmt->fetchAll();
    }

    public function createTeam(int $companyId, string $name, string $description): void
    {
        $this->pdo->prepare('INSERT INTO teams (company_id, name, description) VALUES (?, ?, ?)')
            ->execute([$companyId, $name, $description]);
    }

    public function deleteTeam(int $companyId, int $teamId): void
    {
        $this->pdo->prepare('DELETE FROM teams WHERE id = ? AND company_id = ?')->execute([$teamId, $companyId]);
    }

    /** @return array<int, array<string, mixed>> */
    public function listDocuments(int $companyId, int $employeeId): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM employee_documents WHERE company_id = ? AND employee_id = ? ORDER BY id DESC');
        $stmt->execute([$companyId, $employeeId]);
        return $stmt->fetchAll();
    }

    public function addDocument(int $companyId, int $employeeId, string $title, string $category, string $fileRef): void
    {
        $this->pdo->prepare(
            'INSERT INTO employee_documents (company_id, employee_id, title, category, file_ref) VALUES (?, ?, ?, ?, ?)'
        )->execute([$companyId, $employeeId, $title, $category, $fileRef]);
    }
}
