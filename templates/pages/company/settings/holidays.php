<?php $routeBase = $extraDays ? '/company/settings/extra-days' : '/company/settings/holidays'; ?>
<section class="nx-hero">
    <div class="nx-container"><div class="nx-hero-top"><h1>Configurações</h1></div></div>
    <?php require __DIR__ . '/../../../partials/settings_tabs.php'; ?>
</section>

<main class="nx-main">
    <div class="nx-container">
        <?php require __DIR__ . '/../../../partials/flash.php'; ?>
        <div class="nx-card">
            <div class="nx-card-head" style="background:var(--color-primary-soft);margin:-22px -24px 16px;padding:14px 24px;border-radius:4px 4px 0 0;">
                <h2 class="nx-card-title"><?= $extraDays ? 'Dias Extra' : 'Feriados' ?></h2>
                <button type="button" class="nx-btn nx-btn-amber nx-btn-sm" data-toggle-target="new-holiday-box">
                    <?= $extraDays ? 'Adicionar Dia Extra' : 'Adicionar Feriado' ?>
                </button>
            </div>

            <form id="new-holiday-box" method="post" action="<?= e($routeBase) ?>" style="display:none;margin-bottom:20px;padding-bottom:16px;border-bottom:1px solid var(--color-border);">
                <?= csrf_field() ?>
                <div class="nx-form-grid">
                    <div class="nx-field"><label>Nome *</label><input class="nx-input" name="name" required></div>
                    <div class="nx-field"><label>Data *</label><input class="nx-input" type="date" name="holiday_date" required></div>
                    <div class="nx-field"><label>Recorrência</label><input class="nx-input" name="recurrence" value="Anual"></div>
                    <div class="nx-field"><label>País</label><input class="nx-input" name="country" value="Todos os países"></div>
                    <div class="nx-field"><label>Região</label><input class="nx-input" name="region" value="Todas as regiões"></div>
                </div>
                <button type="submit" class="nx-btn nx-btn-teal nx-btn-sm">Guardar</button>
            </form>

            <table class="nx-table">
                <thead><tr><th>Nome</th><th>Data</th><th>Recorrência</th><th>País</th><th>Região</th><th></th></tr></thead>
                <tbody>
                    <?php foreach ($items as $item): ?>
                    <tr>
                        <td><?= e($item['name']) ?></td>
                        <td><?= e($item['holiday_date']) ?></td>
                        <td><?= e($item['recurrence']) ?></td>
                        <td><?= e($item['country']) ?></td>
                        <td><?= e($item['region']) ?></td>
                        <td style="text-align:right;">
                            <form method="post" action="<?= e($routeBase) ?>/<?= (int) $item['id'] ?>/delete" style="display:inline;">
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
