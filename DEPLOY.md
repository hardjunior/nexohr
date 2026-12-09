# Guia de Publicação Gratuita — GitHub Pages + Cloudflare (`nexohr.pt`) + Supabase

Este guia explica exatamente o que precisa de configurar para publicar o **NexoHR** no domínio **`nexohr.pt`** usando **GitHub Pages** como alojamento gratuito, **Cloudflare** na camada DNS/SSL e **Supabase** como base de dados e autenticação — sem Apache, sem Nginx e sem servidor pago.

---

## 1. O que já está pronto
- A base de dados Supabase (`onwwrerrweltcronnzlz`) já possui todas as **17 tabelas**, **planos comerciais**, **funções RPC de negócio**, **Acesso Único** e **Row Level Security (RLS)** aplicados via `supabase/001_schema_and_rls.sql`.
- O frontend estático liga-se automaticamente ao Supabase sem exibir ecrãs de configuração nem falhas técnicas aos visitantes.
- O ficheiro `CNAME` na raiz já define `nexohr.pt`.

---

## 2. Configurar o GitHub Pages

1. Aceda ao repositório no GitHub: **`https://github.com/hardjunior/nexohr/settings/pages`**.
2. Em **Build and deployment → Source**, selecione **Deploy from a branch**.
3. Em **Branch**, escolha **`main`** e pasta **`/ (root)`** → clique em **Save**.
4. Em **Custom domain**, confirme que aparece **`nexohr.pt`** (lido do ficheiro `CNAME`).
5. Assim que o DNS do Cloudflare propagar, ative a opção **Enforce HTTPS**.

---

## 3. Configurar o DNS e SSL no Cloudflare (`nexohr.pt`)

No painel do **Cloudflare** para o domínio `nexohr.pt` → **DNS → Records**, configure os registos apontando para os IPs oficiais do GitHub Pages:

| Tipo | Nome | Destino / Conteúdo | Proxy |
| :--- | :--- | :--- | :--- |
| `A` | `@` | `185.199.108.153` | Proxied (nuvem laranja) ou DNS Only |
| `A` | `@` | `185.199.109.153` | Proxied |
| `A` | `@` | `185.199.110.153` | Proxied |
| `A` | `@` | `185.199.111.153` | Proxied |
| `CNAME` | `www` | `hardjunior.github.io` | Proxied |

### Definições obrigatórias no Cloudflare:
1. **SSL/TLS → Overview:** selecione **Full (strict)** (nunca *Flexible*, para evitar loops de redirecionamento com o GitHub Pages).
2. **SSL/TLS → Edge Certificates:** ative **Always Use HTTPS**.
3. **Rules → Redirect Rules (SEO Canonical):** crie uma regra simples para redirecionar `www.nexohr.pt/*` → `https://nexohr.pt/${1}` com código **301** (evita conteúdo duplicado no Google).

*(Nota sobre o `cloudflared` / Tunnel: para alojamento estático no GitHub Pages não é necessário túnel `cloudflared` — o Cloudflare encaminha diretamente pelo DNS acima para `hardjunior.github.io` de forma gratuita. Se tiver um túnel `cloudflared` apontado para outra máquina, remova os registos do túnel para `@` e `www` para usar o GitHub Pages.)*

---

## 4. Configurar URLs de Autenticação no Supabase

Para que links de confirmação de email e redirecionamentos funcionem no domínio `https://nexohr.pt`:
1. Aceda ao painel **Supabase → Authentication → URL Configuration**.
2. Em **Site URL**, defina: `https://nexohr.pt`
3. Em **Redirect URLs**, adicione:
   - `https://nexohr.pt/**`
   - `https://nexohr.pt/login/`
   - `https://nexohr.pt/app/`
4. **Opcional (Registo imediato sem espera de email):**
   - Em **Authentication → Providers → Email**, se desativar **Confirm email**, quem criar empresa em `https://nexohr.pt/create-account/` entra imediatamente no portal após o registo.
   - Se mantiver **Confirm email** ativo (mais seguro contra spam), o utilizador recebe um email de confirmação e, ao entrar em `/login/`, a empresa é provisionada automaticamente.

---

## 5. Criar o seu Utilizador Administrador da Plataforma (`platform_owner`)

