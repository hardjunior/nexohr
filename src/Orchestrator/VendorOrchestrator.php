<?php

declare(strict_types=1);

namespace App\Orchestrator;

use App\Core\SessionManager;
use App\Core\View;
use App\Repository\AuditRepository;
use App\Repository\CompanyRepository;
use App\Repository\UserRepository;

/**
 * Orquestrador Comercial (Permissão de Venda).
 * Permite a utilizadores com can_sell_companies=1 vender/provisionar empresas,
 * gerir planos e estados de subscrição sem expor dados privados de colaboradores.
 */
final class VendorOrchestrator
{
    public function __construct(
        private readonly CompanyRepository $companies,
        private readonly UserRepository $users,
        private readonly AuditRepository $audit
    ) {}

    public function index(): void
    {
        $user = SessionManager::user();
        $isOwner = ($user['role'] ?? '') === 'platform_owner';

        View::render('vendor/companies', [
            'title' => 'Portal de Vendas & Empresas',
            'companies' => $this->companies->listForVendor((int) $user['id'], $isOwner),
            'plans' => $this->companies->allPlans(),
            'vendors' => $isOwner ? $this->companies->listVendors() : [],
            'isOwner' => $isOwner,
        ]);
    }

    public function sellCompany(): void
    {
        $user = SessionManager::user();
        $companyName = trim((string) ($_POST['company_name'] ?? ''));
        $taxId = trim((string) ($_POST['tax_id'] ?? ''));
        $adminName = trim((string) ($_POST['admin_name'] ?? ''));
        $adminEmail = strtolower(trim((string) ($_POST['admin_email'] ?? '')));
        $adminPassword = (string) ($_POST['admin_password'] ?? '');
        $planId = (int) ($_POST['plan_id'] ?? 2);
        $status = in_array($_POST['subscription_status'] ?? '', ['trial', 'active'], true)
            ? (string) $_POST['subscription_status']
            : 'active';

        if ($companyName === '' || $adminName === '' || !filter_var($adminEmail, FILTER_VALIDATE_EMAIL) || strlen($adminPassword) < 8) {
            flash_set('danger', 'Dados inválidos para venda de empresa (palavra-passe mínima 8 caracteres).');
            redirect('/vendor/companies');
        }

        if ($this->users->findByEmail($adminEmail)) {
            flash_set('danger', 'O email informado para o administrador já está em uso.');
            redirect('/vendor/companies');
        }

        $companyId = $this->companies->createProvisionedCompany([
            'company_name' => $companyName,
            'tax_id' => $taxId,
            'admin_name' => $adminName,
            'admin_email' => $adminEmail,
            'admin_password' => $adminPassword,
            'plan_id' => $planId,
            'sold_by_user_id' => (int) $user['id'],
            'subscription_status' => $status,
        ]);

        $this->audit->log($companyId, (int) $user['id'], 'vendor.company_sold', "Empresa '{$companyName}' vendida/provisionada por {$user['email']}");
        flash_set('success', "Empresa '{$companyName}' provisionada com acesso próprio e isolamento total.");
        redirect('/vendor/companies');
    }

    public function updateCompanyAccess(array $params): void
    {
        $user = SessionManager::user();
        $isOwner = ($user['role'] ?? '') === 'platform_owner';
        $companyId = (int) ($params['id'] ?? 0);
        $planId = (int) ($_POST['plan_id'] ?? 1);
        $status = (string) ($_POST['subscription_status'] ?? 'active');

        if (!in_array($status, ['trial', 'active', 'suspended', 'expired'], true)) {
            flash_set('danger', 'Estado de subscrição inválido.');
            redirect('/vendor/companies');
        }

        $ok = $this->companies->updateSubscriptionByVendor(
            $companyId,
            $planId,
            $status,
            $isOwner ? null : (int) $user['id']
        );

        if ($ok) {
            $this->audit->log($companyId, (int) $user['id'], 'vendor.access_updated', "Subscrição atualizada para {$status} (plano #{$planId})");
            flash_set('success', 'Permissão de acesso da empresa atualizada.');
        } else {
            flash_set('danger', 'Empresa não encontrada na sua carteira de vendas.');
        }

        redirect('/vendor/companies');
    }

    public function createVendor(): void
    {
        $user = SessionManager::user();
        $name = trim((string) ($_POST['name'] ?? ''));
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');

        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
            flash_set('danger', 'Dados inválidos para criação de vendedor.');
            redirect('/vendor/companies');
        }
        if ($this->users->findByEmail($email)) {
            flash_set('danger', 'Email de vendedor já registado.');
            redirect('/vendor/companies');
        }

        $newId = $this->users->createVendor($name, $email, $password);
        $this->audit->log(null, (int) $user['id'], 'platform.vendor_created', "Vendedor #{$newId} ({$email}) autorizado a vender empresas");
        flash_set('success', "Vendedor '{$name}' criado com permissão de venda.");
        redirect('/vendor/companies');
    }

    public function toggleVendor(array $params): void
    {
        $user = SessionManager::user();
        $vendorId = (int) ($params['id'] ?? 0);
        $canSell = isset($_POST['can_sell_companies']) ? 1 : 0;
        $isActive = isset($_POST['is_active']) ? 1 : 0;

        $this->users->toggleVendorSalesPermission($vendorId, $canSell, $isActive);
        $this->audit->log(null, (int) $user['id'], 'platform.vendor_toggled', "Vendedor #{$vendorId}: can_sell={$canSell}, active={$isActive}");
        flash_set('success', 'Permissão de venda do vendedor atualizada.');
        redirect('/vendor/companies');
    }
}
