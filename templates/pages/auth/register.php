<div class="nx-auth-shell">
    <div class="nx-auth-banner">
        <h2 style="font-size:26px;font-weight:300;margin:0 0 14px;">Comece a gerir a sua empresa hoje</h2>
        <p style="opacity:0.9;font-size:15px;max-width:420px;">
            Provisionamento imediato do seu ambiente isolado com 30 dias grátis, configurações de férias, feriados, mapa de KM e controlo de acesso único.
        </p>
    </div>

    <div class="nx-auth-form-pane">
        <h1 style="font-size:24px;font-weight:600;margin:0 0 8px;">Criar Empresa</h1>
        <p style="color:var(--color-text-secondary);margin:0 0 20px;">Registe a sua empresa e torne-se o administrador principal.</p>

        <?php require __DIR__ . '/../../partials/flash.php'; ?>

        <form method="post" action="/create-account">
            <?= csrf_field() ?>
            <div class="nx-field">
                <label>Nome da Empresa *</label>
                <input class="nx-input" type="text" name="company_name" required>
            </div>
            <div class="nx-field">
                <label>NIF / NIPC / CNPJ</label>
                <input class="nx-input" type="text" name="tax_id">
            </div>
            <div class="nx-field">
                <label>Plano Inicial</label>
                <select class="nx-select" name="plan_id">
                    <?php foreach ($plans as $plan): ?>
                        <option value="<?= (int) $plan['id'] ?>" <?= (int) ($selectedPlanId ?? 1) === (int) $plan['id'] ? 'selected' : '' ?>>
                            <?= e($plan['name']) ?> (até <?= (int) $plan['max_employees'] ?> colaboradores — <?= format_money($plan['price_monthly']) ?>/mês)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="nx-field">
                <label>Seu Nome Completo *</label>
                <input class="nx-input" type="text" name="admin_name" required>
            </div>
            <div class="nx-field">
                <label>Email de Acesso *</label>
                <input class="nx-input" type="email" name="email" required>
            </div>
            <div class="nx-field">
                <label>Palavra-passe (mín. 8 caracteres) *</label>
                <input class="nx-input" type="password" name="password" minlength="8" required>
            </div>
            <button type="submit" class="nx-btn nx-btn-amber" style="width:100%;padding:12px;">Criar Empresa</button>
        </form>

        <p style="margin-top:16px;font-size:13px;">Já tem conta? <a href="/login">Entrar aqui</a></p>
    </div>
</div>
