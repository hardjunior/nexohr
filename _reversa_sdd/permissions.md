# Matriz de Permissões (RBAC + Multi-Tenant + Venda)

> Gerado pelo **Detective** (`sandeco/reversa`). Observado no sistema de origem em `/employees/profile/*/employee-account`: papéis `Administrador`, `Gestor`, `Recursos Humanos` 🟢; estendido com `platform_owner` e `vendor` para permissão de venda e acesso único 🟡.

## Papéis do Sistema
| Papel | Escopo | Descrição |
|-------|--------|-----------|
| `platform_owner` | Global | Gere planos comerciais, vendedores/parceiros e todas as empresas da plataforma. |
| `vendor` | Carteira (`sold_by_user_id`) | Tem `can_sell_companies = 1`. Vende/cria empresas, define plano/validade, ativa/suspende acesso comercial. Sem acesso a dados íntimos de colaboradores. |
| `company_admin` | `company_id` | Gere integralmente a sua empresa: configurações gerais, faturação, colaboradores, equipas, ausências, despesas e permissões internas. |
| `hr_manager` | `company_id` | Gere colaboradores, contratos, documentos, férias/ausências, relatórios e mensagens da empresa. |
| `team_manager` | `company_id` (Equipa) | Aprova/rejeita ausências e despesas dos seus subordinados diretos (`manager_id`). |
| `employee` | Próprio registo | Consulta e edita o próprio perfil (conforme toggles em `/company/settings/general`), agenda ausências e regista despesas/KM. |

## Matriz de Capacidades
| Capacidade / Módulo | `platform_owner` | `vendor` | `company_admin` | `hr_manager` | `team_manager` | `employee` |
|---|:---:|:---:|:---:|:---:|:---:|:---:|
| Gerir Planos & Vendedores | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ |
| Vender / Criar Empresa Cliente (`can_sell_companies`) | ✅ | ✅ | ❌ (ou se delegado) | ❌ | ❌ | ❌ |
| Ativar / Suspender Subscrição de Empresa Vendida | ✅ | ✅ (próprias vendas) | ❌ | ❌ | ❌ | ❌ |
| Configurações da Empresa (`/company/settings/*`) | ✅ | ❌ | ✅ | ✅ (parcial) | ❌ | ❌ |
| Dados de Faturação & Subscrição (`/company/account/*`) | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ |
| Colaboradores (Listar / Criar / Editar) | ❌ (privacidade) | ❌ | ✅ | ✅ | 👁️ Equipa | 👁️ Próprio |
| Equipas / Grupos | ❌ | ❌ | ✅ | ✅ | 👁️ | 👁️ |
| Ausências (Agendar / Aprovar) | ❌ | ❌ | ✅ / ✅ | ✅ / ✅ | ✅ / ✅ (equipa) | ✅ / ❌ |
| Despesas & Mapa KM (Registar / Aprovar) | ❌ | ❌ | ✅ / ✅ | ✅ / ✅ | ✅ / ✅ (equipa) | ✅ / ❌ |
| Exportar Relatórios | ❌ | ❌ | ✅ | ✅ | 👁️ Equipa | ❌ |
| Encerrar / Auditar Sessão Única | ✅ | Própria | Própria + Empresa | Própria | Própria | Própria |
