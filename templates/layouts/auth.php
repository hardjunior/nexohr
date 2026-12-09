<?php
$cfg = require dirname(__DIR__, 2) . '/config/app.php';
$seo = $cfg['seo'] ?? [];
$baseUrl = rtrim((string) ($cfg['base_url'] ?? 'https://nexohr.pt'), '/');
$canonicalPath = $canonicalPath ?? null;
$pageTitle = (string) ($title ?? 'NexoHR');
$pageDesc = (string) ($description ?? ($seo['default_description'] ?? ''));
$pageRobots = (string) ($robots ?? 'noindex, nofollow');
?>
<!DOCTYPE html>
<html lang="pt-PT">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?></title>
    <?php if ($pageDesc !== ''): ?>
    <meta name="description" content="<?= e($pageDesc) ?>">
    <?php endif; ?>
    <meta name="robots" content="<?= e($pageRobots) ?>">
    <meta name="theme-color" content="#00abc1">
    <?php if (!empty($canonicalPath)): ?>
    <link rel="canonical" href="<?= e($baseUrl . $canonicalPath) ?>">
    <?php endif; ?>
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <link rel="stylesheet" href="/assets/css/nexohr.css">
</head>
<body>
<?= $content ?>
<script src="/assets/js/app.js"></script>
</body>
</html>
