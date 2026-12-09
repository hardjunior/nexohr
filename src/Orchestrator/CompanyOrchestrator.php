<?php

declare(strict_types=1);

namespace App\Orchestrator;

use App\Core\SessionManager;
use App\Core\View;
use App\Repository\AuditRepository;
use App\Repository\CompanyRepository;
use App\Repository\UserRepository;

final class CompanyOrchestrator
{
    public function __construct(
        private readonly CompanyRepository $companies,
        private readonly UserRepository $users,
        private readonly AuditRepository $audit
    ) {}

    public function subscription(): void
    {
        $companyId = (int) SessionManager::companyId();
        View::render('company/account', [
            'title' => 'Conta — Subscrição',
            'tab' => 'subscription',
            'company' => $this->companies->findById($companyId),
            'plans' => $this->companies->allPlans(),
        ]);
    }

    public function upgradePlan(): void
    {
        $user = SessionManager::user();
        $companyId = (int) $user['company_id'];
        $planId = (int) ($_POST['plan_id'] ?? 2);
        $plan = $this->companies->findPlan($planId);
        if (!$plan) {
            flash_set('danger', 'Plano selecionado inválido.');
            redirect('/company/account/subscription');
        }

        $status = (float) $plan['price_monthly'] > 0 ? 'active' : 'trial';
        $this->companies->updateSubscriptionByVendor($companyId, $planId, $status, null);
        $this->audit->log($companyId, (int) $user['id'], 'billing.plan_changed', "Plano alterado para {$plan['name']}");
        flash_set('success', "Plano atualizado para {$plan['name']}.");
        redirect('/company/account/subscription');
    }

    public function invoices(): void
    {
        $companyId = (int) SessionManager::companyId();
        View::render('company/account', [
            'title' => 'Conta — Minhas Faturas',
            'tab' => 'invoices',
            'company' => $this->companies->findById($companyId),
            'invoices' => $this->companies->listInvoices($companyId),
        ]);
    }

    public function billing(): void
    {
        $companyId = (int) SessionManager::companyId();
        View::render('company/account', [
            'title' => 'Conta — Dados de Faturação',
            'tab' => 'billing',
            'company' => $this->companies->findById($companyId),
        ]);
    }

    public function updateBilling(): void
    {
        $user = SessionManager::user();
        $companyId = (int) $user['company_id'];

        $this->companies->updateBilling($companyId, [
            'name' => trim((string) ($_POST['name'] ?? '')),
            'tax_id' => trim((string) ($_POST['tax_id'] ?? '')),
            'billing_email' => trim((string) ($_POST['billing_email'] ?? '')),
            'billing_address' => trim((string) ($_POST['billing_address'] ?? '')),
            'country' => trim((string) ($_POST['country'] ?? 'Portugal')),
        ]);
        $this->audit->log($companyId, (int) $user['id'], 'billing.updated', 'Dados de faturação atualizados');
        flash_set('success', 'Dados de faturação guardados com sucesso.');
        redirect('/company/account');
    }

    public function securityAudit(): void
    {
        $user = SessionManager::user();
        $companyId = (int) $user['company_id'];

        View::render('company/security', [
            'title' => 'Segurança & Sessão Única',
            'sessions' => $this->users->activeSessionsForUser((int) $user['id']),
            'logs' => $this->audit->recentForCompany($companyId, 40),
        ]);
    }
}
