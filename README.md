# NexoHR — Plataforma SaaS Multi-Empresa de Gestão de Recursos Humanos

Plataforma comercial multi-tenant de Gestão de Recursos Humanos (**[nexohr.pt](https://nexohr.pt)**) construída em **PHP 8.2+**, **Supabase PostgreSQL** e **Padrão Orchestrator**, com página inicial otimizada para SEO orgânico, **Acesso Único (Single Active Session)** e **Portal Comercial Multi-Empresa**.

> **Zero dependências de Composer:** Autoloader PSR-4 próprio em [src/autoload.php](src/autoload.php) e extensões nativas do PHP (`pdo_pgsql`, `opcache`).
> **Ligação Automática & Segura:** Carrega variáveis via [Env.php](src/Core/Env.php) com TLS obrigatório (`sslmode=require`), tratamento silencioso de falhas em produção (HTTP 503 sem exposição de erros técnicos) e **Row Level Security (RLS)** ativo em todas as tabelas Supabase.

---

## Principais Funcionalidades

1. **Página Comercial Otimizada para SEO (`/`):**
   - Carrega os planos diretamente da tabela `public.plans` no Supabase.
   - Inclui meta tags `pt-PT`, Open Graph, Twitter Cards, dados estruturados **JSON-LD** (`Organization`, `SoftwareApplication`, `FAQPage`), `/sitemap.xml` dinâmico e `/robots.txt`.
2. **Gestão Autónoma por Empresa (Multi-Tenant):**
   - Colaboradores, fichas completas, equipas, ausências, cálculo automático de férias descontando feriados/folgas, mapa anual imprimível, despesas, mapa de quilómetros, 5 relatórios CSV/Excel e comunicados internos.
3. **Portal Comercial (`/vendor/companies`):**
   - Provisionamento de empresas clientes, controlo de planos e subscrições (`trial`, `active`, `suspended`, `expired`) com isolamento estrito dos dados privados de RH.
4. **Segurança — Acesso Único (Single Active Session):**
   - Cada login regenera a sessão, gera um token SHA-256 de 256 bits e revoga sessões anteriores do mesmo utilizador (`revoke_reason = 'new_login'`), validado em cada pedido HTTP pelo `PipelineOrchestrator`.

---

## Arranque Rápido com Supabase

1. Copie `.env.example` para `.env` e preencha as credenciais Supabase (`project_url`, `database_pass`, `publichable_key` ou `DATABASE_URL`) e `APP_URL=https://nexohr.pt`.
2. Inicialize o schema, triggers, RLS e planos base no Supabase:
   ```bash
   php database/install.php
   ```
3. Ou suba via Docker:
   ```bash
   docker compose --env-file .env -f docker/docker-compose.yml up -d --build
   ```

Para o guia completo de publicação no domínio **nexohr.pt** (hosting partilhado ou VPS/Docker, DNS, HTTPS, criação do Administrador da Plataforma e indexação Google/Bing), consulte **[DEPLOY.md](DEPLOY.md)**.

---

## Estrutura do Projeto

- `config/` — [app.php](config/app.php) e [database.php](config/database.php) (ligação automática Supabase PostgreSQL).
- `database/` — [001_schema.sql](database/001_schema.sql) (schema PostgreSQL + triggers + RLS), [002_seed.sql](database/002_seed.sql) e [install.php](database/install.php).
- `docker/` — `Dockerfile` (`pdo_pgsql`), `docker-compose.yml`, `entrypoint.sh`, `apache-vhost.conf`, `php.ini`.
- `public/` — Front Controller ([index.php](public/index.php)), `.htaccess`, `robots.txt`, `favicon.svg`, `site.webmanifest`, CSS/JS e imagens.
- `src/` — `Core/` (`Env`, `Database`, `SessionManager`, `PermissionPolicy`, `Csrf`, `Router`, `View`), `Orchestrator/` e `Repository/`.
- `templates/` — Layouts (`landing`, `app`, `auth`), parciais e páginas (incluindo página `503` segura).
- `tests/` — [security_smoke_test.php](tests/security_smoke_test.php).
