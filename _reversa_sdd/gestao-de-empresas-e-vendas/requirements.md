# Requisitos — gestao-de-empresas-e-vendas

- **REQ-EMP-SALES-01**: Utilizadores com `can_sell_companies = 1` (`platform_owner` ou `vendor`) podem criar/vender novas empresas clientes, definindo plano, data de validade, limite de colaboradores e permissões de módulos. 🟡
- **REQ-EMP-SALES-02**: Cada empresa gere exclusivamente os seus próprios dados (`company_id` isolado), podendo editar subscrição, consultar faturas e atualizar dados de faturação (Empresa, NIF/NIPC, Email, Morada) conforme `/company/account*`. 🟢
- **REQ-EMP-SALES-03**: Vendedor pode ativar, suspender ou renovar empresas da sua carteira (`sold_by_user_id`), sem aceder aos dados privados dos colaboradores dessa empresa. 🟡
