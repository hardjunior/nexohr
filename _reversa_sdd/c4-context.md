# Diagrama C4 — Contexto (Nível 1)

```mermaid
flowchart LR
    Owner["Platform Owner<br/>(Gere planos & vendedores)"]
    Vendor["Vendedor / Parceiro<br/>(Permissão de Venda)"]
    Admin["Admin da Empresa<br/>(Gere a sua empresa)"]
    Employee["Gestor / Colaborador<br/>(Férias, Despesas, Perfil)"]

    System["NexoHR SaaS<br/>(PHP 8.2+ Orchestrator + MySQL 8)"]
    Mail["Serviço SMTP / Alertas<br/>(Notificações de contratos & aniversários)"]

    Owner -->|"Configura planos e ativa vendedores"| System
    Vendor -->|"Vende e provisiona acessos de empresas"| System
    Admin -->|"Configura empresa, equipas, feriados, faturação"| System
    Employee -->|"Marca ausências, regista despesas/KM"| System
    System -->|"Envia alertas agendados"| Mail
```
