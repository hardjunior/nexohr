<section class="nx-hero">
    <div class="nx-container">
        <div class="nx-hero-top">
            <h1>Mensagens</h1>
            <div class="nx-hero-actions">
                <button type="button" class="nx-btn nx-btn-amber" data-toggle-target="new-msg-box">Nova Mensagem</button>
            </div>
        </div>
    </div>
</section>

<main class="nx-main">
    <div class="nx-container">
        <?php require __DIR__ . '/../../partials/flash.php'; ?>

        <div id="new-msg-box" class="nx-card" style="display:none;">
            <div class="nx-card-head"><h2 class="nx-card-title">Publicar Mensagem de Empresa</h2></div>
            <form method="post" action="/company/messages">
                <?= csrf_field() ?>
                <div class="nx-field"><label>Título *</label><input class="nx-input" name="title" required></div>
                <div class="nx-field"><label>Conteúdo *</label><textarea class="nx-textarea" name="body" rows="4" required></textarea></div>
                <button type="submit" class="nx-btn nx-btn-amber">Publicar</button>
            </form>
        </div>

        <?php if (empty($messages)): ?>
            <div class="nx-card" style="text-align:center;padding:48px 24px;">
                <p style="font-size:18px;color:var(--color-text-muted);margin:0;">Mensagens de empresa não encontradas</p>
            </div>
        <?php else: ?>
            <?php foreach ($messages as $m): ?>
                <div class="nx-card">
                    <div class="nx-card-head">
                        <strong><?= e($m['title']) ?></strong>
                        <small style="color:var(--color-text-muted);"><?= e($m['author_name']) ?> • <?= e($m['created_at']) ?></small>
                    </div>
                    <p style="margin:0;white-space:pre-line;"><?= e($m['body']) ?></p>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</main>
