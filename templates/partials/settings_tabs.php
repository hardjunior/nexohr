<?php $tab = $tab ?? 'general'; ?>
<div class="nx-subtabs">
    <div class="nx-container nx-subtabs-inner">
        <a class="nx-subtab <?= $tab === 'reminders' ? 'active' : '' ?>" href="/company/settings/reminders">Alertas</a>
        <a class="nx-subtab <?= $tab === 'absences' ? 'active' : '' ?>" href="/company/settings/absences">Férias/Ausências</a>
        <a class="nx-subtab <?= $tab === 'extra-days' ? 'active' : '' ?>" href="/company/settings/extra-days">Dias Extra</a>
        <a class="nx-subtab <?= $tab === 'holidays' ? 'active' : '' ?>" href="/company/settings/holidays">Feriados</a>
        <a class="nx-subtab <?= $tab === 'working-days' ? 'active' : '' ?>" href="/company/settings/working-days">Dias de Trabalho</a>
        <a class="nx-subtab <?= $tab === 'general' ? 'active' : '' ?>" href="/company/settings/general">Gerais</a>
    </div>
</div>
