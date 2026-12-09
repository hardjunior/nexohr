# Máquinas de Estado — NexoHR

> Gerado pelo **Detective** (`sandeco/reversa`).

## 1. Sessão Única do Utilizador (`user_sessions`)
```mermaid
stateDiagram-v2
    [*] --> Active : Login válido (gera token SHA-256 + regenera PHPSESSID)
    Active --> RevokedByNewLogin : Novo login do mesmo user_id em outro navegador/IP
    Active --> RevokedByLogout : Utilizador clica Encerrar Sessão
    Active --> Expired : Inatividade > SESSION_TTL
    RevokedByNewLogin --> [*] : Middleware destrói sessão local e redireciona /login
    RevokedByLogout --> [*]
    Expired --> [*]
```

## 2. Subscrição / Venda de Empresa (`companies.subscription_status`)
```mermaid
stateDiagram-v2
    [*] --> Trial : Registo self-service ou venda inicial (30 dias grátis)
    Trial --> Active : Pagamento / Ativação pelo Vendedor ou Platform Owner
    Trial --> Expired : Fim do período trial sem conversão
    Active --> Suspended : Suspensão comercial pelo Vendedor / Falta de pagamento
    Suspended --> Active : Reativação comercial
    Active --> Expired : Data fim atingida sem renovação
    Expired --> Active : Renovação de plano
```

## 3. Pedido de Ausência (`absences.status`)
```mermaid
stateDiagram-v2
    [*] --> Pending : Colaborador agenda ausência
    Pending --> Approved : Gestor / RH / Admin aprova
    Pending --> Rejected : Gestor / RH / Admin rejeita
    Pending --> Cancelled : Colaborador cancela antes da aprovação
    Approved --> Cancelled : RH / Admin cancela
```

## 4. Registo de Despesa / Mapa de KM (`expenses.status`)
```mermaid
stateDiagram-v2
    [*] --> Pending : Colaborador submete despesa ou trajeto KM
    Pending --> Approved : Gestor / RH / Admin aprova
    Pending --> Rejected : Gestor / RH / Admin rejeita
    Approved --> Paid : Financeiro / Admin marca como reembolsada
```
