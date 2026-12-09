<?php use App\Core\PermissionPolicy; $canApprove = PermissionPolicy::allows(current_user(), 'expenses.approve'); ?>
<section class="nx-hero">
    <div class="nx-container">
        <div class="nx-hero-top">
            <h1>Despesas &amp; Mapa de KM</h1>
            <div class="nx-hero-actions">
                <button type="button" class="nx-btn nx-btn-amber" data-toggle-target="new-expense-box">Registar Despesa / KM</button>
            </div>
        </div>
    </div>
</section>

<main class="nx-main">
    <div class="nx-container">
        <?php require __DIR__ . '/../../partials/flash.php'; ?>

        <div id="new-expense-box" class="nx-card" style="display:none;" data-km-rate="<?= e($settings['km_price']) ?>">
            <div class="nx-card-head"><h2 class="nx-card-title">Registar Despesa (Taxa KM da Empresa: <?= format_money($settings['km_price']) ?>/km)</h2></div>
            <form method="post" action="/expenses">
                <?= csrf_field() ?>
                <div class="nx-form-grid">
                    <?php if ($canApprove): ?>
                    <div class="nx-field">
                        <label>Colaborador *</label>
                        <select class="nx-select" name="employee_id" required>
                            <?php foreach ($employees as $emp): ?>
                                <option value="<?= (int) $emp['id'] ?>"><?= e($emp['full_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php endif; ?>
                    <div class="nx-field">
                        <label>Modalidade</label>
                        <select class="nx-select" name="expense_kind">
                            <option value="general">Despesa Geral</option>
                            <option value="km_map">Mapa de KM</option>
                        </select>
                    </div>
                    <div class="nx-field"><label>Categoria</label><input class="nx-input" name="category" value="Viagem / Alimentação"></div>
                    <div class="nx-field"><label>Data *</label><input class="nx-input" type="date" name="expense_date" value="<?= date('Y-m-d') ?>" required></div>
                    <div class="nx-field"><label>Valor (€) (se Geral)</label><input class="nx-input" type="number" step="0.01" name="amount" value="0.00"></div>
                    <div class="nx-field"><label>Distância KM (se Mapa KM — prev: <span data-km-preview>0,00 €</span>)</label><input class="nx-input" type="number" step="0.1" name="distance_km" data-km-distance></div>
                </div>
                <div class="nx-field"><label>Descrição *</label><input class="nx-input" name="description" required></div>
                <button type="submit" class="nx-btn nx-btn-amber">Submeter Despesa</button>
            </form>
        </div>

        <div class="nx-card">
            <table class="nx-table">
                <thead><tr><th>Data</th><th>Colaborador</th><th>Tipo</th><th>Descrição</th><th>KM</th><th>Valor</th><th>Estado</th><th>Ações</th></tr></thead>
                <tbody>
                    <?php foreach ($expenses as $x): ?>
                    <tr>
                        <td><?= e($x['expense_date']) ?></td>
                        <td><?= e($x['employee_name']) ?></td>
                        <td><?= $x['expense_kind'] === 'km_map' ? 'Mapa de KM' : 'Geral' ?></td>
                        <td><?= e($x['description']) ?></td>
                        <td><?= $x['distance_km'] ? e($x['distance_km']) . ' km' : '-' ?></td>
                        <td><strong><?= format_money($x['amount']) ?></strong></td>
                        <td><span class="nx-badge <?= $x['status'] === 'approved' || $x['status'] === 'paid' ? 'nx-badge-success' : ($x['status'] === 'pending' ? 'nx-badge-warn' : 'nx-badge-danger') ?>"><?= e($x['status']) ?></span></td>
                        <td>
                            <?php if ($canApprove && $x['status'] === 'pending'): ?>
                            <form method="post" action="/expenses/<?= (int) $x['id'] ?>/decide" style="display:inline;">
                                <?= csrf_field() ?>
                                <button name="status" value="approved" class="nx-btn nx-btn-teal nx-btn-sm">Aprovar</button>
                                <button name="status" value="rejected" class="nx-btn nx-btn-danger nx-btn-sm">Rejeitar</button>
                            </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($expenses)): ?><tr><td colspan="8" style="color:var(--color-text-muted);text-align:center;">Sem despesas registadas.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>
