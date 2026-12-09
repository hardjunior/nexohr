# NexoHR — Plataforma SaaS Multi-Empresa de RH (GitHub Pages + Cloudflare + Supabase)

Plataforma comercial multi-tenant de Gestão de Recursos Humanos (**[nexohr.pt](https://nexohr.pt)**) 100% serverless e gratuita:
- **Alojamento Web:** **GitHub Pages** (HTML/CSS/JS estático, zero Apache/Nginx/PHP).
- **CDN, DNS & SSL:** **Cloudflare** conectado ao domínio `nexohr.pt`.
- **Base de Dados, Autenticação & Segurança:** **Supabase** (PostgreSQL + Supabase Auth + **Row Level Security (RLS)** + Funções RPC `SECURITY DEFINER`).

---

## Arquitetura & Segurança

1. **Zero Segredos no Repositório:** Apenas a `Publishable Key` pública e o `Project URL` do Supabase são usados no frontend (`assets/js/nexohr-core.js`). A palavra-passe da base de dados (`database_pass`) fica exclusivamente no seu `.env` local (ignorado pelo `.gitignore`).
2. **Isolamento Multi-Tenant na Base de Dados (RLS):** Todas as 17 tabelas do schema `public` possuem **Row Level Security** ativo. Cada utilizador só acede aos dados da sua própria empresa (`company_id`), e vendedores gerem planos/subscrições via RPCs sem acesso a dados privados dos colaboradores.
3. **Acesso Único (Single Active Session):** Cada login gera um token SHA-256 validado via RPC no Supabase (`establish_single_session` / `validate_single_session`), revogando sessões anteriores do mesmo utilizador noutros dispositivos.
4. **SEO Orgânico Completo:**
   - Landing page estática pré-renderizada em [index.html](index.html) com meta tags `pt-PT`, `canonical`, `hreflang`, Open Graph, Twitter Cards, **Schema.org JSON-LD** (`Organization`, `WebSite`, `SoftwareApplication`, `FAQPage`) e atualização automática dos planos via Supabase.
   - [sitemap.xml](sitemap.xml), [robots.txt](robots.txt), [CNAME](CNAME), [favicon.svg](favicon.svg), [site.webmanifest](site.webmanifest) e [404.html](404.html).

---

## Estrutura do Projeto

- `index.html` — Página comercial principal otimizada para SEO (`/`).
- `create-account/index.html` — Registo de novas empresas clientes com 30 dias grátis (`/create-account/`).
- `login/index.html` — Autenticação segura com Acesso Único (`/login/`).
- `app/index.html` — Portal empresarial autenticado (Colaboradores, Equipas, Ausências/Férias, Mapa Anual, Despesas & Mapa de KM, 5 Relatórios CSV/Excel, Configurações, Faturação, Auditoria e Portal de Vendas).
- `assets/` — Estilos (`css/nexohr.css`), bundle local do SDK Supabase (`js/supabase.min.js`), núcleo (`js/nexohr-core.js`), SPA (`js/nexohr-app.js`) e imagens (`img/`).
- `supabase/001_schema_and_rls.sql` — Schema PostgreSQL completo, triggers, seed de planos, RPCs `SECURITY DEFINER` e políticas RLS.
- `DEPLOY.md` — Guia passo a passo para ligar **GitHub Pages + Cloudflare (`nexohr.pt`) + Supabase**.
