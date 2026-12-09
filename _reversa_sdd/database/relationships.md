# Relacionamentos Detalhados — NexoHR

1. **Multi-Tenancy (`companies` 1:N `*)**: Todas as tabelas operacionais (`employees`, `teams`, `absences`, `expenses`, `holidays`, `absence_types`, `company_reminders`, `company_messages`, `invoices`) contêm `company_id NOT NULL` com `ON DELETE CASCADE` e índices compostos `(company_id, ...)` para queries rápidas e isolamento estrito.
2. **Permissão de Venda (`users` 1:N `companies` via `sold_by_user_id`)**: Regista qual vendedor (`can_sell_companies = 1`) comercializou cada empresa cliente, permitindo listar a sua carteira e gerir ativação/suspensão sem expor os colaboradores da empresa.
3. **Sessão Única (`users` 1:N `user_sessions` + coluna `active_session_token_hash`)**: Garante verificação O(1) em cada requisição HTTP através do `active_session_token_hash` em `users` sincronizado com a linha ativa de `user_sessions`.
4. **Hierarquia (`employees.manager_id` -> `employees.id`)**: Suporta o campo `Gestor` observado no perfil de cada colaborador.
