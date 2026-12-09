# Soul — NexoHR (Engenharia Reversa de ClanHR)

> Gerado pelo **Soul Extractor** no padrão `sandeco/reversa`.

## Propósito Central
Plataforma SaaS multi-empresa (multi-tenant) de Gestão de Recursos Humanos para PMEs, centralizando num único painel web:
1. Diretório completo de colaboradores (dados pessoais, profissionais, salariais, contratos, documentos, conta de acesso).
2. Organização por equipas/grupos e hierarquia de gestores.
3. Gestão de férias, ausências, feriados, dias extra e mapa anual de férias.
4. Registo de despesas gerais e mapa de quilómetros (`0,36 €/km` configurável).
5. Relatórios filtráveis com exportação para folha de cálculo.
6. Painel de configurações da empresa (`/company/settings/*`) e subscrição/faturação (`/company/account/*`).

## Decisões Arquiteturais da Reconstrução (PHP + MySQL + Orchestrator)
- **Padrão Orchestrator**: Cada fluxo de negócio é coordenado por um Orquestrador dedicado (`AuthOrchestrator`, `VendorOrchestrator`, `CompanyOrchestrator`, `EmployeeOrchestrator`, `AbsenceOrchestrator`, `ExpenseOrchestrator`, `SettingsOrchestrator`, `ReportOrchestrator`) com pipeline explícito: `AuthGuard → SingleSessionGuard → PermissionPolicy → Validator → DomainAction → AuditLogger → TemplateView`.
- **Segurança & Acesso Único**: Sessão única ativa por utilizador validada na base de dados em cada pedido HTTP (novo login invalida automaticamente a sessão anterior), Argon2id/Bcrypt, CSRF por formulário, PDO Prepared Statements e isolamento estrito por `company_id`.
- **Modelo Comercial & Permissão de Venda**: Suporte a `platform_owner` e utilizadores `vendor` (com permissão `can_sell_companies`) que vendem/provisionam empresas clientes, definindo plano, validade, limite de colaboradores e módulos ativos — enquanto cada empresa gere autonomamente os seus dados, configurações e equipa.
- **Template Próprio**: Interface própria em PHP puro (sem dependências externas obrigatórias), inspirada nos tokens visuais extraídos do sistema analisado.
