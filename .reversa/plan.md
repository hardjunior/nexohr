# Plano de Exploração e Reconstrução — NexoHR (Reversa de ClanHR)

> Baseado no framework `sandeco/reversa` v1.3.6.
> Origem analisada: `https://app.clanhr.com` (autenticação verificada em `/company/settings/general` e 21+ rotas).

---

## Fase 1: Reconhecimento 🔍
- [x] ✅ **Scout** — Mapeamento de rotas SPA, menus e submenus autenticados do ClanHR
- [x] ✅ **Visor** — Captura e inventário visual das telas principais e fluxos de navegação
- [x] ✅ **Design System** — Extração de tokens CSS (`app.2f63d8ade2a8ec726652.css`: paleta, tipografia, raios, sombras, breakpoints)

## Fase 2: Escavação & Interpretação 🧠
- [x] ✅ **Detective** — Regras de negócio implícitas, máquina de estados, RBAC multi-tenant + permissão de venda + sessão única
- [x] ✅ **Data Master** — Modelagem MySQL multi-tenant (`companies`, `users`, `user_sessions`, `plans`, `company_subscriptions`, `employees`, `teams`, `absences`, `expenses`, `company_settings`, `holidays`, `audit_logs`)
- [x] ✅ **Architect** — Diagramas C4 e arquitetura PHP Orchestrator

## Fase 3: Geração 📝
- [x] ✅ **Writer** — Specs SDD por módulo (`autenticacao-e-sessao-unica`, `gestao-de-empresas-e-vendas`, `configuracoes-da-empresa`, `colaboradores-e-equipas`, `ausencias-e-ferias`, `despesas-e-relatorios`)

## Fase 4: Reconstrução (PHP + MySQL + Template Próprio) 🛠️
- [x] ✅ **Reconstructor** — Schema MySQL + Seeds + Núcleo Orchestrator + Segurança (Sessão Única, CSRF, RBAC, Tenant Isolation) + Template Responsivo + Módulos
