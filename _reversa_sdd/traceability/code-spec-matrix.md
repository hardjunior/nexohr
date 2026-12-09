# Matriz de Rastreabilidade Código ↔ Especificação

| Unit / Spec | Orquestrador PHP | Repositório(s) | Templates |
|---|---|---|---|
| `autenticacao-e-sessao-unica` | `AuthOrchestrator` | `UserRepository`, `AuditRepository` | `pages/auth/login.php`, `pages/auth/register.php` |
| `gestao-de-empresas-e-vendas` | `VendorOrchestrator`, `CompanyOrchestrator` | `CompanyRepository`, `PlanRepository` | `pages/vendor/companies.php`, `pages/company/account.php` |
| `configuracoes-da-empresa` | `SettingsOrchestrator` | `SettingsRepository` | `pages/company/settings/*.php`, `pages/company/messages.php` |
| `colaboradores-e-equipas` | `EmployeeOrchestrator` | `EmployeeRepository`, `TeamRepository` | `pages/employees/*.php`, `pages/teams/list.php` |
| `ausencias-e-ferias` | `AbsenceOrchestrator` | `AbsenceRepository`, `SettingsRepository` | `pages/absences/index.php`, `pages/absences/map.php` |
| `despesas-e-relatorios` | `ExpenseOrchestrator`, `ReportOrchestrator` | `ExpenseRepository`, `ReportRepository` | `pages/expenses/index.php`, `pages/reports/index.php` |
