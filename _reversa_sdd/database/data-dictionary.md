# Dicionário de Dados — NexoHR MySQL

| Tabela | Propósito | Chaves / Isolamento |
|---|---|---|
| `plans` | Planos comerciais (`Trial 30d`, `Starter`, `Business`, `Enterprise`) com `max_employees`, `price_monthly`, flags de módulos | `id` PK, `slug` UNIQUE |
| `companies` | Tenants (empresas clientes) com dados de faturação (NIF/NIPC, morada, email), estado comercial (`trial`, `active`, `suspended`, `expired`), `sold_by_user_id` | `id` PK, `plan_id` FK, `sold_by_user_id` FK |
| `users` | Contas de login globais (`platform_owner`, `vendor`) ou vinculadas a uma `company_id`, com `password_hash`, `can_sell_companies`, `active_session_token_hash`, `failed_attempts`, `locked_until` | `id` PK, `email` UNIQUE, `company_id` FK |
| `user_sessions` | Histórico e validação estrita de sessão única (`session_id`, `token_hash`, `ip_address`, `user_agent`, `revoked_at`, `revoke_reason`) | `id` PK, `user_id` FK |
| `company_settings` | Configurações gerais observadas em `/company/settings/general` e `/working-days`: `predefined_filters_active`, `menu_personal_info`, `menu_expenses`, `menu_documents`, `km_price`, `work_mon..work_sun`, `holidays_as_working_days` | `company_id` PK/FK |
| `company_reminders` | Alertas configurados (`/company/settings/reminders`): `Contrato` (30d), `Aniversário` (1d) | `id` PK, `company_id` FK |
| `absence_types` | Tipos de ausência (`/company/settings/absences`): `name`, `days_limit`, `period_unit`, `booking_mode`, `include_meal_allowance`, `is_paid` | `id` PK, `company_id` FK |
| `holidays` | Feriados e dias extra (`/company/settings/holidays`, `/extra-days`) | `id` PK, `company_id` FK |
| `teams` | Equipas/grupos de colaboradores (`/teams/list`) | `id` PK, `company_id` FK |
| `employees` | Ficha completa de colaboradores (pessoal, fiscal, bancário, profissional, salarial, férias anuais) | `id` PK, `company_id` FK, `user_id` FK, `manager_id` FK |
| `team_members` | Associação N:M entre `teams` e `employees` | `(team_id, employee_id)` PK |
| `absences` | Marcações e aprovações de férias/ausências (`/days-off`) | `id` PK, `company_id` FK, `employee_id` FK, `absence_type_id` FK |
| `expenses` | Despesas gerais e Mapa de KM (`/employees/.../expenses`, `/reports/expenses`) | `id` PK, `company_id` FK, `employee_id` FK |
| `company_messages` | Comunicados internos (`/company/messages`) | `id` PK, `company_id` FK |
| `invoices` | Faturas da subscrição (`/company/account/invoices`) | `id` PK, `company_id` FK |
| `audit_logs` | Registo de auditoria de segurança (login único, vendas, alterações de configurações e permissões) | `id` PK, `company_id` FK, `user_id` FK |
