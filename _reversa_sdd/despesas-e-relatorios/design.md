# Design — despesas-e-relatorios

- `ExpenseOrchestrator` gere despesas e cálculo automático de KM + aprovação.
- `ReportOrchestrator` executa consultas agregadas isoladas por `company_id` e exporta CSV UTF-8 BOM para Excel.
