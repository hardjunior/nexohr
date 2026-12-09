<?php
use App\Core\PermissionPolicy;

$user = current_user();
$canManage = PermissionPolicy::allows($user, 'employees.manage');
$empId = (int) $employee['id'];
?>
<section class="nx-hero">
    <div class="nx-container">
        <div class="nx-hero-top">
            <div style="display:flex;align-items:center;gap:16px;">
                <div class="nx-person-avatar" style="margin:0;background:rgba(255,255,255,0.2);color:#fff;">
                    <?= e(strtoupper(substr($employee['full_name'], 0, 2))) ?>
                </div>
                <div>
                    <h1><?= e($employee['full_name']) ?></h1>
                    <div style="font-size:13px;opacity:0.9;">
                        <?= e($employee['job_title'] ?: 'Sem cargo definido') ?>
                        <?php if (!empty($employee['manager_name'])): ?> • Gestor: <?= e($employee['manager_name']) ?><?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="nx-subtabs">
        <div class="nx-container nx-subtabs-inner">
            <?php if ((int) $settings['menu_personal_info']): ?>
                <a class="nx-subtab <?= $tab === 'personal' ? 'active' : '' ?>" href="?tab=personal">Informação Pessoal</a>
            <?php endif; ?>
            <a class="nx-subtab <?= $tab === 'professional' ? 'active' : '' ?>" href="?tab=professional">Informação Profissional</a>
            <?php if ((int) $settings['menu_documents']): ?>
                <a class="nx-subtab <?= $tab === 'documents' ? 'active' : '' ?>" href="?tab=documents">Documentos</a>
            <?php endif; ?>
            <a class="nx-subtab <?= $tab === 'absences' ? 'active' : '' ?>" href="?tab=absences">Ausências</a>
            <?php if ((int) $settings['menu_expenses']): ?>
                <a class="nx-subtab <?= $tab === 'expenses' ? 'active' : '' ?>" href="?tab=expenses">Despesas</a>
            <?php endif; ?>
            <a class="nx-subtab <?= $tab === 'account' ? 'active' : '' ?>" href="?tab=account">Conta</a>
        </div>
    </div>
</section>

