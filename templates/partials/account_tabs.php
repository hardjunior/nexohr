<?php $tab = $tab ?? 'subscription'; ?>
<div class="nx-subtabs">
    <div class="nx-container nx-subtabs-inner">
        <a class="nx-subtab <?= $tab === 'subscription' ? 'active' : '' ?>" href="/company/account/subscription">Subscrição</a>
        <a class="nx-subtab <?= $tab === 'invoices' ? 'active' : '' ?>" href="/company/account/invoices">Minhas Faturas</a>
        <a class="nx-subtab <?= $tab === 'billing' ? 'active' : '' ?>" href="/company/account">Dados de Faturação</a>
    </div>
</div>
