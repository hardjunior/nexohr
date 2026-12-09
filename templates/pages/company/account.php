<section class="nx-hero">
    <div class="nx-container"><div class="nx-hero-top"><h1>Conta</h1></div></div>
    <?php require __DIR__ . '/../../partials/account_tabs.php'; ?>
</section>

<main class="nx-main">
    <div class="nx-container">
        <?php require __DIR__ . '/../../partials/flash.php'; ?>

        <?php if ($tab === 'subscription'): ?>
            <div class="nx-card" style="text-align:center;padding:36px 24px;">
                <h2 style="font-weight:400;margin-top:0;">
                    <?= $company['subscription_status'] === 'trial' ? 'A sua conta ainda está em teste' : 'Subscrição: ' . e($company['plan_name']) ?>
                </h2>
                <p style="color:var(--color-text-secondary);">
                    Estado: <strong><?= e(strtoupper($company['subscription_status'])) ?></strong> •
                    Colaboradores ativos: <strong><?= (int) $company['active_employees_count'] ?> / <?= (int) $company['max_employees'] ?></strong>
                </p>
                <form method="post" action="/company/account/subscription" style="display:inline-flex;gap:10px;align-items:center;margin-top:12px;">
                    <?= csrf_field() ?>
                    <select class="nx-select" name="plan_id" style="width:auto;">
                        <?php foreach ($plans as $p): ?>
                            <option value="<?= (int) $p['id'] ?>" <?= (int) $p['id'] === (int) $company['plan_id'] ? 'selected' : '' ?>>
                                <?= e($p['name']) ?> (<?= format_money($p['price_monthly']) ?>/mês • <?= (int) $p['max_employees'] ?> colab.)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="nx-btn nx-btn-amber">Atualizar Plano</button>
                </form>
            </div>
        <?php elseif ($tab === 'invoices'): ?>
            <div class="nx-card">
                <div class="nx-card-head"><h2 class="nx-card-title">Minhas Faturas</h2></div>
                <?php if (empty($invoices)): ?>
                    <p style="color:var(--color-text-muted);">Sem faturas emitidas até ao momento.</p>
                <?php else: ?>
                    <table class="nx-table">
                        <thead><tr><th>Fatura</th><th>Plano</th><th>Valor</th><th>Estado</th><th>Emitida em</th></tr></thead>
                        <tbody>
                            <?php foreach ($invoices as $inv): ?>
                            <tr>
                                <td><?= e($inv['invoice_number']) ?></td>
                                <td><?= e($inv['plan_name']) ?></td>
                                <td><?= format_money($inv['amount']) ?></td>
                                <td><span class="nx-badge nx-badge-success"><?= e($inv['status']) ?></span></td>
                                <td><?= e($inv['issued_at']) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="nx-card">
                <div class="nx-card-head">
                    <h2 class="nx-card-title">Dados de Faturação</h2>
                    <button type="button" class="nx-btn nx-btn-teal nx-btn-sm" data-toggle-target="edit-billing">Alterar</button>
                </div>
                <div class="nx-form-grid">
                    <div>
                        <p><strong>Empresa:</strong> <?= e($company['name']) ?></p>
                        <p><strong>NIF/NIPC:</strong> <?= e($company['tax_id'] ?: '-') ?></p>
                        <p><strong>Email:</strong> <?= e($company['billing_email'] ?: '-') ?></p>
                    </div>
                    <div>
                        <p><strong>Morada da empresa:</strong> <?= e($company['billing_address'] ?: '-') ?></p>
                        <p><strong>País:</strong> <?= e($company['country'] ?: 'Portugal') ?></p>
                    </div>
                </div>
                <form id="edit-billing" method="post" action="/company/account" style="display:none;margin-top:18px;border-top:1px solid var(--color-border);padding-top:16px;">
                    <?= csrf_field() ?>
                    <div class="nx-form-grid">
                        <div class="nx-field"><label>Empresa</label><input class="nx-input" name="name" value="<?= e($company['name']) ?>" required></div>
                        <div class="nx-field"><label>NIF/NIPC</label><input class="nx-input" name="tax_id" value="<?= e($company['tax_id']) ?>"></div>
                        <div class="nx-field"><label>Email</label><input class="nx-input" type="email" name="billing_email" value="<?= e($company['billing_email']) ?>"></div>
                        <div class="nx-field"><label>Morada</label><input class="nx-input" name="billing_address" value="<?= e($company['billing_address']) ?>"></div>
                        <div class="nx-field"><label>País</label><input class="nx-input" name="country" value="<?= e($company['country']) ?>"></div>
                    </div>
                    <button type="submit" class="nx-btn nx-btn-amber">Guardar Dados</button>
                </form>
            </div>
        <?php endif; ?>
    </div>
</main>
