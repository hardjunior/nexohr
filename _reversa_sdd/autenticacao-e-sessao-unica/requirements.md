# Requisitos — autenticacao-e-sessao-unica

- **REQ-AUTH-01**: Login via email e senha verificada com `password_verify()` (Argon2id/Bcrypt). 🟢
- **REQ-AUTH-02 (Acesso Único)**: Apenas 1 sessão ativa por `user_id`. Novo login gera novo `session_token` (SHA-256 salvo em `users.active_session_token_hash` e `user_sessions`) e revoga qualquer sessão anterior (`revoked_at`, `revoke_reason='new_login'`). 🟡
- **REQ-AUTH-03**: Proteção contra força bruta (`failed_attempts >= 5` bloqueia temporariamente por 15 minutos). 🟡
- **REQ-AUTH-04**: Todos os formulários POST exigem token CSRF válido (`hash_equals`). 🟡
- **REQ-AUTH-05**: Cookies de sessão `HttpOnly`, `SameSite=Lax`, `use_strict_mode=1`, com regeneração de ID no login. 🟡