<main class="nx-main">
    <div class="nx-container">
        <?php require __DIR__ . '/../../partials/flash.php'; ?>

        <?php if ($tab === 'personal'): ?>
            <form method="post" action="/employees/profile/<?= (int) $empId ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="section" value="personal">
                <div class="nx-card">
                    <div class="nx-card-head"><h2 class="nx-card-title">Identidade &amp; Contactos Pessoais</h2></div>
                    <div class="nx-form-grid">
                        <div class="nx-field"><label>Nome completo *</label><input class="nx-input" name="full_name" value="<?= e($employee['full_name']) ?>" required></div>
                        <div class="nx-field"><label>Estado civil</label><input class="nx-input" name="marital_status" value="<?= e($employee['marital_status']) ?>"></div>
                        <div class="nx-field"><label>Nacionalidade</label><input class="nx-input" name="nationality" value="<?= e($employee['nationality']) ?>"></div>
                        <div class="nx-field"><label>Data de nascimento</label><input class="nx-input" type="date" name="birth_date" value="<?= e($employee['birth_date']) ?>"></div>
                        <div class="nx-field"><label>Email pessoal</label><input class="nx-input" type="email" name="personal_email" value="<?= e($employee['personal_email']) ?>"></div>
                        <div class="nx-field"><label>Telefone pessoal</label><input class="nx-input" name="personal_phone" value="<?= e($employee['personal_phone']) ?>"></div>
                        <div class="nx-field"><label>Morada pessoal</label><input class="nx-input" name="personal_address" value="<?= e($employee['personal_address']) ?>"></div>
                        <div class="nx-field"><label>Sobre mim</label><input class="nx-input" name="about_me" value="<?= e($employee['about_me']) ?>"></div>
                    </div>
                </div>
                <div class="nx-card">
                    <div class="nx-card-head"><h2 class="nx-card-title">Identificação, Emergência &amp; Informação Bancária</h2></div>
                    <div class="nx-form-grid">
                        <div class="nx-field"><label>Contacto de Emergência</label><input class="nx-input" name="emergency_name" value="<?= e($employee['emergency_name']) ?>"></div>
                        <div class="nx-field"><label>Parentesco</label><input class="nx-input" name="emergency_relation" value="<?= e($employee['emergency_relation']) ?>"></div>
                        <div class="nx-field"><label>Telefone Emergência</label><input class="nx-input" name="emergency_phone" value="<?= e($employee['emergency_phone']) ?>"></div>
                        <div class="nx-field"><label>N.º Identificação</label><input class="nx-input" name="national_id" value="<?= e($employee['national_id']) ?>"></div>
                        <div class="nx-field"><label>NIF</label><input class="nx-input" name="tax_number" value="<?= e($employee['tax_number']) ?>"></div>
                        <div class="nx-field"><label>Segurança Social</label><input class="nx-input" name="social_security_number" value="<?= e($employee['social_security_number']) ?>"></div>
                        <div class="nx-field"><label>Banco</label><input class="nx-input" name="bank_name" value="<?= e($employee['bank_name']) ?>"></div>
                        <div class="nx-field"><label>IBAN</label><input class="nx-input" name="iban" value="<?= e($employee['iban']) ?>"></div>
                        <div class="nx-field"><label>Código SWIFT</label><input class="nx-input" name="swift_code" value="<?= e($employee['swift_code']) ?>"></div>
                    </div>
                    <button type="submit" class="nx-btn nx-btn-amber">Guardar Informação Pessoal</button>
                </div>
            </form>

        <?php elseif ($tab === 'professional'): ?>
            <form method="post" action="/employees/profile/<?= (int) $empId ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="section" value="professional">
                <div class="nx-card">
                    <div class="nx-card-head"><h2 class="nx-card-title">Identidade Profissional &amp; Condições Salariais</h2></div>
                    <div class="nx-form-grid">
                        <div class="nx-field"><label>Código do colaborador</label><input class="nx-input" name="employee_code" value="<?= e($employee['employee_code']) ?>" <?= $canManage ? '' : 'readonly' ?>></div>
                        <div class="nx-field"><label>Etiquetas</label><input class="nx-input" name="tags" value="<?= e($employee['tags']) ?>" <?= $canManage ? '' : 'readonly' ?>></div>
                        <div class="nx-field"><label>Centro de custos</label><input class="nx-input" name="cost_center" value="<?= e($employee['cost_center']) ?>" <?= $canManage ? '' : 'readonly' ?>></div>
                        <div class="nx-field"><label>Telefone profissional</label><input class="nx-input" name="work_phone" value="<?= e($employee['work_phone']) ?>" <?= $canManage ? '' : 'readonly' ?>></div>
                        <div class="nx-field"><label>Email profissional</label><input class="nx-input" name="work_email" value="<?= e($employee['work_email']) ?>" <?= $canManage ? '' : 'readonly' ?>></div>
                        <div class="nx-field"><label>Cargo</label><input class="nx-input" name="job_title" value="<?= e($employee['job_title']) ?>" <?= $canManage ? '' : 'readonly' ?>></div>
                        <div class="nx-field">
                            <label>Gestor</label>
                            <select class="nx-select" name="manager_id" <?= $canManage ? '' : 'disabled' ?>>
                                <option value="">Sem gestor</option>
                                <?php foreach ($allEmployees as $ae): if ((int) $ae['id'] === $empId) continue; ?>
                                    <option value="<?= (int) $ae['id'] ?>" <?= (int) $ae['id'] === (int) $employee['manager_id'] ? 'selected' : '' ?>><?= e($ae['full_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="nx-field"><label>Salário-base (€)</label><input class="nx-input" type="number" step="0.01" name="base_salary" value="<?= e($employee['base_salary']) ?>" <?= $canManage ? '' : 'readonly' ?>></div>
                        <div class="nx-field"><label>Subsídio de alimentação (€)</label><input class="nx-input" type="number" step="0.01" name="meal_allowance" value="<?= e($employee['meal_allowance']) ?>" <?= $canManage ? '' : 'readonly' ?>></div>
                        <div class="nx-field"><label>Valor por hora (€)</label><input class="nx-input" type="number" step="0.01" name="hourly_rate" value="<?= e($employee['hourly_rate']) ?>" <?= $canManage ? '' : 'readonly' ?>></div>
                        <div class="nx-field"><label>Dias férias anuais</label><input class="nx-input" type="number" name="annual_vacation_days" value="<?= (int) $employee['annual_vacation_days'] ?>" <?= $canManage ? '' : 'readonly' ?>></div>
                        <div class="nx-field"><label>Fim de contrato</label><input class="nx-input" type="date" name="contract_end_date" value="<?= e($employee['contract_end_date']) ?>" <?= $canManage ? '' : 'readonly' ?>></div>
                        <div class="nx-field"><label>País</label><input class="nx-input" name="country" value="<?= e($employee['country']) ?>" <?= $canManage ? '' : 'readonly' ?>></div>
                        <div class="nx-field"><label>Região</label><input class="nx-input" name="region" value="<?= e($employee['region']) ?>" <?= $canManage ? '' : 'readonly' ?>></div>
                    </div>
                    <div class="nx-field"><label>Descrição do cargo</label><textarea class="nx-textarea" name="job_description" <?= $canManage ? '' : 'readonly' ?>><?= e($employee['job_description']) ?></textarea></div>
                    <?php if ($canManage): ?>
                        <button type="submit" class="nx-btn nx-btn-amber">Guardar Informação Profissional</button>
                    <?php endif; ?>
                </div>
            </form>

        <?php elseif ($tab === 'documents'): ?>
            <div class="nx-card">
                <div class="nx-card-head">
                    <h2 class="nx-card-title">Documentos</h2>
                    <button type="button" class="nx-btn nx-btn-amber nx-btn-sm" data-toggle-target="new-doc-box">Adicionar Documento</button>
                </div>
                <form id="new-doc-box" method="post" action="/employees/profile/<?= (int) $empId ?>" style="display:none;margin-bottom:16px;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="section" value="document">
                    <div class="nx-form-grid">
                        <div class="nx-field"><label>Título *</label><input class="nx-input" name="title" required></div>
                        <div class="nx-field"><label>Categoria</label><input class="nx-input" name="category" value="Contrato"></div>
                        <div class="nx-field"><label>Referência / URL *</label><input class="nx-input" name="file_ref" required></div>
                    </div>
                    <button type="submit" class="nx-btn nx-btn-teal nx-btn-sm">Guardar Documento</button>
                </form>
                <table class="nx-table">
                    <thead><tr><th>Título</th><th>Categoria</th><th>Referência</th><th>Data</th></tr></thead>
                    <tbody>
                        <?php foreach ($documents as $doc): ?>
                            <tr><td><?= e($doc['title']) ?></td><td><?= e($doc['category']) ?></td><td><?= e($doc['file_ref']) ?></td><td><?= e($doc['created_at']) ?></td></tr>
                        <?php endforeach; ?>
                        <?php if (empty($documents)): ?><tr><td colspan="4" style="color:var(--color-text-muted);">Nenhum documento adicionado.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>

        <?php elseif ($tab === 'absences'): ?>
            <div class="nx-card">
                <div class="nx-card-head">
                    <h2 class="nx-card-title">Ausências do Colaborador (<?= (int) $employee['annual_vacation_days'] ?> dias base/ano)</h2>
                    <a class="nx-btn nx-btn-amber nx-btn-sm" href="/days-off">Agendar Ausência</a>
                </div>
                <table class="nx-table">
                    <thead><tr><th>Tipo</th><th>Início</th><th>Fim</th><th>Dias</th><th>Estado</th></tr></thead>
                    <tbody>
                        <?php foreach ($absences as $ab): ?>
                            <tr><td><?= e($ab['type_name']) ?></td><td><?= e($ab['start_date']) ?></td><td><?= e($ab['end_date']) ?></td><td><?= e($ab['total_days']) ?></td><td><?= e($ab['status']) ?></td></tr>
                        <?php endforeach; ?>
                        <?php if (empty($absences)): ?><tr><td colspan="5" style="color:var(--color-text-muted);">Nenhuma ausência agendada.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>

        <?php elseif ($tab === 'expenses'): ?>
            <div class="nx-card">
                <div class="nx-card-head">
                    <h2 class="nx-card-title">Despesas &amp; Mapa de KM</h2>
                    <a class="nx-btn nx-btn-amber nx-btn-sm" href="/expenses">Registar Despesa</a>
                </div>
                <table class="nx-table">
                    <thead><tr><th>Data</th><th>Tipo</th><th>Descrição</th><th>Valor</th><th>Estado</th></tr></thead>
                    <tbody>
                        <?php foreach ($expenses as $ex): ?>
                            <tr><td><?= e($ex['expense_date']) ?></td><td><?= e($ex['expense_kind']) ?></td><td><?= e($ex['description']) ?></td><td><?= format_money($ex['amount']) ?></td><td><?= e($ex['status']) ?></td></tr>
                        <?php endforeach; ?>
                        <?php if (empty($expenses)): ?><tr><td colspan="5" style="color:var(--color-text-muted);">Sem despesas registadas.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>

        <?php else: ?>
            <div class="nx-card">
                <div class="nx-card-head"><h2 class="nx-card-title">Conta &amp; Permissões</h2></div>
                <p><strong>Email de acesso:</strong> <?= e($employee['account_email'] ?: 'Sem login associado') ?></p>
                <p><strong>Permissão:</strong> <?= e($employee['account_role'] ?: '-') ?></p>
                <p><strong>Estado:</strong> <?= !empty($employee['account_active']) ? 'Ativo' : 'Inativo' ?></p>
                <?php if ($canManage && !empty($employee['user_id'])): ?>
                    <form method="post" action="/employees/profile/<?= (int) $empId ?>" style="margin-top:16px;border-top:1px solid var(--color-border);padding-top:16px;">
                        <?= csrf_field() ?>
                        <input type="hidden" name="section" value="account">
                        <div class="nx-form-grid" style="max-width:500px;">
                            <div class="nx-field">
                                <label>Papel / Permissão</label>
                                <select class="nx-select" name="role">
                                    <?php foreach (['company_admin' => 'Administrador', 'hr_manager' => 'Recursos Humanos', 'team_manager' => 'Gestor', 'employee' => 'Colaborador'] as $rk => $rl): ?>
                                        <option value="<?= e($rk) ?>" <?= ($employee['account_role'] ?? '') === $rk ? 'selected' : '' ?>><?= e($rl) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="nx-field" style="display:flex;align-items:end;">
                                <label><input type="checkbox" name="is_active" <?= !empty($employee['account_active']) ? 'checked' : '' ?>> Conta Ativa</label>
                            </div>
                        </div>
                        <button type="submit" class="nx-btn nx-btn-amber nx-btn-sm">Atualizar Permissões</button>
                    </form>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</main>
