<?php

declare(strict_types=1);

namespace App\Orchestrator;

use App\Core\PermissionPolicy;
use App\Core\SessionManager;
use App\Core\View;
use App\Repository\AuditRepository;
use App\Repository\CompanyRepository;
use App\Repository\UserRepository;
use PDO;

final class AuthOrchestrator
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly array $appConfig,
        private readonly UserRepository $users,
        private readonly CompanyRepository $companies,
        private readonly AuditRepository $audit
    ) {}

    public function showLogin(): void
    {
        if (SessionManager::validateActiveSession($this->pdo, (int) $this->appConfig['session']['ttl_seconds']) === null) {
            $user = SessionManager::user();
            redirect($this->defaultHomeFor($user));
        }

        $reason = (string) ($_GET['reason'] ?? '');
        $notice = match ($reason) {
            'session_replaced' => ['type' => 'danger', 'message' => 'A sua sessão foi encerrada porque foi iniciado um novo acesso noutro dispositivo/navegador (Acesso Único).'],
            'session_expired' => ['type' => 'warning', 'message' => 'A sua sessão expirou por inatividade. Faça login novamente.'],
            'inactive' => ['type' => 'danger', 'message' => 'A sua conta encontra-se desativada.'],
            default => null,
        };

        View::render('auth/login', [
            'title' => 'Entrar no Portal — NexoHR',
            'description' => 'Aceda à sua conta empresarial NexoHR para gerir colaboradores, férias, ausências e despesas.',
            'canonicalPath' => '/login',
            'robots' => 'noindex, follow',
            'notice' => $notice,
        ], 'auth');
    }

    public function login(): void
    {
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');

        if ($email === '' || $password === '') {
            flash_set('danger', 'Informe email e palavra-passe.');
            redirect('/login');
        }

        $user = $this->users->findByEmail($email);
        if (!$user) {
            flash_set('danger', 'Credenciais inválidas.');
            redirect('/login');
        }

        if (!empty($user['locked_until']) && strtotime((string) $user['locked_until']) > time()) {
            flash_set('danger', 'Conta temporariamente bloqueada devido a múltiplas tentativas falhadas. Tente mais tarde.');
            redirect('/login');
        }

        if ((int) $user['is_active'] !== 1) {
            flash_set('danger', 'Esta conta de utilizador está desativada.');
            redirect('/login');
        }

        if (!password_verify($password, (string) $user['password_hash'])) {
            $this->users->recordFailedAttempt(
                (int) $user['id'],
                (int) $this->appConfig['security']['max_login_attempts'],
                (int) $this->appConfig['security']['lockout_minutes']
            );
            $this->audit->log($user['company_id'] ? (int) $user['company_id'] : null, (int) $user['id'], 'auth.failed', "Falha de login para {$email}");
            flash_set('danger', 'Credenciais inválidas.');
            redirect('/login');
        }

        $hadPreviousSession = !empty($user['active_session_token_hash']);
        SessionManager::establishSingleSession($this->pdo, (int) $user['id']);

        $this->audit->log(
            $user['company_id'] ? (int) $user['company_id'] : null,
            (int) $user['id'],
            'auth.login_single_session',
            $hadPreviousSession ? 'Login com revogação de sessão anterior (Acesso Único)' : 'Login efetuado com sucesso'
        );

        if ($hadPreviousSession) {
            flash_set('info', 'Acesso único ativado: a sua sessão anterior foi encerrada automaticamente.');
        }

        redirect($this->defaultHomeFor($user));
    }

    public function showRegister(): void
    {
        View::render('auth/register', [
            'title' => 'Criar Conta de Empresa (30 Dias Grátis) — NexoHR',
            'description' => 'Registe a sua empresa no NexoHR em segundos com 30 dias grátis. Gestão de RH, férias, feriados, despesas e mapa de KM.',
            'canonicalPath' => '/create-account',
            'robots' => 'index, follow',
            'plans' => $this->companies->allPlans(),
            'selectedPlanId' => (int) ($_GET['plan'] ?? 1),
        ], 'auth');
    }

    public function registerCompany(): void
    {
        $companyName = trim((string) ($_POST['company_name'] ?? ''));
        $adminName = trim((string) ($_POST['admin_name'] ?? ''));
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');
        $taxId = trim((string) ($_POST['tax_id'] ?? ''));
        $planId = (int) ($_POST['plan_id'] ?? 1);

        if ($companyName === '' || $adminName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
            flash_set('danger', 'Preencha todos os campos obrigatórios (palavra-passe mínima de 8 caracteres).');
            redirect('/create-account');
        }

        if ($this->users->findByEmail($email)) {
            flash_set('danger', 'Já existe uma conta registada com este email.');
            redirect('/create-account');
        }

        $plan = $this->companies->findPlan($planId) ?: $this->companies->findPlan(1);
        $status = ($plan && (float) $plan['price_monthly'] <= 0) ? 'trial' : 'active';

        $companyId = $this->companies->createProvisionedCompany([
            'company_name' => $companyName,
            'admin_name' => $adminName,
            'admin_email' => $email,
            'admin_password' => $password,
            'tax_id' => $taxId,
            'plan_id' => $plan ? (int) $plan['id'] : 1,
            'subscription_status' => $status,
        ]);

        $user = $this->users->findByEmail($email);
        if ($user) {
            SessionManager::establishSingleSession($this->pdo, (int) $user['id']);
            $this->audit->log($companyId, (int) $user['id'], 'company.self_register', "Empresa '{$companyName}' criada via registo direto");
        }

        flash_set('success', 'Empresa criada com sucesso! Já pode gerir a sua empresa.');
        redirect('/company/settings/general');
    }

    public function logout(): void
    {
        $user = SessionManager::user();
        if ($user) {
            $this->audit->log($user['company_id'] ? (int) $user['company_id'] : null, (int) $user['id'], 'auth.logout', 'Sessão encerrada pelo utilizador');
        }
        SessionManager::destroyCurrentSession($this->pdo, 'logout');
        redirect('/login');
    }

    private function defaultHomeFor(?array $user): string
    {
        if (!$user) {
            return '/login';
        }
        if (empty($user['company_id']) && PermissionPolicy::canSellCompanies($user)) {
            return '/vendor/companies';
        }
        return '/employees/list';
    }
}
