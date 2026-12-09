# Design — gestao-de-empresas-e-vendas

- `VendorOrchestrator`: gere carteira de vendas (`/vendor/companies`, criar empresa + admin inicial, alternar `trial/active/suspended`, gerar fatura inicial).
- `CompanyOrchestrator`: gere `/company/account/subscription`, `/company/account/invoices` e `/company/account` (dados de faturação) estritamente para o `company_id` da sessão.
