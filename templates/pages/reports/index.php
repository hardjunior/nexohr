<?php
$titles = [
    'employees-data' => 'Dados dos Colaboradores',
    'employees-update-data' => 'Dados Atualizados',
    'annual-days-off' => 'Balanço Anual de Férias',
    'employees-days-off' => 'Férias / Ausências',
    'expenses' => 'Relatório de Despesas',
];
?>
<section class="nx-hero">
    <div class="nx-container">
        <div class="nx-hero-top">
            <h1><?= e($titles[$reportType] ?? 'Relatórios') ?></h1>
            <div class="nx-hero-actions">
                <a class="nx-btn nx-btn-amber" href="?export=csv&year=<?= (int) $year ?>&from=<?= e($from) ?>&to=<?= e($to) ?>">Exportar para Excel (CSV)</a>
            </div>
        </div>
    </div>
</section>

<main class="nx-main">
    <div class="nx-container">
        <div class="nx-card">
            <?php if (empty($rows)): ?>
                <p style="color:var(--color-text-muted);">Sem registos para exportar neste relatório.</p>
            <?php else: ?>
                <div style="overflow-x:auto;">
                    <table class="nx-table">
                        <thead>
                            <tr>
                                <?php foreach (array_keys($rows[0]) as $col): ?>
                                    <th><?= e($col) ?></th>
                                <?php endforeach; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rows as $row): ?>
                            <tr>
                                <?php foreach ($row as $val): ?>
                                    <td><?= e((string) ($val ?? '-')) ?></td>
                                <?php endforeach; ?>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</main>
