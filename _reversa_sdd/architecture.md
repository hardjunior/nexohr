# Arquitetura — NexoHR (Padrão Orchestrator em PHP + MySQL)

> Gerado pelo **Architect** (`sandeco/reversa`).

## Visão Geral
O sistema segue o **Padrão Orchestrator**, inspirado diretamente no fluxo coordenado do `sandeco/reversa`:
- **Front Controller (`public/index.php`)**: Recebe todas as requisições HTTP, inicializa configuração, PDO MySQL e sessão segura, e delega ao `Router`.
- **PipelineOrchestrator (`src/Orchestrator/PipelineOrchestrator.php`)**: Orquestra cada rota através de estágios determinísticos:
  1. `SecurityHeadersStage` (CSP, X-Frame-Options, X-Content-Type-Options, Referrer-Policy)
  2. `SingleSessionGuard` (verifica `session_token` ativo na BD e bloqueia sessões substituídas)
  3. `CsrfGuard` (valida `_csrf_token` em requisições mutáveis POST)
  4. `PermissionPolicy` (verifica papel, `company_id` do tenant e `can_sell_companies` quando aplicável)
  5. `DomainOrchestrator` (executa a lógica coordenada do módulo: validação → repositório PDO → auditoria → resposta)
  6. `TemplateRenderer` (`App\Core\View` com layout próprio e escape automático `e()`)

## Estrutura de Diretórios da Aplicação PHP
```
├── config/               # Configuração de ambiente e BD (app.php, database.php)
├── database/             # Schema DDL MySQL (001_schema.sql) e Seeds (002_seed.sql)
├── public/               # DocumentRoot (index.php, .htaccess, assets/css, assets/js)
├── src/
│   ├── Core/             # Database (PDO), SessionManager, Csrf, Security, Validator, View, Router
│   ├── Orchestrator/     # PipelineOrchestrator + Orquestradores de Domínio (8 módulos)
│   └── Repository/       # Repositórios PDO estritamente isolados por company_id
├── templates/            # Template próprio (layouts/, partials/, pages/)
└── tests/                # Testes automatizados PHP/CLI (segurança, sessão única, tenant isolation)
```
