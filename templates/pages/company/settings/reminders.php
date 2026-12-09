<section class="nx-hero">
    <div class="nx-container"><div class="nx-hero-top"><h1>Configurações</h1></div></div>
    <?php require __DIR__ . '/../../../partials/settings_tabs.php'; ?>
</section>

<main class="nx-main">
    <div class="nx-container">
        <?php require __DIR__ . '/../../../partials/flash.php'; ?>
        <div class="nx-card">
            <div class="nx-card-head"><h2 class="nx-card-title">Alertas</h2></div>
            <p>Configure e receba os alertas agendados por email e nas notificações.</p>
            <table class="nx-table">
                <thead><tr><th>Tipo</th><th>Lembrar</th><th>Estado</th><th>Ação</th></tr></thead>
                <tbody>
                    <?php foreach ($reminders as $r): ?>
                    <tr>
                        <td><strong><?= e($r['label']) ?></strong></td>
                        <td colspan="3">
                            <form method="post" action="/company/settings/reminders/<?= (int) $r['id'] ?>" style="display:flex;gap:14px;align-items:center;flex-wrap:wrap;">
                                <?= csrf_field() ?>
                                <span>Lembrar <input class="nx-input" type="number" name="days_before" min="1" value="<?= (int) $r['days_before'] ?>" style="width:80px;display:inline-block;"> dia(s) antes</span>
                                <label><input type="checkbox" name="is_active" <?= (int) $r['is_active'] ? 'checked' : '' ?>> <?= (int) $r['is_active'] ? 'Ativo' : 'Inativo' ?></label>
                                <button type="submit" class="nx-btn nx-btn-teal nx-btn-sm">Guardar</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>
