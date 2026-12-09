<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/autoload.php';

use App\Core\Csrf;
use App\Core\Env;
use App\Core\PermissionPolicy;

Env::load();

function assert_true(bool $cond, string $msg): void
{
    if (!$cond) {
        fwrite(STDERR, "FAIL: {$msg}\n");
        exit(1);
    }
}

// 1. Teste de Permissão de Venda vs Isolamento de Empresa
$vendor = ['id' => 2, 'role' => 'vendor', 'can_sell_companies' => 1, 'company_id' => null];
assert_true(PermissionPolicy::canSellCompanies($vendor) === true, 'Vendor deve poder vender empresas');
assert_true(PermissionPolicy::hasCompanyContext($vendor) === false, 'Vendor standalone não deve ter company_id operacional');
assert_true(PermissionPolicy::allows($vendor, 'employees.manage') === false, 'Vendor não pode gerir colaboradores de empresas clientes');

$companyAdmin = ['id' => 3, 'role' => 'company_admin', 'can_sell_companies' => 0, 'company_id' => 1, 'subscription_status' => 'active'];
assert_true(PermissionPolicy::canSellCompanies($companyAdmin) === false, 'Admin de empresa sem flag não vende empresas');
assert_true(PermissionPolicy::allows($companyAdmin, 'settings.manage') === true, 'Admin de empresa gere configurações da sua empresa');
assert_true(PermissionPolicy::isCompanySubscriptionActive($companyAdmin) === true, 'Subscrição active permitida');

$suspendedAdmin = ['id' => 5, 'role' => 'company_admin', 'can_sell_companies' => 0, 'company_id' => 2, 'subscription_status' => 'suspended'];
assert_true(PermissionPolicy::isCompanySubscriptionActive($suspendedAdmin) === false, 'Empresa suspensa deve ser bloqueada pelo PipelineOrchestrator');

// 2. Teste de CSRF
$_SESSION = [];
$token = Csrf::token();
assert_true(strlen($token) === 64, 'Token CSRF deve ter 64 chars hex');
assert_true(Csrf::verify($token) === true, 'Token CSRF válido deve passar');
assert_true(Csrf::verify('invalid') === false, 'Token CSRF inválido deve falhar');

// 3. Teste de escape XSS
assert_true(e('<script>alert(1)</script>') === '&lt;script&gt;alert(1)&lt;/script&gt;', 'Helper e() deve escapar XSS');

// 4. Teste de configuração Supabase PostgreSQL
$dbConfig = require __DIR__ . '/../config/database.php';
assert_true(($dbConfig['driver'] ?? '') === 'pgsql', 'Driver padrão deve ser pgsql (Supabase)');
assert_true(($dbConfig['sslmode'] ?? '') === 'require', 'Ligação Supabase deve exigir sslmode=require');

echo "PASS: Todos os testes de segurança e configuração passaram.\n";
