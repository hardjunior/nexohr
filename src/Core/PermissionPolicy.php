<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Política central de RBAC + Isolamento Multi-Tenant + Permissão de Venda.
 */
final class PermissionPolicy
{
    private const ROLE_PERMISSIONS = [
        'platform_owner' => [
            'platform.manage',
            'vendor.sell',
            'vendor.manage_companies',
        ],
        'vendor' => [
            'vendor.sell',
            'vendor.manage_companies',
        ],
        'company_admin' => [
            'company.manage',
            'settings.manage',
            'billing.manage',
            'employees.view',
            'employees.manage',
            'teams.manage',
            'absences.view',
            'absences.request',
            'absences.approve',
            'expenses.view',
            'expenses.submit',
            'expenses.approve',
            'reports.export',
            'messages.manage',
        ],
        'hr_manager' => [
            'settings.manage',
            'employees.view',
            'employees.manage',
            'teams.manage',
            'absences.view',
            'absences.request',
            'absences.approve',
            'expenses.view',
            'expenses.submit',
            'expenses.approve',
            'reports.export',
            'messages.manage',
        ],
        'team_manager' => [
            'employees.view',
            'absences.view',
            'absences.request',
            'absences.approve',
            'expenses.view',
            'expenses.submit',
            'expenses.approve',
            'reports.export',
        ],
        'employee' => [
            'employees.self',
            'absences.view',
            'absences.request',
            'expenses.view',
            'expenses.submit',
        ],
    ];

    public static function allows(array $user, string $permission): bool
    {
        $role = (string) ($user['role'] ?? 'employee');
        if ($permission === 'vendor.sell' || $permission === 'vendor.manage_companies') {
            return $role === 'platform_owner' || (int) ($user['can_sell_companies'] ?? 0) === 1;
        }

        $perms = self::ROLE_PERMISSIONS[$role] ?? [];
        return in_array($permission, $perms, true);
    }

    public static function canSellCompanies(array $user): bool
    {
        return self::allows($user, 'vendor.sell');
    }

    public static function hasCompanyContext(array $user): bool
    {
        return !empty($user['company_id']);
    }

    public static function isCompanySubscriptionActive(array $user): bool
    {
        if (!self::hasCompanyContext($user)) {
            return true;
        }
        $status = (string) ($user['subscription_status'] ?? 'trial');
        return in_array($status, ['trial', 'active'], true);
    }
}
