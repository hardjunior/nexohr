<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/autoload.php';

use App\Core\Database;
use App\Core\Env;
use App\Core\Router;
use App\Core\SessionManager;
use App\Core\View;
use App\Orchestrator\AbsenceOrchestrator;
use App\Orchestrator\AuthOrchestrator;
use App\Orchestrator\CompanyOrchestrator;
use App\Orchestrator\EmployeeOrchestrator;
use App\Orchestrator\ExpenseOrchestrator;
use App\Orchestrator\LandingOrchestrator;
use App\Orchestrator\PipelineOrchestrator;
use App\Orchestrator\ReportOrchestrator;
use App\Orchestrator\SettingsOrchestrator;
use App\Orchestrator\VendorOrchestrator;
use App\Repository\AbsenceRepository;
use App\Repository\AuditRepository;
use App\Repository\CompanyRepository;
use App\Repository\EmployeeRepository;
use App\Repository\ExpenseRepository;
use App\Repository\SettingsRepository;
use App\Repository\UserRepository;

Env::load();

$appConfig = require __DIR__ . '/../config/app.php';
$dbConfig = require __DIR__ . '/../config/database.php';

if (($appConfig['env'] ?? 'production') === 'production') {
    ini_set('display_errors', '0');
    ini_set('display_startup_errors', '0');
}

SessionManager::start($appConfig['session']);

