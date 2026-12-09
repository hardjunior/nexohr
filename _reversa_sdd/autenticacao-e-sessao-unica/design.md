# Design — autenticacao-e-sessao-unica

- `AuthOrchestrator::login()` coordena: `RateLimiter -> CredentialVerify -> SingleSessionEnforcer -> AuditLogger -> RedirectByRole`.
- `SingleSessionGuard::handle()` corre antes de qualquer rota protegida: compara `hash('sha256', $_SESSION['session_token'])` com `users.active_session_token_hash` e verifica timeout de inatividade. Se divergir, destrói a sessão atual e redireciona para `/login?reason=session_replaced`.
