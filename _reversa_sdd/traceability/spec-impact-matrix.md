# Spec Impact Matrix

| Componente Origem | Impacta | Motivo |
|---|---|---|
| `SingleSessionGuard` | Todas as rotas autenticadas | Garante acesso único invalidando sessões antigas na BD |
| `TenantScope / PermissionPolicy` | Todos os Orquestradores de Domínio | Garante isolamento por `company_id` e separação entre Venda (`vendor`) e Gestão Interna (`company_admin`) |
| `company_settings.km_price` | `ExpenseOrchestrator` | Calcula o valor de reembolso no Mapa de KM |
| `company_settings.work_*` & `holidays` | `AbsenceOrchestrator` | Calcula dias úteis efetivos nas marcações de férias/ausências |
| `plans.max_employees` | `EmployeeOrchestrator` | Bloqueia criação acima da quota contratada pela empresa |
