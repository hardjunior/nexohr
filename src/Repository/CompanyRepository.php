<?php

declare(strict_types=1);

namespace App\Repository;

use PDO;

final class CompanyRepository
{
    public function __construct(private readonly PDO $pdo) {}

    /** @return array<int, array<string, mixed>> */
    public function allPlans(): array
    {
        return $this->pdo->query('SELECT * FROM plans WHERE is_active = 1 ORDER BY price_monthly ASC')->fetchAll();
    }

    public function findPlan(int $planId): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM plans WHERE id = ? LIMIT 1');
        $stmt->execute([$planId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findById(int $companyId): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT c.*, p.name AS plan_name, p.price_monthly, p.max_employees,
                    (SELECT COUNT(*) FROM employees e WHERE e.company_id = c.id AND e.status = 'active') AS active_employees_count
             FROM companies c
             JOIN plans p ON p.id = c.plan_id
             WHERE c.id = ? LIMIT 1"
        );
        $stmt->execute([$companyId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /** @return array<int, array<string, mixed>> */
    public function listForVendor(int $userId, bool $isPlatformOwner): array
    {
        $sql = 'SELECT c.id, c.uuid, c.name, c.slug, c.tax_id, c.billing_email, c.subscription_status,
                       c.trial_ends_at, c.subscription_ends_at, c.created_at,
                       p.name AS plan_name, p.price_monthly, p.max_employees,
                       u.name AS vendor_name,
                       (SELECT COUNT(*) FROM employees e WHERE e.company_id = c.id) AS employees_count
                FROM companies c
                JOIN plans p ON p.id = c.plan_id
                LEFT JOIN users u ON u.id = c.sold_by_user_id ';

        if ($isPlatformOwner) {
            $sql .= 'ORDER BY c.id DESC';
            return $this->pdo->query($sql)->fetchAll();
        }

        $sql .= 'WHERE c.sold_by_user_id = ? ORDER BY c.id DESC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    public function createProvisionedCompany(array $data): int
    {
        $this->pdo->beginTransaction();
        try {
            $uuid = sprintf(
                '%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
                random_int(0, 0xffff), random_int(0, 0xffff), random_int(0, 0xffff),
                random_int(0, 0x0fff) | 0x4000, random_int(0, 0x3fff) | 0x8000,
                random_int(0, 0xffff), random_int(0, 0xffff), random_int(0, 0xffff)
            );
            $slugBase = preg_replace('/[^a-z0-9]+/', '-', strtolower($data['company_name']));
            $slug = trim((string) $slugBase, '-') . '-' . substr($uuid, 0, 6);

            $status = $data['subscription_status'] ?? 'trial';
            $trialEnds = $status === 'trial' ? date('Y-m-d H:i:s', strtotime('+30 days')) : null;
            $subEnds = $status === 'active' ? date('Y-m-d H:i:s', strtotime('+365 days')) : null;

            $stmt = $this->pdo->prepare(
                'INSERT INTO companies (uuid, name, slug, tax_id, billing_email, billing_address, country, plan_id, sold_by_user_id, subscription_status, trial_ends_at, subscription_ends_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                 RETURNING id'
            );
            $stmt->execute([
                $uuid,
                $data['company_name'],
                $slug,
                $data['tax_id'] ?? null,
                $data['admin_email'],
                $data['billing_address'] ?? null,
                $data['country'] ?? 'Portugal',
                $data['plan_id'],
                $data['sold_by_user_id'] ?? null,
                $status,
                $trialEnds,
                $subEnds,
            ]);
            $companyId = (int) $stmt->fetchColumn();

            // Admin da empresa
            $insUser = $this->pdo->prepare(
                "INSERT INTO users (company_id, name, email, password_hash, role, can_sell_companies, is_active)
                 VALUES (?, ?, ?, ?, 'company_admin', 0, 1)
                 RETURNING id"
            );
            $insUser->execute([
                $companyId,
                $data['admin_name'],
                $data['admin_email'],
                password_hash($data['admin_password'], PASSWORD_DEFAULT),
            ]);
            $adminUserId = (int) $insUser->fetchColumn();

            // Colaborador inicial para o Admin
            $this->pdo->prepare(
                "INSERT INTO employees (company_id, user_id, employee_code, full_name, job_title, work_email, annual_vacation_days, status)
                 VALUES (?, ?, 'EMP-001', ?, 'Administrador', ?, 22, 'active')"
            )->execute([$companyId, $adminUserId, $data['admin_name'], $data['admin_email']]);

            // Defaults de configurações, alertas, tipos de ausência, feriados e equipa inicial
            $this->pdo->prepare('INSERT INTO company_settings (company_id) VALUES (?)')->execute([$companyId]);
            $this->pdo->prepare(
                "INSERT INTO company_reminders (company_id, reminder_type, label, days_before, is_active)
                 VALUES (?, 'contract', 'Contrato', 30, 1), (?, 'birthday', 'Aniversário', 1, 0)"
            )->execute([$companyId, $companyId]);
            $this->pdo->prepare(
                "INSERT INTO absence_types (company_id, name, days_limit, period_unit, booking_mode, include_meal_allowance, is_paid)
                 VALUES (?, 'Férias', 22, 'days', 'working_days', 0, 1),
                        (?, 'Dia de nojo (óbito)', 5, 'days', 'all_days', 0, 1),
                        (?, 'Falta para assistência à família', 15, 'days', 'all_days', 0, 0)"
            )->execute([$companyId, $companyId, $companyId]);
            $this->pdo->prepare(
                "INSERT INTO holidays (company_id, name, holiday_date, recurrence)
                 VALUES (?, 'Ano Novo', '2026-01-01', 'Anual'), (?, 'Dia do Trabalhador', '2026-05-01', 'Anual')"
            )->execute([$companyId, $companyId]);
            $this->pdo->prepare("INSERT INTO teams (company_id, name, description) VALUES (?, 'Início', 'Equipa inicial')")
                ->execute([$companyId]);

            $plan = $this->findPlan((int) $data['plan_id']);
            if ($plan && (float) $plan['price_monthly'] > 0 && $status === 'active') {
                $invNum = 'NX-' . date('Ym') . '-' . str_pad((string) $companyId, 4, '0', STR_PAD_LEFT);
                $this->pdo->prepare(
                    "INSERT INTO invoices (company_id, plan_id, invoice_number, amount, status, paid_at) VALUES (?, ?, ?, ?, 'paid', NOW())"
                )->execute([$companyId, $plan['id'], $invNum, $plan['price_monthly']]);
            }

            $this->pdo->commit();
            return $companyId;
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function updateBilling(int $companyId, array $data): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE companies SET name = ?, tax_id = ?, billing_email = ?, billing_address = ?, country = ? WHERE id = ?'
        );
        $stmt->execute([
            $data['name'],
            $data['tax_id'],
            $data['billing_email'],
            $data['billing_address'],
            $data['country'],
            $companyId,
        ]);
    }

    public function updateSubscriptionByVendor(int $companyId, int $planId, string $status, ?int $sellerScopeId): bool
    {
        $sql = "UPDATE companies SET plan_id = ?, subscription_status = ?, subscription_ends_at = CASE WHEN CAST(? AS TEXT) = 'active' THEN NOW() + INTERVAL '365 days' ELSE subscription_ends_at END WHERE id = ?";
        $params = [$planId, $status, $status, $companyId];
        if ($sellerScopeId !== null) {
            $sql .= ' AND sold_by_user_id = ?';
            $params[] = $sellerScopeId;
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount() > 0;
    }

    /** @return array<int, array<string, mixed>> */
    public function listInvoices(int $companyId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT i.*, p.name AS plan_name FROM invoices i JOIN plans p ON p.id = i.plan_id WHERE i.company_id = ? ORDER BY i.id DESC'
        );
        $stmt->execute([$companyId]);
        return $stmt->fetchAll();
    }

    /** @return array<int, array<string, mixed>> */
    public function listVendors(): array
    {
        return $this->pdo->query(
            "SELECT u.id, u.name, u.email, u.role, u.can_sell_companies, u.is_active,
                    (SELECT COUNT(*) FROM companies c WHERE c.sold_by_user_id = u.id) AS sold_count
             FROM users u WHERE u.role IN ('platform_owner','vendor') OR u.can_sell_companies = 1 ORDER BY u.id ASC"
        )->fetchAll();
    }
}
