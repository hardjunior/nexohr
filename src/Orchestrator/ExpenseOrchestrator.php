<?php

declare(strict_types=1);

namespace App\Orchestrator;

use App\Core\PermissionPolicy;
use App\Core\SessionManager;
use App\Core\View;
use App\Repository\AuditRepository;
use App\Repository\EmployeeRepository;
use App\Repository\ExpenseRepository;
use App\Repository\SettingsRepository;

final class ExpenseOrchestrator
{
    public function __construct(
        private readonly ExpenseRepository $expenses,
        private readonly EmployeeRepository $employees,
        private readonly SettingsRepository $settings,
        private readonly AuditRepository $audit
    ) {}

    public function index(): void
    {
        $user = SessionManager::user();
        $companyId = (int) $user['company_id'];
        $from = trim((string) ($_GET['from'] ?? ''));
        $to = trim((string) ($_GET['to'] ?? ''));

        $empFilter = null;
        if (!PermissionPolicy::allows($user, 'expenses.approve')) {
            $own = $this->employees->findByUserId($companyId, (int) $user['id']);
            $empFilter = $own ? (int) $own['id'] : -1;
        }

        View::render('expenses/index', [
            'title' => 'Despesas & Mapa de KM',
            'expenses' => $this->expenses->listByCompany($companyId, $empFilter, $from, $to),
            'employees' => $this->employees->listByCompany($companyId),
            'settings' => $this->settings->getGeneral($companyId),
            'from' => $from,
            'to' => $to,
        ]);
    }

    public function store(): void
    {
        $user = SessionManager::user();
        $companyId = (int) $user['company_id'];
        $settings = $this->settings->getGeneral($companyId);

        $employeeId = (int) ($_POST['employee_id'] ?? 0);
        if (!PermissionPolicy::allows($user, 'expenses.approve')) {
            $own = $this->employees->findByUserId($companyId, (int) $user['id']);
            $employeeId = $own ? (int) $own['id'] : 0;
        }

        $kind = ($_POST['expense_kind'] ?? 'general') === 'km_map' ? 'km_map' : 'general';
        $category = trim((string) ($_POST['category'] ?? ($kind === 'km_map' ? 'Mapa de KM' : 'Geral')));
        $date = trim((string) ($_POST['expense_date'] ?? date('Y-m-d')));
        $description = trim((string) ($_POST['description'] ?? ''));

        $distanceKm = null;
        $kmRate = null;
        if ($kind === 'km_map') {
            $distanceKm = max(0.1, (float) str_replace(',', '.', (string) ($_POST['distance_km'] ?? '0')));
            $kmRate = (float) ($settings['km_price'] ?? 0.36);
            $amount = round($distanceKm * $kmRate, 2);
        } else {
            $amount = max(0.01, (float) str_replace(',', '.', (string) ($_POST['amount'] ?? '0')));
        }

        if ($employeeId <= 0 || $description === '') {
            flash_set('danger', 'Informe o colaborador e a descrição da despesa.');
            redirect('/expenses');
        }

        $this->expenses->create($companyId, $employeeId, [
            'expense_kind' => $kind,
            'category' => $category,
            'expense_date' => $date,
            'description' => $description,
            'distance_km' => $distanceKm,
            'km_rate' => $kmRate,
            'amount' => $amount,
        ]);
        $this->audit->log($companyId, (int) $user['id'], 'expense.created', "Despesa ({$kind}) de {$amount} EUR registada");
        flash_set('success', 'Despesa registada com sucesso.');
        redirect('/expenses');
    }

    public function decide(array $params): void
    {
        $user = SessionManager::user();
        $companyId = (int) $user['company_id'];
        $id = (int) ($params['id'] ?? 0);
        $status = (string) ($_POST['status'] ?? 'approved');

        $this->expenses->updateStatus($companyId, $id, $status, (int) $user['id']);
        $this->audit->log($companyId, (int) $user['id'], 'expense.decided', "Despesa #{$id} marcada como {$status}");
        flash_set('success', 'Estado da despesa atualizado.');
        redirect('/expenses');
    }
}
