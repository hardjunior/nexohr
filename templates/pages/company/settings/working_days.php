<section class="nx-hero">
    <div class="nx-container"><div class="nx-hero-top"><h1>Configurações</h1></div></div>
    <?php require __DIR__ . '/../../../partials/settings_tabs.php'; ?>
</section>

<main class="nx-main">
    <div class="nx-container">
        <?php require __DIR__ . '/../../../partials/flash.php'; ?>
        <div class="nx-card">
            <div class="nx-card-head"><h2 class="nx-card-title">Dias de Trabalho</h2></div>
            <p>Seleccione quais os dias de trabalho da sua empresa. Os restantes dias serão considerados folgas.</p>
            <form method="post" action="/company/settings/working-days">
                <?= csrf_field() ?>
                <?php
                $days = [
                    'work_mon' => 'Segunda-feira', 'work_tue' => 'Terça-feira', 'work_wed' => 'Quarta-feira',
                    'work_thu' => 'Quinta-feira', 'work_fri' => 'Sexta-feira', 'work_sat' => 'Sábado', 'work_sun' => 'Domingo',
                ];
                ?>
                <div class="nx-form-grid" style="margin:18px 0;">
                    <?php foreach ($days as $key => $label): ?>
                        <label><input type="checkbox" name="<?= e($key) ?>" <?= (int) $settings[$key] ? 'checked' : '' ?>> <?= e($label) ?></label>
                    <?php endforeach; ?>
                </div>
                <div style="border-top:1px solid var(--color-border);padding-top:14px;margin-bottom:18px;">
                    <label><input type="checkbox" name="holidays_as_working_days" <?= (int) $settings['holidays_as_working_days'] ? 'checked' : '' ?>> Considerar feriados como dia de trabalho</label>
                </div>
                <button type="submit" class="nx-btn nx-btn-amber">Guardar</button>
            </form>
        </div>
    </div>
</main>
