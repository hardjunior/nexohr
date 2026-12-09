<?php use App\Core\PermissionPolicy; $user = current_user(); ?>
<section class="nx-hero">
    <div class="nx-container">
        <div class="nx-hero-top">
            <h1>Colaboradores</h1>
            <?php if (PermissionPolicy::allows($user, 'employees.manage')): ?>
            <div class="nx-hero-actions">
                <button type="button" class="nx-btn nx-btn-amber" data-toggle-target="new-emp-box">Adicionar Colaborador</button>
            </div>
            <?php endif; ?>
        </div>
        <form class="nx-filterbar" method="get" action="/employees/list">
            <select name="status">
                <option value="">Nome / Todos</option>
                <?php if ((int) ($settings['predefined_filters_active'] ?? 0) === 1): ?>
                    <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>Ativos</option>
                    <option value="inactive" <?= $statusFilter === 'inactive' ? 'selected' : '' ?>>Inativos</option>
                <?php endif; ?>
            </select>
            <input type="text" name="q" value="<?= e($search) ?>" placeholder="Procurar...">
            <button type="submit">Aplicar</button>
        </form>
    </div>
</section>

<main class="nx-main">
    <div class="nx-container">
        <?php require __DIR__ . '/../../partials/flash.php'; ?>

        <?php if (PermissionPolicy::allows($user, 'employees.manage')): ?>
        <div id="new-emp-box" class="nx-card" style="display:none;">
            <div class="nx-card-head"><h2 class="nx-card-title">Adicionar Colaborador</h2></div>
            <form method="post" action="/employees">
                <?= csrf_field() ?>
                <div class="nx-form-grid">
                    <div class="nx-field"><label>Nome Completo *</label><input class="nx-input" name="full_name" required></div>
                    <div class="nx-field"><label>Código</label><input class="nx-input" name="employee_code"></div>
                    <div class="nx-field"><label>Cargo</label><input class="nx-input" name="job_title"></div>
                    <div class="nx-field"><label>Email</label><input class="nx-input" type="email" name="email"></div>
                    <div class="nx-field"><label>Telefone</label><input class="nx-input" name="work_phone"></div>
                    <div class="nx-field">
                        <label>Gestor</label>
                        <select class="nx-select" name="manager_id">
                            <option value="">Sem gestor</option>
                            <?php foreach ($allEmployees as $ae): ?>
                                <option value="<?= (int) $ae['id'] ?>"><?= e($ae['full_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="nx-field"><label>Dias de Férias/Ano</label><input class="nx-input" type="number" name="annual_vacation_days" value="22"></div>
                    <div class="nx-field">
                        <label>Papel na Empresa</label>
                        <select class="nx-select" name="role">
                            <option value="employee">Colaborador</option>
                            <option value="team_manager">Gestor</option>
                            <option value="hr_manager">Recursos Humanos</option>
                            <option value="company_admin">Administrador</option>
                        </select>
                    </div>
                </div>
                <div style="display:flex;gap:16px;align-items:center;margin-bottom:14px;flex-wrap:wrap;">
                    <label><input type="checkbox" name="create_login" checked> Criar conta de acesso ao portal</label>
                    <input class="nx-input" type="password" name="password" placeholder="Senha inicial (mín. 8)" style="max-width:240px;">
                </div>
                <button type="submit" class="nx-btn nx-btn-amber">Guardar Colaborador</button>
            </form>
        </div>
        <?php endif; ?>

        <div class="nx-grid-cards">
            <?php foreach ($employees as $emp): ?>
                <a href="/employees/profile/<?= (int) $emp['id'] ?>" class="nx-person-card" style="color:inherit;text-decoration:none;">
                    <div class="nx-person-avatar"><?= e(strtoupper(substr($emp['full_name'], 0, 2))) ?></div>
                    <div style="font-size:16px;font-weight:600;"><?= e($emp['full_name']) ?></div>
                    <div style="font-size:12px;color:var(--color-text-secondary);margin-top:4px;"><?= e($emp['job_title'] ?: 'Colaborador') ?></div>
                    <?php if (!empty($emp['employee_code'])): ?>
                        <div style="font-size:11px;color:var(--color-text-muted);margin-top:6px;"><?= e($emp['employee_code']) ?></div>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</main>
