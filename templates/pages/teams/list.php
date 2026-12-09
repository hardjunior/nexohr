<?php use App\Core\PermissionPolicy; $canManage = PermissionPolicy::allows(current_user(), 'teams.manage'); ?>
<section class="nx-hero">
    <div class="nx-container">
        <div class="nx-hero-top">
            <h1>Equipas</h1>
            <?php if ($canManage): ?>
            <div class="nx-hero-actions">
                <button type="button" class="nx-btn nx-btn-amber" data-toggle-target="new-team-box">Adicionar Equipa</button>
            </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<main class="nx-main">
    <div class="nx-container">
        <?php require __DIR__ . '/../../partials/flash.php'; ?>

        <?php if ($canManage): ?>
        <div id="new-team-box" class="nx-card" style="display:none;">
            <div class="nx-card-head"><h2 class="nx-card-title">Nova Equipa</h2></div>
            <form method="post" action="/teams">
                <?= csrf_field() ?>
                <div class="nx-form-grid">
                    <div class="nx-field"><label>Nome da Equipa *</label><input class="nx-input" name="name" required></div>
                    <div class="nx-field"><label>Descrição</label><input class="nx-input" name="description"></div>
                </div>
                <button type="submit" class="nx-btn nx-btn-amber">Criar Equipa</button>
            </form>
        </div>
        <?php endif; ?>

        <div class="nx-grid-cards">
            <?php foreach ($teams as $t): ?>
                <div class="nx-person-card">
                    <div class="nx-person-avatar">
                        <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                    </div>
                    <div style="font-size:16px;font-weight:600;"><?= e($t['name']) ?></div>
                    <div style="font-size:12px;color:var(--color-text-secondary);margin:4px 0 12px;"><?= (int) $t['members_count'] ?> Colaboradores</div>
                    <?php if ($canManage): ?>
                    <form method="post" action="/teams/<?= (int) $t['id'] ?>/delete" style="display:inline;">
                        <?= csrf_field() ?>
                        <button type="submit" class="nx-btn nx-btn-danger nx-btn-sm">Eliminar</button>
                    </form>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</main>
