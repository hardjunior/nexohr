<section class="nx-hero">
    <div class="nx-container">
        <div class="nx-hero-top">
            <h1>Configurações</h1>
        </div>
    </div>
    <?php require __DIR__ . '/../../../partials/settings_tabs.php'; ?>
</section>

<main class="nx-main">
    <div class="nx-container">
        <?php require __DIR__ . '/../../../partials/flash.php'; ?>

        <!-- FILTROS PRÉ-DEFINIDOS -->
        <div class="nx-card">
            <div class="nx-card-head">
                <h2 class="nx-card-title">Filtros Pré-Definidos</h2>
                <button type="button" class="nx-btn nx-btn-teal nx-btn-sm" data-toggle-target="edit-filters">Editar</button>
            </div>
            <p><strong>Estado:</strong> <?= (int) $settings['predefined_filters_active'] ? 'Ativo' : 'Inativo' ?></p>
            <form id="edit-filters" method="post" action="/company/settings/general" style="display:none;margin-top:12px;">
                <?= csrf_field() ?>
                <input type="hidden" name="section" value="filters">
                <label><input type="checkbox" name="predefined_filters_active" <?= (int) $settings['predefined_filters_active'] ? 'checked' : '' ?>> Ativar filtros pré-definidos na listagem de colaboradores</label>
                <div style="margin-top:12px;"><button type="submit" class="nx-btn nx-btn-amber nx-btn-sm">Guardar</button></div>
            </form>
        </div>

        <!-- MENUS DO 'MEU PERFIL' -->
        <div class="nx-card">
            <div class="nx-card-head">
                <h2 class="nx-card-title">Menus do 'Meu Perfil'</h2>
                <button type="button" class="nx-btn nx-btn-teal nx-btn-sm" data-toggle-target="edit-menus">Editar</button>
            </div>
            <p><strong>Informação pessoal:</strong> <?= (int) $settings['menu_personal_info'] ? 'Ativo' : 'Inativo' ?></p>
            <p><strong>Despesas:</strong> <?= (int) $settings['menu_expenses'] ? 'Ativo' : 'Inativo' ?></p>
            <p><strong>Documentos:</strong> <?= (int) $settings['menu_documents'] ? 'Ativo' : 'Inativo' ?></p>
            <form id="edit-menus" method="post" action="/company/settings/general" style="display:none;margin-top:12px;">
                <?= csrf_field() ?>
                <input type="hidden" name="section" value="menus">
                <div style="display:flex;gap:18px;flex-wrap:wrap;">
                    <label><input type="checkbox" name="menu_personal_info" <?= (int) $settings['menu_personal_info'] ? 'checked' : '' ?>> Informação pessoal</label>
                    <label><input type="checkbox" name="menu_expenses" <?= (int) $settings['menu_expenses'] ? 'checked' : '' ?>> Despesas</label>
                    <label><input type="checkbox" name="menu_documents" <?= (int) $settings['menu_documents'] ? 'checked' : '' ?>> Documentos</label>
                </div>
                <div style="margin-top:12px;"><button type="submit" class="nx-btn nx-btn-amber nx-btn-sm">Guardar</button></div>
            </form>
        </div>

        <!-- MAPA DE KM -->
        <div class="nx-card">
            <div class="nx-card-head">
                <h2 class="nx-card-title">Mapa de KM</h2>
                <button type="button" class="nx-btn nx-btn-teal nx-btn-sm" data-toggle-target="edit-km">Editar</button>
            </div>
            <p><strong>Preço por km:</strong> <?= format_money($settings['km_price']) ?></p>
            <form id="edit-km" method="post" action="/company/settings/general" style="display:none;margin-top:12px;max-width:260px;">
                <?= csrf_field() ?>
                <input type="hidden" name="section" value="km">
                <div class="nx-field">
                    <label>Preço por km (€)</label>
                    <input class="nx-input" type="number" step="0.01" min="0.01" name="km_price" value="<?= e($settings['km_price']) ?>" required>
                </div>
                <button type="submit" class="nx-btn nx-btn-amber nx-btn-sm">Guardar</button>
            </form>
        </div>
    </div>
</main>
