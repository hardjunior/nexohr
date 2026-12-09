# Diagrama C4 — Containers (Nível 2)

```mermaid
flowchart TB
    Browser["Browser Web<br/>(HTML5 + CSS Próprio + Vanilla JS)"]
    WebApp["Aplicação Web PHP 8.2+<br/>(Front Controller + PipelineOrchestrator + Template Engine)"]
    DB[("MySQL 8.0<br/>InnoDB Multi-Tenant + user_sessions + audit_logs")]

    Browser -->|"HTTPS / Cookies HttpOnly + CSRF"| WebApp
    WebApp -->|"PDO Prepared Statements<br/>(Isolado por company_id)"| DB
```
