<?php

declare(strict_types=1);

namespace App\Orchestrator;

use App\Core\PermissionPolicy;
use App\Core\SessionManager;
use App\Core\View;
use App\Repository\AbsenceRepository;
use App\Repository\AuditRepository;
use App\Repository\CompanyRepository;
use App\Repository\EmployeeRepository;
use App\Repository\ExpenseRepository;
use App\Repository\SettingsRepository;

final class EmployeeOrchestrator
{
    public function __construct(
        private readonly EmployeeRepository $employees,
        private readonly CompanyRepository $companies,
        private readonly SettingsRepository $settings,
        private readonly AbsenceRepository $absences,
        private readonly ExpenseRepository $expenses,
        private readonly AuditRepository $audit
    ) {}

    public function list(): void
    {
        $user = SessionManager::user();
        $companyId = (int) $user['company_id'];
        $search = trim((string) ($_GET['q'] ?? ''));
        $status = trim((string) ($_GET['status'] ?? ''));

        $company = $this->companies->findById($companyId);
        $companySettings = $this->settings->getGeneral($companyId);

        View::render('employees/list', [
            'title' => 'Colaboradores',
            'employees' => $this->employees->listByCompany($companyId, $search, $status),
            'allEmployees' => $this->employees->listByCompany($companyId),
            'search' => $search,
            'statusFilter' => $status,
            'company' => $company,
            'settings' => $companySettings,
        ]);
    }

    public function store(): void
    {
        $user = SessionManager::user();
        $companyId = (int) $user['company_id'];
        $company = $this->companies->findById($companyId);
        $currentCount = $this->employees->countByCompany($companyId);
        $limit = (int) ($company['max_employees_override'] ?? $company['max_employees'] ?? 15);

        if ($currentCount >= $limit) {
            flash_set('danger', "Limite de colaboradores do plano ({$limit}) atingido. Faça upgrade na página Conta.");
            redirect('/employees/list');
        }

        $fullName = trim((string) ($_POST['full_name'] ?? ''));
        if ($fullName === '') {
            flash_set('danger', 'Informe o nome completo do colaborador.');
            redirect('/employees/list');
        }

        $empId = $this->employees->create($companyId, [
            'full_name' => $fullName,
            'employee_code' => trim((string) ($_POST['employee_code'] ?? '')),
            'job_title' => trim((string) ($_POST['job_title'] ?? '')),
            'email' => trim((string) ($_POST['email'] ?? '')),
            'work_phone' => trim((string) ($_POST['work_phone'] ?? '')),
            'manager_id' => $_POST['manager_id'] ?? null,
            'annual_vacation_days' => (int) ($_POST['annual_vacation_days'] ?? 22),
            'country' => trim((string) ($_POST['country'] ?? 'Portugal')),
            'create_login' => isset($_POST['create_login']),
            'password' => (string) ($_POST['password'] ?? ''),
            'role' => (string) ($_POST['role'] ?? 'employee'),
        ]);

        $this->audit->log($companyId, (int) $user['id'], 'employee.created', "Colaborador #{$empId} ({$fullName}) criado");
        flash_set('success', "Colaborador '{$fullName}' adicionado.");
        redirect('/employees/profile/' . $empId);
    }