try {
    $pdo = Database::connect($dbConfig);

    // Repositórios
    $userRepo = new UserRepository($pdo);
    $companyRepo = new CompanyRepository($pdo);
    $settingsRepo = new SettingsRepository($pdo);
    $employeeRepo = new EmployeeRepository($pdo);
    $absenceRepo = new AbsenceRepository($pdo);
    $expenseRepo = new ExpenseRepository($pdo);
    $auditRepo = new AuditRepository($pdo);

    // Orquestradores de Domínio
    $landing = new LandingOrchestrator($pdo, $appConfig, $companyRepo, $userRepo, $auditRepo);
    $auth = new AuthOrchestrator($pdo, $appConfig, $userRepo, $companyRepo, $auditRepo);
    $vendor = new VendorOrchestrator($companyRepo, $userRepo, $auditRepo);
    $company = new CompanyOrchestrator($companyRepo, $userRepo, $auditRepo);
    $settings = new SettingsOrchestrator($settingsRepo, $auditRepo);
    $employees = new EmployeeOrchestrator($employeeRepo, $companyRepo, $settingsRepo, $absenceRepo, $expenseRepo, $auditRepo);
    $absences = new AbsenceOrchestrator($absenceRepo, $employeeRepo, $settingsRepo, $auditRepo);
    $expenses = new ExpenseOrchestrator($expenseRepo, $employeeRepo, $settingsRepo, $auditRepo);
    $reports = new ReportOrchestrator($employeeRepo, $absenceRepo, $expenseRepo);

    $router = new Router();

    // Rotas Públicas & SEO Técnico
    $router->get('/', static fn() => $landing->home(), ['auth' => false]);
    $router->get('/sitemap.xml', static fn() => $landing->sitemap(), ['auth' => false]);
    $router->get('/robots.txt', static fn() => $landing->robots(), ['auth' => false]);
    $router->get('/setup', static fn() => $landing->showSetup(), ['auth' => false]);
    $router->post('/setup', static fn() => $landing->completeSetup(), ['auth' => false]);
    $router->get('/login', static fn() => $auth->showLogin(), ['auth' => false]);
    $router->post('/login', static fn() => $auth->login(), ['auth' => false]);
    $router->get('/create-account', static fn() => $auth->showRegister(), ['auth' => false]);
    $router->post('/create-account', static fn() => $auth->registerCompany(), ['auth' => false]);
    $router->post('/logout', static fn() => $auth->logout(), ['auth' => true, 'allow_suspended' => true]);

    // Portal de Vendas & Gestão Multi-Empresa (Permissão de Venda)
    $router->get('/vendor/companies', static fn() => $vendor->index(), ['permission' => 'vendor.sell']);
    $router->post('/vendor/companies', static fn() => $vendor->sellCompany(), ['permission' => 'vendor.sell']);
    $router->post('/vendor/companies/{id}/access', static fn($p) => $vendor->updateCompanyAccess($p), ['permission' => 'vendor.sell']);
    $router->post('/vendor/vendors', static fn() => $vendor->createVendor(), ['permission' => 'platform.manage']);
    $router->post('/vendor/vendors/{id}/toggle', static fn($p) => $vendor->toggleVendor($p), ['permission' => 'platform.manage']);

    // Colaboradores & Equipas
    $router->get('/employees/list', static fn() => $employees->list(), ['requires_company' => true]);
    $router->post('/employees', static fn() => $employees->store(), ['requires_company' => true, 'permission' => 'employees.manage']);
    $router->get('/employees/profile/{id}', static fn($p) => $employees->profile($p), ['requires_company' => true]);
    $router->post('/employees/profile/{id}', static fn($p) => $employees->updateProfile($p), ['requires_company' => true]);
    $router->get('/teams/list', static fn() => $employees->teams(), ['requires_company' => true]);
    $router->post('/teams', static fn() => $employees->createTeam(), ['requires_company' => true, 'permission' => 'teams.manage']);
    $router->post('/teams/{id}/delete', static fn($p) => $employees->deleteTeam($p), ['requires_company' => true, 'permission' => 'teams.manage']);

    // Ausências & Mapa de Férias
    $router->get('/days-off', static fn() => $absences->index(), ['requires_company' => true]);
    $router->post('/days-off', static fn() => $absences->create(), ['requires_company' => true, 'permission' => 'absences.request']);
    $router->post('/days-off/{id}/decide', static fn($p) => $absences->decide($p), ['requires_company' => true, 'permission' => 'absences.approve']);
    $router->get('/days-off/map', static fn() => $absences->annualMap(), ['requires_company' => true]);

    // Despesas & Mapa de KM
    $router->get('/expenses', static fn() => $expenses->index(), ['requires_company' => true]);
    $router->post('/expenses', static fn() => $expenses->store(), ['requires_company' => true, 'permission' => 'expenses.submit']);
    $router->post('/expenses/{id}/decide', static fn($p) => $expenses->decide($p), ['requires_company' => true, 'permission' => 'expenses.approve']);

    // Relatórios
    $router->get('/reports/employees-data', static fn() => $reports->show('employees-data'), ['requires_company' => true, 'permission' => 'reports.export']);
    $router->get('/reports/employees-update-data', static fn() => $reports->show('employees-update-data'), ['requires_company' => true, 'permission' => 'reports.export']);
    $router->get('/reports/annual-days-off', static fn() => $reports->show('annual-days-off'), ['requires_company' => true, 'permission' => 'reports.export']);
    $router->get('/reports/employees-days-off', static fn() => $reports->show('employees-days-off'), ['requires_company' => true, 'permission' => 'reports.export']);
    $router->get('/reports/expenses', static fn() => $reports->show('expenses'), ['requires_company' => true, 'permission' => 'reports.export']);

    // Empresa: Configurações (/company/settings/*), Mensagens, Conta & Segurança
    $router->get('/company/settings/general', static fn() => $settings->general(), ['requires_company' => true, 'permission' => 'settings.manage']);
    $router->post('/company/settings/general', static fn() => $settings->saveGeneral(), ['requires_company' => true, 'permission' => 'settings.manage']);
    $router->get('/company/settings/working-days', static fn() => $settings->workingDays(), ['requires_company' => true, 'permission' => 'settings.manage']);
    $router->post('/company/settings/working-days', static fn() => $settings->saveWorkingDays(), ['requires_company' => true, 'permission' => 'settings.manage']);
    $router->get('/company/settings/holidays', static fn() => $settings->holidays(false), ['requires_company' => true, 'permission' => 'settings.manage']);
    $router->post('/company/settings/holidays', static fn() => $settings->saveHoliday(false), ['requires_company' => true, 'permission' => 'settings.manage']);
    $router->post('/company/settings/holidays/{id}/delete', static fn($p) => $settings->deleteHoliday($p, false), ['requires_company' => true, 'permission' => 'settings.manage']);
    $router->get('/company/settings/extra-days', static fn() => $settings->holidays(true), ['requires_company' => true, 'permission' => 'settings.manage']);
    $router->post('/company/settings/extra-days', static fn() => $settings->saveHoliday(true), ['requires_company' => true, 'permission' => 'settings.manage']);
    $router->post('/company/settings/extra-days/{id}/delete', static fn($p) => $settings->deleteHoliday($p, true), ['requires_company' => true, 'permission' => 'settings.manage']);
    $router->get('/company/settings/absences', static fn() => $settings->absences(), ['requires_company' => true, 'permission' => 'settings.manage']);
    $router->post('/company/settings/absences', static fn() => $settings->saveAbsenceType(), ['requires_company' => true, 'permission' => 'settings.manage']);
    $router->post('/company/settings/absences/{id}/delete', static fn($p) => $settings->deleteAbsenceType($p), ['requires_company' => true, 'permission' => 'settings.manage']);
    $router->get('/company/settings/reminders', static fn() => $settings->reminders(), ['requires_company' => true, 'permission' => 'settings.manage']);
    $router->post('/company/settings/reminders/{id}', static fn($p) => $settings->saveReminder($p), ['requires_company' => true, 'permission' => 'settings.manage']);

    $router->get('/company/messages', static fn() => $settings->messages(), ['requires_company' => true]);
    $router->post('/company/messages', static fn() => $settings->saveMessage(), ['requires_company' => true, 'permission' => 'messages.manage']);

    $router->get('/company/account/subscription', static fn() => $company->subscription(), ['requires_company' => true, 'permission' => 'billing.manage', 'allow_suspended' => true]);
    $router->post('/company/account/subscription', static fn() => $company->upgradePlan(), ['requires_company' => true, 'permission' => 'billing.manage', 'allow_suspended' => true]);
    $router->get('/company/account/invoices', static fn() => $company->invoices(), ['requires_company' => true, 'permission' => 'billing.manage', 'allow_suspended' => true]);
    $router->get('/company/account', static fn() => $company->billing(), ['requires_company' => true, 'permission' => 'billing.manage', 'allow_suspended' => true]);
    $router->post('/company/account', static fn() => $company->updateBilling(), ['requires_company' => true, 'permission' => 'billing.manage', 'allow_suspended' => true]);
    $router->get('/company/security', static fn() => $company->securityAudit(), ['requires_company' => true, 'permission' => 'company.manage']);

    $pipeline = new PipelineOrchestrator($pdo, $appConfig, $router);
    $pipeline->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $_SERVER['REQUEST_URI'] ?? '/');
} catch (\Throwable $e) {
    error_log('[NexoHR] ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    if (!headers_sent()) {
        http_response_code(503);
        header('Retry-After: 60');
        header('X-Robots-Tag: noindex, nofollow');
    }
    View::render('errors/503', [
        'title' => 'Serviço Temporariamente Indisponível — NexoHR',
        'robots' => 'noindex, nofollow',
    ], 'auth');
}
