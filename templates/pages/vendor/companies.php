<section class="nx-hero">
    <div class="nx-container">
        <div class="nx-hero-top">
            <h1>Portal de Vendas &amp; Empresas Clientes</h1>
            <div class="nx-hero-actions">
                <button type="button" class="nx-btn nx-btn-amber" data-toggle-target="sell-company-box">Vender / Criar Empresa</button>
                <?php if ($isOwner): ?>
                    <button type="button" class="nx-btn nx-btn-white" data-toggle-target="new-vendor-box">Novo Vendedor</button>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<main class="nx-main">
    <div class="nx-container">
        <?php require __DIR__ . '/../../partials/flash.php'; ?>

        <div id="sell-company-box" class="nx-card" style="display:none;">
            <div class="nx-card-head">
                <h2 class="nx-card-title">Provisionar Nova Empresa (Permissão de Venda)</h2>
            </div>
            <form method="post" action="/vendor/companies">
                <?= csrf_field() ?>
                <div class="nx-form-grid">
                    <div class="nx-field">
                        <label>Nome da Empresa *</label>
                        <input class="nx-input" type="text" name="company_name" required>
                    </div>
                    <div class="nx-field">
                        <label>NIF / NIPC</label>
                        <input class="nx-input" type="text" name="tax_id">
                    </div>
                    <div class="nx-field">
                        <label>Plano Comercial *</label>
                        <select class="nx-select" name="plan_id">
                            <?php foreach ($plans as $plan): ?>
                                <option value="<?= (int) $plan['id'] ?>">
                                    <?= e($plan['name']) ?> — <?= format_money($plan['price_monthly']) ?>/mês (<?= (int) $plan['max_employees'] ?> colab.)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="nx-field">
                        <label>Estado Inicial</label>
                        <select class="nx-select" name="subscription_status">
                            <option value="active">Ativo (Pago)</option>
                            <option value="trial">Teste 30 Dias</option>
                        </select>
                    </div>
                    <div class="nx-field">
                        <label>Nome do Administrador da Empresa *</label>
                        <input class="nx-input" type="text" name="admin_name" required>
                    </div>
                    <div class="nx-field">
                        <label>Email do Administrador *</label>
                        <input class="nx-input" type="email" name="admin_email" required>
                    </div>
                    <div class="nx-field">
                        <label>Senha Inicial (mín. 8) *</label>
                        <input class="nx-input" type="password" name="admin_password" minlength="8" required>
                    </div>
                </div>
                <button type="submit" class="nx-btn nx-btn-amber">Concluir Venda &amp; Provisionar Acesso</button>
            </form>
        </div>

        <?php if ($isOwner): ?>
        <div id="new-vendor-box" class="nx-card" style="display:none;">
            <div class="nx-card-head">
                <h2 class="nx-card-title">Autorizar Novo Vendedor / Revendedor</h2>
            </div>
            <form method="post" action="/vendor/vendors">
                <?= csrf_field() ?>
                <div class="nx-form-grid">
                    <div class="nx-field"><label>Nome *</label><input class="nx-input" name="name" required></div>
                    <div class="nx-field"><label>Email *</label><input class="nx-input" type="email" name="email" required></div>
                    <div class="nx-field"><label>Senha *</label><input class="nx-input" type="password" name="password" minlength="8" required></div>
                </div>
                <button type="submit" class="nx-btn nx-btn-teal">Criar Vendedor</button>
            </form>
        </div>
        <?php endif; ?>

        <div class="nx-card">
            <div class="nx-card-head">
                <h2 class="nx-card-title">Empresas Geridas / Vendidas (Isolamento de Dados de RH Preservar-Privacidade)</h2>
            </div>
            <table class="nx-table">
                <thead>
                    <tr>
                        <th>Empresa</th>
                        <th>NIF</th>
                        <th>Plano</th>
                        <th>Colaboradores</th>
                        <th>Vendedor</th>
                        <th>Estado</th>
                        <th>Controlo Comercial</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($companies as $comp): ?>
                        <tr>
                            <td><strong><?= e($comp['name']) ?></strong><br><small style="color:var(--color-text-muted);"><?= e($comp['billing_email']) ?></small></td>
                            <td><?= e($comp['tax_id'] ?: '-') ?></td>
                            <td><?= e($comp['plan_name']) ?> (<?= format_money($comp['price_monthly']) ?>)</td>
                            <td><?= (int) $comp['employees_count'] ?> / <?= (int) $comp['max_employees'] ?></td>
                            <td><?= e($comp['vendor_name'] ?: 'Direct') ?></td>
                            <td>
                                <?php $st = $comp['subscription_status']; ?>
                                <span class="nx-badge <?= $st === 'active' ? 'nx-badge-success' : ($st === 'trial' ? 'nx-badge-warn' : 'nx-badge-danger') ?>"><?= e($st) ?></span>
                            </td>
                            <td>
                                <form method="post" action="/vendor/companies/<?= (int) $comp['id'] ?>/access" style="display:flex;gap:6px;align-items:center;">
                                    <?= csrf_field() ?>
                                    <select name="plan_id" class="nx-select" style="width:auto;padding:5px 8px;font-size:12px;">
                                        <?php foreach ($plans as $plan): ?>
                                            <option value="<?= (int) $plan['id'] ?>" <?= (int) $plan['id'] === (int) $comp['plan_id'] ? 'selected' : '' ?>><?= e($plan['name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <select name="subscription_status" class="nx-select" style="width:auto;padding:5px 8px;font-size:12px;">
                                        <option value="active" <?= $st === 'active' ? 'selected' : '' ?>>Ativo</option>
                                        <option value="trial" <?= $st === 'trial' ? 'selected' : '' ?>>Teste</option>
                                        <option value="suspended" <?= $st === 'suspended' ? 'selected' : '' ?>>Suspenso</option>
                                        <option value="expired" <?= $st === 'expired' ? 'selected' : '' ?>>Expirado</option>
                                    </select>
                                    <button type="submit" class="nx-btn nx-btn-teal nx-btn-sm">Aplicar</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($isOwner && !empty($vendors)): ?>
        <div class="nx-card">
            <div class="nx-card-head"><h2 class="nx-card-title">Equipa Comercial com Permissão de Venda</h2></div>
            <table class="nx-table">
                <thead><tr><th>Nome</th><th>Email</th><th>Papel</th><th>Empresas Vendidas</th><th>Permissão de Venda</th></tr></thead>
                <tbody>
                    <?php foreach ($vendors as $v): ?>
                    <tr>
                        <td><?= e($v['name']) ?></td>
                        <td><?= e($v['email']) ?></td>
                        <td><?= e($v['role']) ?></td>
                        <td><?= (int) $v['sold_count'] ?></td>
                        <td>
                            <?php if ($v['role'] === 'vendor'): ?>
                            <form method="post" action="/vendor/vendors/<?= (int) $v['id'] ?>/toggle" style="display:flex;gap:10px;align-items:center;">
                                <?= csrf_field() ?>
                                <label><input type="checkbox" name="can_sell_companies" <?= (int) $v['can_sell_companies'] ? 'checked' : '' ?>> Pode Vender</label>
                                <label><input type="checkbox" name="is_active" <?= (int) $v['is_active'] ? 'checked' : '' ?>> Ativo</label>
                                <button type="submit" class="nx-btn nx-btn-outline nx-btn-sm">Guardar</button>
                            </form>
                            <?php else: ?>
                                <span class="nx-badge nx-badge-success">Global</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</main>
