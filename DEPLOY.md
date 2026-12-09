# Guia de Publicação em Produção — NexoHR (`nexohr.pt`)

Este guia descreve passo a passo como publicar o **NexoHR** no domínio **`nexohr.pt`** ligado automaticamente à base de dados **Supabase PostgreSQL**, de forma segura, profissional e otimizada para SEO orgânico.

---

## 1. Arquitetura de Produção & Ligação Automática

O sistema foi configurado para que **o utilizador final nunca veja ecrãs de configuração, detalhes de ligação ou erros técnicos**:
- A ligação ao Supabase é lida automaticamente a partir do ficheiro `.env` (ou variáveis de ambiente do servidor) através de `App\Core\Env` e `config/database.php`.
- O acesso utiliza o **Session Pooler IPv4 da Supabase** (`aws-1-eu-west-1.pooler.supabase.com:5432`) com **TLS obrigatório (`sslmode=require`)**, garantindo compatibilidade com qualquer alojamento/VPS mesmo sem IPv6.
- Todas as tabelas no schema `public` da Supabase têm **Row Level Security (RLS)** ativo, bloqueando consultas anónimas via Data API/PostgREST mesmo com a `publishable_key`.
- Em caso de falha transitória de rede ou manutenção, o `public/index.php` regista o detalhe apenas no log interno do servidor (`error_log`) e apresenta ao visitante uma página limpa `503 — Serviço temporariamente em manutenção`.

---

## 2. Preparar a Base de Dados na Supabase

> **Nota:** O schema (`001_schema.sql`) e os planos comerciais (`002_seed.sql`) são idempotentes. Pode executá-los tanto via CLI (`php database/install.php`) como no **SQL Editor** da Supabase.

### Opção A — Automática via CLI ou Docker (recomendado)
1. Garanta que o ficheiro `.env` na raiz do servidor contém:
   ```env
   APP_NAME=NexoHR
   APP_ENV=production
   APP_URL=https://nexohr.pt
   SESSION_TTL=3600

   project_url="https://SEU_PROJETO.supabase.co"
   database_pass="SUA_SENHA_POSTGRES"
   publichable_key="SUA_PUBLISHABLE_KEY"

   DB_DRIVER=pgsql
   DB_HOST=aws-1-eu-west-1.pooler.supabase.com
   DB_PORT=5432
   DB_NAME=postgres
   DB_USER=postgres.SEU_PROJETO
   DB_SSLMODE=require

   # Opcional para criar automaticamente o Administrador da Plataforma:
   PLATFORM_OWNER_EMAIL=admin@nexohr.pt
   PLATFORM_OWNER_PASSWORD=DefinaUmaSenhaForteComMaisDe12Caracteres!
   ```
2. Execute:
   ```bash
   php database/install.php
   ```

### Opção B — Manual pelo SQL Editor da Supabase
1. Aceda ao painel do projeto na Supabase → **SQL Editor**.
2. Execute primeiro o conteúdo de `database/001_schema.sql`.
3. Execute de seguida o conteúdo de `database/002_seed.sql`.

---

## 3. Como Publicar no Alojamento (`nexohr.pt`)

Pode publicar em **Alojamento PHP (cPanel / Plesk / DirectAdmin)** ou em **VPS / Cloud com Docker**.

### Cenário 1 — Alojamento Web PHP (cPanel / Plesk / Hosting PT)
1. **Requisitos PHP:** Selecione **PHP 8.2** ou **8.3** e confirme que as extensões **`pdo_pgsql`** e **`pgsql`** estão ativas (no cPanel → *Select PHP Version* → ativar `pdo_pgsql`).
2. **Deploy via Git / SSH ou FTP:**
   - Faça clone de `https://github.com/hardjunior/nexohr.git` no servidor.
3. **Configurar o Domínio (`DocumentRoot`):**
   - Aponte o `DocumentRoot` do domínio `nexohr.pt` para a pasta **`/public`** (recomendado).
   - *(O `.htaccess` na raiz também protege `.env`, `src/`, `config/` e `database/` caso o alojamento aponte para a raiz, mas apontar diretamente para `/public` é a prática mais segura).*
4. **Criar o `.env` fora do Git:**
   - Crie o ficheiro `.env` na raiz do projeto (com permissões `600` / `640`) usando os dados da sua conta Supabase e `APP_URL=https://nexohr.pt`.
