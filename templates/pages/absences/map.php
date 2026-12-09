<section class="nx-hero">
    <div class="nx-container">
        <div class="nx-hero-top">
            <h1>Mapa de Férias Anual (<?= (int) $year ?>)</h1>
            <div class="nx-hero-actions no-print">
                <button type="button" class="nx-btn nx-btn-amber" onclick="window.print()">Imprimir Mapa</button>
                <a class="nx-btn nx-btn-white" href="/days-off">Voltar</a>
            </div>
        </div>
    </div>
</section>

<main class="nx-main">
    <div class="nx-container">
        <div class="nx-card">
            <table class="nx-table">
                <thead><tr><th>Código</th><th>Colaborador</th><th>Direito Anual</th><th>Dias Gozados (Aprovados)</th><th>Dias Livres</th></tr></thead>
                <tbody>
                    <?php foreach ($balances as $b): $left = max(0, (float) $b['annual_vacation_days'] - (float) $b['used_days']); ?>
                    <tr>
                        <td><?= e($b['employee_code'] ?: '-') ?></td>
                        <td><strong><?= e($b['full_name']) ?></strong></td>
                        <td><?= (int) $b['annual_vacation_days'] ?></td>
                        <td><?= number_format((float) $b['used_days'], 1, ',', '.') ?></td>
                        <td><strong><?= number_format($left, 1, ',', '.') ?></strong></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>
