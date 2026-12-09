<div class="nx-auth-shell">
    <div class="nx-auth-banner">
        <a href="/" style="display:inline-flex;align-items:center;gap:12px;margin-bottom:28px;color:#fff;text-decoration:none;">
            <svg width="36" height="36" viewBox="0 0 32 32" fill="none" aria-hidden="true">
                <rect x="2" y="2" width="28" height="28" rx="6" fill="#ffffff"/>
                <path d="M9 22V10L16 17L23 10V22" stroke="#00abc1" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            <strong style="font-size:24px;letter-spacing:0.05em;">NEXOHR</strong>
        </a>
        <h2 style="font-size:28px;font-weight:600;margin:0 0 14px;">Configuração Inicial de Produção</h2>
        <p style="opacity:0.92;font-size:15px;max-width:420px;line-height:1.6;">
            Nenhum utilizador estático foi pré-criado por segurança. Defina agora o Administrador Principal da Plataforma para começar a gerir planos, vendedores e empresas clientes.
        </p>
    </div>

    <div class="nx-auth-form-pane">
        <h1 style="font-size:26px;font-weight:700;margin:0 0 8px;">Criar Administrador da Plataforma</h1>
        <p style="color:var(--color-text-secondary);margin:0 0 24px;">Esta página fica bloqueada automaticamente após a criação do primeiro utilizador.</p>

        <?php require __DIR__ . '/../../partials/flash.php'; ?>

        <form method="post" action="/setup">
            <?= csrf_field() ?>
            <input type="hidden" name="setup_token" value="<?= e($setupToken ?? '') ?>">
            <div class="nx-field">
                <label for="name">Nome Completo *</label>
                <input class="nx-input" id="name" name="name" required autofocus placeholder="Ex: Administrador Geral">
            </div>
            <div class="nx-field">
                <label for="email">Email do Administrador *</label>
                <input class="nx-input" id="email" type="email" name="email" required placeholder="admin@seu-dominio.com">
            </div>
            <div class="nx-field">
                <label for="password">Palavra-passe Forte (mín. 10 caracteres) *</label>
                <input class="nx-input" id="password" type="password" name="password" minlength="10" required>
            </div>
            <div class="nx-field">
                <label for="password_confirm">Confirmar Palavra-passe *</label>
                <input class="nx-input" id="password_confirm" type="password" name="password_confirm" minlength="10" required>
            </div>
            <button type="submit" class="nx-btn nx-btn-amber" style="width:100%;padding:12px;">Concluir Instalação e Entrar</button>
        </form>
    </div>
</div>