5. **Ativar SSL / HTTPS:**
   - Ative o certificado **Let's Encrypt / AutoSSL** para `nexohr.pt` e `www.nexohr.pt`.
   - Redirecione `http://` → `https://` e `www.nexohr.pt` → `nexohr.pt` (para manter o canonical SEO consistente).

### Cenário 2 — VPS com Docker (Ubuntu / Debian)
1. Instale Docker e Docker Compose no servidor e clone o repositório:
   ```bash
   git clone https://github.com/hardjunior/nexohr.git /opt/nexohr
   cd /opt/nexohr
   ```
2. Crie o `.env` com as credenciais reais (`chmod 600 .env`).
3. Suba a aplicação (o `entrypoint.sh` valida a ligação ao Supabase e corre `install.php` automaticamente):
   ```bash
   docker compose --env-file .env -f docker/docker-compose.yml up -d --build
   ```
4. Coloque um **Proxy Reverso com HTTPS** (Caddy, Nginx + Certbot, ou Cloudflare) à frente da porta `8080`, enviando o cabeçalho `X-Forwarded-Proto: https`.

---

## 4. Criar o Administrador da Plataforma com Segurança

Em produção, `/setup` fica **bloqueado por omissão** para que nenhum visitante externo consiga criar contas de administrador:
- **Forma recomendada:** Defina temporariamente `PLATFORM_OWNER_EMAIL` e `PLATFORM_OWNER_PASSWORD` (mínimo 10 caracteres) no `.env` e execute `php database/install.php`. Depois pode remover a password do `.env`.
- **Alternativa via token temporário:** Defina `SETUP_TOKEN=um-token-aleatorio-longo` no `.env`, aceda a `https://nexohr.pt/setup?token=um-token-aleatorio-longo`, crie o Administrador e remova `SETUP_TOKEN` do `.env`. Assim que existe pelo menos 1 utilizador, `/setup` bloqueia-se permanentemente.

---

## 5. SEO Orgânico & Indexação (`nexohr.pt`)

O projeto já inclui a base técnica completa de SEO:
- `https://nexohr.pt/` — Meta tags `pt-PT`, Open Graph, Twitter Cards, **Schema.org JSON-LD** (`Organization`, `WebSite`, `SoftwareApplication` com preços dinâmicos, `FAQPage`) e secção de FAQ.
- `https://nexohr.pt/sitemap.xml` — Sitemap XML dinâmico.
- `https://nexohr.pt/robots.txt` — Permissões para páginas públicas e bloqueio de rotas privadas (`/company/`, `/employees/`, `/vendor/`, `/setup`).
- `X-Robots-Tag: noindex, nofollow` automático em todas as rotas autenticadas.

### Passos após publicar o domínio:
1. **Google Search Console:** Adicione a propriedade `https://nexohr.pt`, valide por DNS (registo TXT) e submeta o sitemap `https://nexohr.pt/sitemap.xml`.
2. **Bing Webmaster Tools:** Importe do Google Search Console e valide o sitemap.
3. **Validação de Rich Snippets & Partilha:**
   - Teste `https://nexohr.pt/` no **Google Rich Results Test** para confirmar `SoftwareApplication` e `FAQPage`.
   - Teste a pré-visualização social (LinkedIn Post Inspector / Facebook Sharing Debugger).
4. **Google Analytics / Plausible (opcional):** Se adicionar script de métricas no futuro, inclua o domínio respetivo na diretiva `Content-Security-Policy` em `src/Orchestrator/PipelineOrchestrator.php`.

---

## 6. Checklist Final Antes de Abrir ao Público

- [ ] `.env` criado no servidor (`APP_ENV=production`, `APP_URL=https://nexohr.pt`) e **nunca** enviado para o Git.
- [ ] HTTPS ativo com redirecionamento forçado (`http://` → `https://nexohr.pt`).
- [ ] Acesso direto a `https://nexohr.pt/.env` bloqueado (retorna `403` ou `404`).
- [ ] Administrador da Plataforma criado e acesso testado em `https://nexohr.pt/login`.
- [ ] Registo de empresa testado em `https://nexohr.pt/create-account`.
- [ ] `https://nexohr.pt/sitemap.xml` e `https://nexohr.pt/robots.txt` a responder com HTTP `200`.
- [ ] Teste de segurança executado: `php tests/security_smoke_test.php`.
