# Fluxo de Navegação — Visor

```mermaid
flowchart TD
    Login["/login (Sessão Única)"] --> EmpList["/employees/list (Colaboradores)"]
    Login --> VendorPortal["/vendor/companies (Se can_sell_companies=1)"]
    EmpList --> EmpProfile["/employees/profile/:id (7 separadores)"]
    EmpList --> Teams["/teams/list (Equipas)"]
    EmpList --> DaysOff["/days-off (Ausências: Calendário / Cronograma / Lista)"]
    EmpList --> Reports["/reports/* (5 Relatórios + Exportar)"]
    EmpList --> Settings["/company/settings/general (Alertas, Ausências, Dias Extra, Feriados, Dias Trabalho, Gerais)"]
    EmpList --> Messages["/company/messages"]
    EmpList --> Account["/company/account/subscription (Subscrição, Faturas, Faturação)"]
```
