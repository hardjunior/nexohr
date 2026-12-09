<?php use App\Core\PermissionPolicy; $canApprove = PermissionPolicy::allows(current_user(), 'absences.approve'); ?>
<section class="nx-hero">
    <div class="nx-container">
        <div class="nx-hero-top">
            <h1>Ausências</h1>
            <div class="nx-hero-actions">
                <a class="nx-btn nx-btn-white" href="/days-off/map">Imprimir Mapa de Férias Anual</a>
                <button type="button" class="nx-btn nx-btn-amber" data-toggle-target="new-absence-box">Adicionar Ausência</button>
            </div>
        </div>
        <form class="nx-filterbar" method="get" action="/days-off">
            <select name="type">
                <option value="">Todos os tipos</option>
                <?php foreach ($types as $t): ?>
                    <option value="<?= (int) $t['id'] ?>" <?= (string) $typeId === (string) $t['id'] ? 'selected' : '' ?>><?= e($t['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <input type="text" name="q" value="<?= e($search) ?>" placeholder="Procurar colaborador...">
            <button type="submit">Aplicar</button>
        </form>
    </div>
</section>

<main class="nx-main">
    <div class="nx-container">
        <?php require __DIR__ . '/../../partials/flash.php'; ?>

        <div id="new-absence-box" class="nx-card" style="display:none;">
            <div class="nx-card-head"><h2 class="nx-card-title">Agendar Ausência / Férias</h2></div>
            <form method="post" action="/days-off">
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
                        <label>Tipo de Ausência *</label>
                        <select class="nx-select" name="absence_type_id" required>
                            <?php foreach ($types as $t): ?>
                                <option value="<?= (int) $t['id'] ?>"><?= e($t['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="nx-field"><label>Data Início *</label><input class="nx-input" type="date" name="start_date" required></div>
                    <div class="nx-field"><label>Data Fim *</label><input class="nx-input" type="date" name="end_date" required></div>
                    <div class="nx-field"><label>Notas</label><input class="nx-input" name="notes"></div>
                </div>
                <button type="submit" class="nx-btn nx-btn-amber">Submeter Ausência</button>
            </form>
        </div>

        <div class="nx-card">
            <div class="nx-card-head">
                <h2 class="nx-card-title">Registos de Ausências</h2>
                <div style="display:flex;gap:12px;font-size:12px;">
                    <a href="?view=calendar">Calendário</a>
                    <a href="?view=timeline">Cronograma</a>
                    <a href="?view=list"><strong>Lista</strong></a>
                </div>
            </div>
            <?php if (empty($absences)): ?>
                <p style="text-align:center;color:var(--color-text-muted);padding:30px 0;">Sem ausências registadas.</p>
            <?php else: ?>
                <table class="nx-table">
                    <thead><tr><th>Colaborador</th><th>Tipo</th><th>Período</th><th>Dias Úteis</th><th>Estado</th><th>Ações</th></tr></thead>
                    <tbody>
                        <?php foreach ($absences as $a): ?>
                        <tr>
                            <td><?= e($a['employee_name']) ?></td>
                            <td><?= e($a['type_name']) ?></td>
                            <td><?= e($a['start_date']) ?> → <?= e($a['end_date']) ?></td>
                            <td><?= e($a['total_days']) ?></td>
                            <td><span class="nx-badge <?= $a['status'] === 'approved' ? 'nx-badge-success' : ($a['status'] === 'pending' ? 'nx-badge-warn' : 'nx-badge-danger') ?>"><?= e($a['status']) ?></span></td>
                            <td>
                                <?php if ($canApprove && $a['status'] === 'pending'): ?>
                                    <form method="post" action="/days-off/<?= (int) $a['id'] ?>/decide" style="display:inline;">
                                        <?= csrf_field() ?>
                                        <button name="status" value="approved" class="nx-btn nx-btn-teal nx-btn-sm">Aprovar</button>
                                        <button name="status" value="rejected" class="nx-btn nx-btn-danger nx-btn-sm">Rejeitar</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</main>
