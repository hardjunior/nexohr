# Domínio e Regras de Negócio — NexoHR

> Gerado pelo **Detective** (`sandeco/reversa`). Escala de confiança: 🟢 Confirmado | 🟡 Inferido | 🔴 Lacuna.

## Glossário do Domínio
- **Empresa (Tenant)**: Organização isolada que gere os seus próprios colaboradores, equipas, ausências, despesas e configurações. 🟢
- **Colaborador**: Pessoa vinculada a uma empresa com ficha dividida em 7 separadores: Informação Pessoal, Informação Profissional, Documentos, Ausências, Grupos, Despesas e Conta. 🟢
- **Equipa / Grupo**: Agrupamento lógico de colaboradores dentro de uma empresa para filtragem e mapa de férias. 🟢
- **Tipo de Ausência**: Regra configurável por empresa (ex.: Férias, Dia de nojo, Falta escolar, Assistência à família, Licença) com limite de dias, período (`dias` ou `horas`), marcação (`dias úteis` vs `trabalho e descanso`), inclusão de subsídio de alimentação e remuneração. 🟢
- **Dias de Trabalho & Feriados**: Calendário laboral semanal (Seg–Dom) e flag "Considerar feriados como dia de trabalho", além de feriados nacionais/regionais recorrentes e dias extra. 🟢
- **Mapa de KM**: Reembolso por quilometragem com preço unitário configurável por empresa (padrão observado: `0,36 €`). 🟢
- **Vendedor / Permissão de Venda (`can_sell_companies`)**: Utilizador autorizado pela plataforma a criar/vender contas de empresa, atribuir planos, ativar/suspender subscrições e gerir a sua carteira de clientes sem aceder aos dados privados de RH das empresas vendidas. 🟡
- **Acesso Único (Single Active Session)**: Política de segurança que garante que apenas 1 sessão autenticada por utilizador permanece válida a qualquer instante. 🟡

## Regras de Negócio Principais
1. **RN-01 (Isolamento Multi-Tenant)**: Todo registo de colaborador, equipa, ausência, despesa, mensagem, feriado, configuração e relatório pertence a exatamente uma `company_id`. Utilizadores de uma empresa jamais visualizam ou alteram dados de outra empresa. 🟢/🟡
2. **RN-02 (Acesso Único por Sessão)**: Ao autenticar com sucesso, o sistema gera novo token criptográfico de sessão, regenera o `PHPSESSID` e revoga qualquer sessão anterior daquele utilizador na tabela `user_sessions`. Pedidos com o token antigo são imediatamente terminados. 🟡
3. **RN-03 (Permissão de Venda vs Gestão Interna)**: Utilizadores com `can_sell_companies = 1` acedem ao Portal Comercial (`/vendor/companies`) para vender/provisionar empresas e controlar planos, limites e estado de subscrição (`trial`, `active`, `suspended`, `expired`). Dentro de cada empresa, apenas utilizadores vinculados àquela `company_id` com papel adequado (`company_admin`, `hr_manager`, `team_manager`, `employee`) gerem a empresa. 🟡
4. **RN-04 (Subscrição e Bloqueio por Expiração)**: Empresas em `trial` (30 dias grátis) ou `active` operam dentro do `max_employees` do plano. Quando `suspended` ou `expired`, o login é bloqueado ou restringido à página de subscrição/faturação. 🟢/🟡
5. **RN-05 (Cálculo de Dias Úteis em Ausências)**: A duração efetiva de uma ausência desconta dias de folga semanais e feriados aplicáveis, exceto quando o tipo de ausência marca "Dias de trabalho e de descanso" ou a empresa ativa "Considerar feriados como dia de trabalho". 🟢
6. **RN-06 (Configurações Gerais da Empresa)**: Controlam visibilidade de filtros pré-definidos (`Estado`), secções do menu "Meu Perfil" (`Informação pessoal`, `Despesas`, `Documentos`) e `Preço por km`. 🟢