    public function profile(array $params): void
    {
        $user = SessionManager::user();
        $companyId = (int) $user['company_id'];
        $empId = (int) ($params['id'] ?? 0);
        $tab = (string) ($_GET['tab'] ?? 'personal');

        $employee = $this->employees->findInCompany($companyId, $empId);
        if (!$employee) {
            http_response_code(404);
            View::render('errors/404', ['title' => 'Colaborador não encontrado']);
            return;
        }

        // Colaborador comum só visualiza o próprio perfil
        if (!PermissionPolicy::allows($user, 'employees.view') && (int) ($employee['user_id'] ?? 0) !== (int) $user['id']) {
            http_response_code(403);
            View::render('errors/403', ['title' => 'Acesso negado']);
            return;
        }

        $companySettings = $this->settings->getGeneral($companyId);

        View::render('employees/profile', [
            'title' => $employee['full_name'],
            'employee' => $employee,
            'tab' => $tab,
            'settings' => $companySettings,
            'allEmployees' => $this->employees->listByCompany($companyId),
            'documents' => $this->employees->listDocuments($companyId, $empId),
            'absences' => $this->absences->listForEmployee($companyId, $empId),
            'absenceTypes' => $this->settings->getAbsenceTypes($companyId),
            'expenses' => $this->expenses->listByCompany($companyId, $empId),
        ]);
    }

    public function updateProfile(array $params): void
    {
        $user = SessionManager::user();
        $companyId = (int) $user['company_id'];
        $empId = (int) ($params['id'] ?? 0);
        $employee = $this->employees->findInCompany($companyId, $empId);

        if (!$employee) {
            redirect('/employees/list');
        }

        $canManage = PermissionPolicy::allows($user, 'employees.manage');
        $isSelf = (int) ($employee['user_id'] ?? 0) === (int) $user['id'];
        if (!$canManage && !$isSelf) {
            http_response_code(403);
            View::render('errors/403', ['title' => 'Acesso negado']);
            return;
        }

        $section = (string) ($_POST['section'] ?? 'personal');
        if ($section === 'personal') {
            $this->employees->updatePersonal($companyId, $empId, $_POST);
            flash_set('success', 'Informação pessoal atualizada.');
            redirect("/employees/profile/{$empId}?tab=personal");
        }

        if ($section === 'professional' && $canManage) {
            $this->employees->updateProfessional($companyId, $empId, $_POST);
            flash_set('success', 'Informação profissional atualizada.');
            redirect("/employees/profile/{$empId}?tab=professional");
        }

        if ($section === 'document') {
            $title = trim((string) ($_POST['title'] ?? ''));
            $category = trim((string) ($_POST['category'] ?? 'Geral'));
            $fileRef = trim((string) ($_POST['file_ref'] ?? ''));
            if ($title !== '' && $fileRef !== '') {
                $this->employees->addDocument($companyId, $empId, $title, $category, $fileRef);
                flash_set('success', 'Documento registado.');
            }
            redirect("/employees/profile/{$empId}?tab=documents");
        }

        if ($section === 'account' && $canManage) {
            $role = (string) ($_POST['role'] ?? 'employee');
            $isActive = isset($_POST['is_active']) ? 1 : 0;
            $this->employees->updateAccountRole($companyId, $empId, $role, $isActive);
            $this->audit->log($companyId, (int) $user['id'], 'employee.role_updated', "Permissão do colaborador #{$empId} alterada para {$role}");
            flash_set('success', 'Conta e permissões atualizadas.');
            redirect("/employees/profile/{$empId}?tab=account");
        }

        redirect("/employees/profile/{$empId}");
    }

    public function teams(): void
    {
        $companyId = (int) SessionManager::companyId();
        View::render('teams/list', [
            'title' => 'Equipas',
            'teams' => $this->employees->listTeams($companyId),
        ]);
    }

    public function createTeam(): void
    {
        $companyId = (int) SessionManager::companyId();
        $name = trim((string) ($_POST['name'] ?? ''));
        $desc = trim((string) ($_POST['description'] ?? ''));
        if ($name !== '') {
            $this->employees->createTeam($companyId, $name, $desc);
            flash_set('success', "Equipa '{$name}' criada.");
        }
        redirect('/teams/list');
    }

    public function deleteTeam(array $params): void
    {
        $companyId = (int) SessionManager::companyId();
        $this->employees->deleteTeam($companyId, (int) ($params['id'] ?? 0));
        flash_set('success', 'Equipa removida.');
        redirect('/teams/list');
    }
}
