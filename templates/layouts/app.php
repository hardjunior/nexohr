<?php

use App\Core\PermissionPolicy;

$user = current_user();
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$initials = strtoupper(substr((string) ($user['name'] ?? 'U'), 0, 2));
$hasCompany = $user && PermissionPolicy::hasCompanyContext($user);
$canSell = $user && PermissionPolicy::canSellCompanies($user);
?>
<!DOCTYPE html>
<html lang="pt-PT">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'NexoHR') ?></title>
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#00abc1">
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <link rel="stylesheet" href="/assets/css/nexohr.css">
</head>
<body>
<header class="nx-topbar">
    <div class="nx-topbar-inner">
        <a class="nx-brand" href="<?= $hasCompany ? '/employees/list' : '/vendor/companies' ?>">
            <svg width="28" height="28" viewBox="0 0 32 32" fill="none" aria-hidden="true">
                <rect x="2" y="2" width="28" height="28" rx="6" fill="#00abc1"/>
                <path d="M9 22V10L16 17L23 10V22" stroke="#fff" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            <span>NEXO<small>HR</small></span>
        </a>

        <nav class="nx-nav">
            <?php if ($hasCompany): ?>
                <div class="nx-nav-item">
                    <a class="nx-nav-link <?= str_starts_with($path, '/employees') ? 'active' : '' ?>" href="/employees/list">Colaboradores</a>
                </div>
                <div class="nx-nav-item">
                    <a class="nx-nav-link <?= str_starts_with($path, '/teams') ? 'active' : '' ?>" href="/teams/list">Equipas</a>
                </div>
                <div class="nx-nav-item">
                    <a class="nx-nav-link <?= str_starts_with($path, '/days-off') ? 'active' : '' ?>" href="/days-off">Ausências</a>
                </div>
                <div class="nx-nav-item">
                    <a class="nx-nav-link <?= str_starts_with($path, '/expenses') ? 'active' : '' ?>" href="/expenses">Despesas</a>
                </div>
                <?php if (PermissionPolicy::allows($user, 'reports.export')): ?>
                <div class="nx-nav-item">
                    <a class="nx-nav-link <?= str_starts_with($path, '/reports') ? 'active' : '' ?>" href="/reports/employees-data">Relatórios ▾</a>
                    <div class="nx-dropdown">
                        <a href="/reports/employees-data">Dados dos Colaboradores</a>
                        <a href="/reports/employees-update-data">Dados Atualizados</a>
                        <a href="/reports/annual-days-off">Balanço Anual de Férias</a>
                        <a href="/reports/employees-days-off">Férias / Ausências</a>
                        <a href="/reports/expenses">Despesas &amp; KM</a>
                    </div>
                </div>
                <?php endif; ?>
                <div class="nx-nav-item">
                    <a class="nx-nav-link <?= str_starts_with($path, '/company') ? 'active' : '' ?>" href="/company/settings/general">Empresa ▾</a>
                    <div class="nx-dropdown">
                        <a href="/company/messages">Mensagem de Empresa</a>
                        <?php if (PermissionPolicy::allows($user, 'settings.manage')): ?>
                            <a href="/company/settings/general">Configurações</a>
                        <?php endif; ?>
                        <?php if (PermissionPolicy::allows($user, 'billing.manage')): ?>
                            <a href="/company/account/subscription">Conta &amp; Subscrição</a>
                        <?php endif; ?>
                        <?php if (PermissionPolicy::allows($user, 'company.manage')): ?>
                            <a href="/company/security">Segurança &amp; Sessão Única</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($canSell): ?>
                <div class="nx-nav-item">
                    <a class="nx-nav-link <?= str_starts_with($path, '/vendor') ? 'active' : '' ?>" href="/vendor/companies">Vendas &amp; Empresas</a>
                </div>
            <?php endif; ?>
        </nav>

        <div class="nx-user-area">
            <?php if ($hasCompany): ?>
                <span class="nx-pill-company" title="Tenant isolado"><?= e($user['company_name'] ?? 'Empresa') ?></span>
            <?php endif; ?>
            <div class="nx-nav-item">
                <button type="button" class="nx-avatar-btn">
                    <span class="nx-avatar-circle"><?= e($initials) ?></span>
                    <span><?= e($user['name'] ?? '') ?></span>
                    <span>▾</span>
                </button>
                <div class="nx-dropdown" style="right:0;left:auto;">
                    <span style="display:flex;align-items:center;gap:6px;padding:8px 16px;font-size:11px;color:#0ea3b7;font-weight:700;">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                        Sessão Única Ativa
                    </span>
                    <?php if ($hasCompany && PermissionPolicy::allows($user, 'company.manage')): ?>
                        <a href="/company/security">Auditoria de Sessão</a>
                    <?php endif; ?>
                    <form method="post" action="/logout" style="margin:0;">
                        <?= csrf_field() ?>
                        <button type="submit">Encerrar sessão</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</header>

<?= $content ?>

<?php if ($hasCompany && ($user['subscription_status'] ?? '') === 'trial'): ?>
    <div class="nx-trial-pill no-print">
        <span>30 Dias grátis (Em teste)</span>
        <a class="nx-btn nx-btn-white nx-btn-sm" href="/company/account/subscription">Comprar Agora</a>
    </div>
<?php endif; ?>

<script src="/assets/js/app.js"></script>
</body>
</html>