Por segurança, nenhuma senha vem fixa no código. Para criar a sua conta de **Dono da Plataforma** (que permite criar vendedores e gerir todas as empresas):
1. Aceda ao **Supabase → Authentication → Users → Add user → Create new user** e crie o seu email + palavra-passe (marque *Auto Confirm User*).
2. Copie o **User UID** (UUID) criado.
3. No **Supabase → SQL Editor**, execute (substituindo os seus dados):
   ```sql
   INSERT INTO public.users (auth_user_id, company_id, name, email, role, can_sell_companies, is_active)
   VALUES (
       'COLE_AQUI_O_UUID_DO_AUTH_USERS',
       NULL,
       'Administrador da Plataforma',
       'seu-email@nexohr.pt',
       'platform_owner',
       1,
       1
   )
   ON CONFLICT (email) DO UPDATE SET
       auth_user_id = EXCLUDED.auth_user_id,
       role = 'platform_owner',
       can_sell_companies = 1,
       is_active = 1;
   ```
4. Entre em `https://nexohr.pt/login/` com esse email e palavra-passe: será redirecionado para o **Portal de Vendas & Empresas** (`#/vendor/companies`).

---

## 6. Configurar Pagamentos Mensais, Corte Automático e Email de Suporte

### 6.1 Recebimentos Mensais & Corte Automático por Falta de Pagamento
* **Configuração no Admin (`https://nexohr.pt/app/#/vendor/settings`):**
  * Defina o **IBAN SEPA**, **MB Way**, **Beneficiário** e **Dias de Tolerância** (por omissão `3` dias).
  * Para cobrança recorrente automática por **Cartão / Débito Direto SEPA**, crie um *Payment Link* mensal no **Stripe** para cada plano (`Starter`, `Business`, `Enterprise`) e cole o link em **Links de Subscrição Mensal Automática** no painel Admin.
* **Corte Automático:**
  * Qualquer empresa em plano pago sem pagamento confirmado ou com mensalidade vencida após os dias de tolerância passa automaticamente a `suspended` (validado no servidor PostgreSQL em `enforce_company_billing_status()` e bloqueado via RLS em `is_company_active()`).
  * Enquanto suspensa, a empresa apenas acede a **Conta & Pagamentos** (para pagar/enviar comprovativo) e ao **Suporte**.
* **Ativação Automática via Webhook Stripe (opcional, recomendado):**
  ```bash
  supabase functions deploy stripe-webhook --no-verify-jwt --project-ref onwwrerrweltcronnzlz
  supabase secrets set STRIPE_WEBHOOK_SECRET=whsec_... --project-ref onwwrerrweltcronnzlz
  ```
  Aponte o Webhook do Stripe para: `https://onwwrerrweltcronnzlz.supabase.co/functions/v1/stripe-webhook` (eventos: `checkout.session.completed`, `invoice.payment_succeeded`, `invoice.payment_failed`, `customer.subscription.deleted`).

### 6.2 Portal de Suporte (Tickets + Chat por Empresa + Email ao Admin)
1. No painel Admin (`#/vendor/settings`), preencha **Email do Admin para Receber Tickets** (ex.: `suporte@nexohr.pt`) e/ou **Webhook Opcional**.
2. Para envio automático de email via **Resend** (plano gratuito até 3.000 emails/mês), faça deploy da Edge Function incluída:
   ```bash
   supabase functions deploy notify-support-ticket --project-ref onwwrerrweltcronnzlz
   supabase secrets set RESEND_API_KEY=re_... SUPPORT_FROM_EMAIL="NexoHR Suporte <suporte@nexohr.pt>" --project-ref onwwrerrweltcronnzlz
   ```
3. Cada empresa possui o seu portal isolado em `#/company/support` e chat em tempo real por ticket em `#/company/support/{id}`; o administrador responde a partir de `#/vendor/support/{id}`.

---

## 7. SEO Orgânico & Indexação no Google (`nexohr.pt`)

1. Aceda ao **Google Search Console** e adicione a propriedade `https://nexohr.pt` (validação via registo TXT no Cloudflare).
2. Submeta o sitemap: **`https://nexohr.pt/sitemap.xml`**.
3. Teste **`https://nexohr.pt/`** no **Google Rich Results Test** para validar os dados estruturados `SoftwareApplication` e `FAQPage`.
4. No **Bing Webmaster Tools**, importe do Google Search Console para indexar também no Bing/DuckDuckGo.

---

## 7. Checklist Final

- [ ] GitHub Pages ativo na branch `main` / `/ (root)` com domínio `nexohr.pt` e **Enforce HTTPS**.
- [ ] Cloudflare SSL em **Full (strict)** + **Always Use HTTPS** + redirecionamento `www` → `nexohr.pt`.
- [ ] Supabase `Site URL` = `https://nexohr.pt` e `Redirect URLs` configuradas.
- [ ] `https://nexohr.pt/`, `https://nexohr.pt/sitemap.xml` e `https://nexohr.pt/robots.txt` a responder com HTTP `200`.
- [ ] Teste completo de criação de empresa em `https://nexohr.pt/create-account/` e login em `https://nexohr.pt/login/`.
