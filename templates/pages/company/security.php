<section class="nx-hero">
    <div class="nx-container"><div class="nx-hero-top"><h1>Segurança &amp; Acesso Único</h1></div></div>
</section>

<main class="nx-main">
    <div class="nx-container">
        <div class="nx-card">
            <div class="nx-card-head"><h2 class="nx-card-title">Histórico de Sessão Única (Utilizador Atual)</h2></div>
            <table class="nx-table">
                <thead><tr><th>IP</th><th>Dispositivo / User-Agent</th><th>Iniciada em</th><th>Última atividade</th><th>Estado</th></tr></thead>
                <tbody>
                    <?php foreach ($sessions as $s): ?>
                    <tr>
                        <td><code><?= e($s['ip_address']) ?></code></td>
                        <td style="max-width:300px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= e($s['user_agent']) ?></td>
                        <td><?= e($s['created_at']) ?></td>
                        <td><?= e($s['last_seen_at']) ?></td>
                        <td>
                            <?php if (empty($s['revoked_at'])): ?>
                                <span class="nx-badge nx-badge-success">Sessão Única Ativa</span>
                            <?php else: ?>
                                <span class="nx-badge nx-badge-muted">Revogada (<?= e($s['revoke_reason']) ?>)</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="nx-card">
            <div class="nx-card-head"><h2 class="nx-card-title">Auditoria de Segurança da Empresa</h2></div>
            <table class="nx-table">
                <thead><tr><th>Data</th><th>Evento</th><th>Utilizador</th><th>Descrição</th><th>IP</th></tr></thead>
                <tbody>
                    <?php foreach ($logs as $l): ?>
                    <tr>
                        <td><?= e($l['created_at']) ?></td>
                        <td><code><?= e($l['event_type']) ?></code></td>
                        <td><?= e($l['user_email'] ?? '-') ?></td>
                        <td><?= e($l['description']) ?></td>
                        <td><code><?= e($l['ip_address']) ?></code></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>
