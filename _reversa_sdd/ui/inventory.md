# Inventário de Interface — Visor (`sandeco/reversa`)

> Telas reais extraídas e verificadas em `https://app.clanhr.com` (21+ rotas autenticadas) mapeadas para as units do projeto.

| # | Rota Analisada | Tela / Propósito | Unit Mapeada | Estado Observado |
|---|---|---|---|---|
| 1 | `/login`, `/recover-password`, `/create-account` | Autenticação, recuperação de senha e criação de conta | `autenticacao-e-sessao-unica` | Formulário email + password + banner lateral + seletor idioma 🟢 |
| 2 | `/company/account/subscription`, `/invoices`, `/company/account` | Subscrição (30 dias grátis), faturas e dados de faturação (NIF/NIPC, morada) | `gestao-de-empresas-e-vendas` | Trial ativo + botão comprar + edição faturação 🟢 |
| 3 | `/company/settings/general` | Filtros pré-definidos, menus do Meu Perfil, Mapa de KM (`0,36 €`) | `configuracoes-da-empresa` | 3 cards com botão EDITAR 🟢 |
| 4 | `/company/settings/working-days` | Dias de trabalho (Seg–Dom) e feriados como dia útil | `configuracoes-da-empresa` | Checkboxes + GUARDAR 🟢 |
| 5 | `/company/settings/holidays` e `/extra-days` | Feriados (Ano Novo, Sexta-feira Santa, Páscoa, etc.) e dias extra | `configuracoes-da-empresa` | Tabela + ADICIONAR FERIADO/DIA EXTRA 🟢 |
| 6 | `/company/settings/absences` e `/reminders` | Tipos de ausência (6 colunas) e alertas (Contrato, Aniversário) | `configuracoes-da-empresa` | Tabelas configuráveis 🟢 |
| 7 | `/company/messages` | Mensagens internas da empresa | `configuracoes-da-empresa` | Listagem vazia + NOVA MENSAGEM 🟢 |
| 8 | `/employees/list` e `/employees/profile/:uuid/*` | Diretório em cards, filtro por nome e perfil com 7 separadores | `colaboradores-e-equipas` | 7 sub-rotas inspecionadas 🟢 |
| 9 | `/teams/list` | Equipas em cards com contador de colaboradores e ações | `colaboradores-e-equipas` | Card `inicio` + ADICIONAR EQUIPA 🟢 |
| 10 | `/days-off` | Ausências com vistas Calendário, Cronograma e Lista + mapa anual | `ausencias-e-ferias` | Barra de filtro + 3 botões de ação 🟢 |
| 11 | `/reports/*` (5 sub-rotas) | Relatórios filtráveis e exportação CSV/Excel | `despesas-e-relatorios` | 5 relatórios dedicados 🟢 |
