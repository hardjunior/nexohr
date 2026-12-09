<div class="nx-auth-shell">
    <div class="nx-auth-banner">
        <a href="/" style="display:inline-flex;align-items:center;gap:12px;margin-bottom:28px;color:#fff;text-decoration:none;">
            <svg width="36" height="36" viewBox="0 0 32 32" fill="none" aria-hidden="true">
                <rect x="2" y="2" width="28" height="28" rx="6" fill="#ffffff"/>
                <path d="M9 22V10L16 17L23 10V22" stroke="#00abc1" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            <strong style="font-size:24px;letter-spacing:0.05em;">NEXOHR</strong>
        </a>
        <h2 style="font-size:28px;font-weight:600;margin:0 0 14px;line-height:1.25;">Gestão de Pessoas Multi-Empresa com Acesso Único</h2>
        <p style="opacity:0.92;font-size:15px;max-width:420px;line-height:1.6;">
            Cada empresa gere autonomamente os seus colaboradores, férias, despesas e configurações com isolamento total na cloud e proteção contra sessões simultâneas.
        </p>
        <ul style="list-style:none;padding:0;margin:24px 0 0;display:grid;gap:10px;font-size:14px;opacity:0.95;">
            <li style="display:flex;align-items:center;gap:10px;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M20 6L9 17l-5-5"/></svg>
                Sessão única verificada em cada pedido HTTP
            </li>
            <li style="display:flex;align-items:center;gap:10px;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M20 6L9 17l-5-5"/></svg>
                Dados e relatórios estritamente isolados por empresa
            </li>
            <li style="display:flex;align-items:center;gap:10px;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M20 6L9 17l-5-5"/></svg>
                Portal comercial dedicado para venda e ativação de contas
            </li>
        </ul>
    </div>

    <div class="nx-auth-form-pane">
        <h1 style="font-size:26px;font-weight:700;margin:0 0 8px;">Bem-vindo ao NexoHR</h1>
        <p style="color:var(--color-text-secondary);margin:0 0 24px;">Login seguro com sessão única ativa por utilizador.</p>

        <?php if (!empty($notice)): ?>
            <div class="nx-alert nx-alert-<?= e($notice['type']) ?>"><?= e($notice['message']) ?></div>
        <?php endif; ?>
        <?php require __DIR__ . '/../../partials/flash.php'; ?>

        <form method="post" action="/login">
            <?= csrf_field() ?>
            <div class="nx-field">
                <label for="email">O seu email</label>
                <input class="nx-input" id="email" type="email" name="email" required autofocus autocomplete="email" placeholder="nome@empresa.com">
            </div>
            <div class="nx-field">
                <label for="password">Palavra-passe</label>
                <input class="nx-input" id="password" type="password" name="password" required autocomplete="current-password" placeholder="Introduza a sua palavra-passe">
            </div>
            <button type="submit" class="nx-btn nx-btn-teal" style="width:100%;padding:12px;">Entrar no Portal</button>
        </form>

        <div style="margin-top:20px;display:flex;justify-content:space-between;align-items:center;font-size:13px;color:var(--color-text-secondary);flex-wrap:wrap;gap:8px;">
            <span>Ainda não tem empresa registada? <a href="/create-account">Criar conta</a></span>
            <a href="/">← Página Inicial</a>
        </div>
    </div>
</div>
