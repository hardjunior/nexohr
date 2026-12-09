# ERD Completo — NexoHR (MySQL 8.0 Multi-Tenant)

> Gerado pelo **Data Master** (`sandeco/reversa`). Entidades inferidas das 21+ rotas analisadas 🟡 + segurança de sessão única e permissão de venda.

```mermaid
erDiagram
    PLANS ||--o{ COMPANIES : "defines limits"
    USERS ||--o{ COMPANIES : "sells (sold_by_user_id)"
    COMPANIES ||--o{ USERS : "employs / scopes"
    USERS ||--o{ USER_SESSIONS : "enforces single session"
    COMPANIES ||--o{ COMPANY_SETTINGS : "1:1 config"
    COMPANIES ||--o{ TEAMS : "has"
    COMPANIES ||--o{ EMPLOYEES : "has"
    TEAMS ||--o{ TEAM_MEMBERS : "groups"
    EMPLOYEES ||--o{ TEAM_MEMBERS : "belongs to"
    EMPLOYEES ||--o| USERS : "optional login"
    EMPLOYEES ||--o{ EMPLOYEES : "manager_id"
    COMPANIES ||--o{ ABSENCE_TYPES : "configures"
    COMPANIES ||--o{ HOLIDAYS : "configures"
    COMPANIES ||--o{ ABSENCES : "tracks"
    ABSENCE_TYPES ||--o{ ABSENCES : "classifies"
    EMPLOYEES ||--o{ ABSENCES : "requests"
    COMPANIES ||--o{ EXPENSES : "tracks"
    EMPLOYEES ||--o{ EXPENSES : "submits"
    COMPANIES ||--o{ COMPANY_MESSAGES : "publishes"
    COMPANIES ||--o{ COMPANY_REMINDERS : "schedules"
    COMPANIES ||--o{ INVOICES : "billed"
    COMPANIES ||--o{ AUDIT_LOGS : "audits"
```
