<section class="nx-hero">
    <div class="nx-container"><div class="nx-hero-top"><h1>Configurações</h1></div></div>
    <?php require __DIR__ . '/../../../partials/settings_tabs.php'; ?>
</section>

<main class="nx-main">
    <div class="nx-container">
        <?php require __DIR__ . '/../../../partials/flash.php'; ?>
        <div class="nx-card">
            <div class="nx-card-head" style="background:var(--color-primary-soft);margin:-22px -24px 16px;padding:14px 24px;border-radius:4px 4px 0 0;">
                <h2 class="nx-card-title">Tipos de Ausência</h2>
                <button type="button" class="nx-btn nx-btn-amber nx-btn-sm" data-toggle-target="new-absence-type">Adicionar Tipo de Ausência</button>
            </div>

            <form id="new-absence-type" method="post" action="/company/settings/absences" style="display:none;margin-bottom:20px;padding-bottom:16px;border-bottom:1px solid var(--color-border);">
                <?= csrf_field() ?>
                <div class="nx-form-grid">
                    <div class="nx-field"><label>Nome *</label><input class="nx-input" name="name" required></div>
                    <div class="nx-field"><label>Limite de dias</label><input class="nx-input" type="number" name="days_limit" min="0"></div>
                    <div class="nx-field">
                        <label>Período</label>
                        <select class="nx-select" name="period_unit">
                            <option value="days">Dias</option>
                            <option value="hours">Horas</option>
                            <option value="days_or_hours">Dias ou horas</option>
                        </select>
                    </div>
                    <div class="nx-field">
                        <label>Marcações</label>
                        <select class="nx-select" name="booking_mode">
                            <option value="working_days">Apenas dias de trabalho</option>
                            <option value="all_days">Dias de trabalho e de descanso</option>
                        </select>
                    </div>
                </div>
                <div style="display:flex;gap:18px;margin-bottom:12px;">
                    <label><input type="checkbox" name="include_meal_allowance"> Incluir subsídio de alimentação?</label>
                    <label><input type="checkbox" name="is_paid" checked> Remunerada?</label>
                </div>
                <button type="submit" class="nx-btn nx-btn-teal nx-btn-sm">Guardar Tipo</button>
            </form>

            <table class="nx-table">
                <thead>
                    <tr>
                        <th>Nome</th><th>Limite de Dias</th><th>Período</th><th>Marcações</th><th>Subsídio Alim.?</th><th>Remunerada?</th><th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($types as $t): ?>
                    <tr>
                        <td><?= e($t['name']) ?></td>
                        <td><?= $t['days_limit'] !== null ? (int) $t['days_limit'] : '-' ?></td>
                        <td><?= e($t['period_unit']) ?></td>
                        <td><?= $t['booking_mode'] === 'all_days' ? 'Dias de trabalho e de descanso' : 'Dias de trabalho' ?></td>
                        <td><?= (int) $t['include_meal_allowance'] ? 'Sim' : 'Não' ?></td>
                        <td><?= (int) $t['is_paid'] ? 'Sim' : 'Não' ?></td>
                        <td>
                            <form method="post" action="/company/settings/absences/<?= (int) $t['id'] ?>/delete" style="display:inline;">
                                <?= csrf_field() ?>
                                <button type="submit" class="nx-btn nx-btn-outline nx-btn-sm">Remover</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>
