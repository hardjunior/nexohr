# Diagrama C4 — Componentes (Nível 3)

```mermaid
flowchart LR
    Router["Router"] --> Pipeline["PipelineOrchestrator"]
    Pipeline --> Guards["Guards: SingleSession + CSRF + RateLimit + TenantPolicy"]
    Guards --> AuthO["AuthOrchestrator"]
    Guards --> VendorO["VendorOrchestrator"]
    Guards --> SettingsO["SettingsOrchestrator"]
    Guards --> EmpO["EmployeeOrchestrator"]
    Guards --> AbsO["AbsenceOrchestrator"]
    Guards --> ExpO["ExpenseOrchestrator"]
    Guards --> RepO["ReportOrchestrator"]
    AuthO & VendorO & SettingsO & EmpO & AbsO & ExpO & RepO --> Repos["PDO Repositories"]
    Repos --> View["TemplateRenderer (layouts/ + pages/)"]
```
