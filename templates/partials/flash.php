<?php foreach (flash_consume() as $item): ?>
    <div class="nx-alert nx-alert-<?= e($item['type']) ?>"><?= e($item['message']) ?></div>
<?php endforeach; ?>
