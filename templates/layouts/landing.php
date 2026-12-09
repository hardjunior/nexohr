<?php
$cfg = $appConfig ?? (require dirname(__DIR__, 2) . '/config/app.php');
$seo = $cfg['seo'] ?? [];
$baseUrl = rtrim((string) ($cfg['base_url'] ?? 'https://nexohr.pt'), '/');
$canonicalPath = (string) ($canonicalPath ?? '/');
$canonicalUrl = $baseUrl . ($canonicalPath === '/' ? '/' : $canonicalPath);
$pageTitle = (string) ($title ?? ($seo['default_title'] ?? 'NexoHR — Software de Gestão de Recursos Humanos'));
$pageDesc = (string) ($description ?? ($seo['default_description'] ?? ''));
$pageKeywords = (string) ($keywords ?? ($seo['default_keywords'] ?? ''));
$pageRobots = (string) ($robots ?? 'index, follow');
$ogImagePath = (string) ($ogImage ?? ($seo['og_image'] ?? '/assets/img/hero-workspace.jpg'));
$ogImageUrl = str_starts_with($ogImagePath, 'http') ? $ogImagePath : $baseUrl . $ogImagePath;
?>
<!DOCTYPE html>
<html lang="pt-PT">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?></title>
    <meta name="description" content="<?= e($pageDesc) ?>">
    <?php if ($pageKeywords !== ''): ?>
    <meta name="keywords" content="<?= e($pageKeywords) ?>">
    <?php endif; ?>
    <meta name="robots" content="<?= e($pageRobots) ?>">
    <meta name="author" content="NexoHR">
    <meta name="theme-color" content="#00abc1">

    <link rel="canonical" href="<?= e($canonicalUrl) ?>">
    <link rel="alternate" hreflang="pt-PT" href="<?= e($canonicalUrl) ?>">
    <link rel="alternate" hreflang="x-default" href="<?= e($canonicalUrl) ?>">

    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <link rel="manifest" href="/site.webmanifest">

    <!-- Open Graph / Partilha Social -->
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="<?= e($seo['site_name'] ?? 'NexoHR') ?>">
    <meta property="og:locale" content="<?= e($seo['locale'] ?? 'pt_PT') ?>">
    <meta property="og:title" content="<?= e($pageTitle) ?>">
    <meta property="og:description" content="<?= e($pageDesc) ?>">
    <meta property="og:url" content="<?= e($canonicalUrl) ?>">
    <meta property="og:image" content="<?= e($ogImageUrl) ?>">
    <meta property="og:image:alt" content="NexoHR — Plataforma de Gestão de Recursos Humanos">

    <!-- Twitter / X Cards -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= e($pageTitle) ?>">
    <meta name="twitter:description" content="<?= e($pageDesc) ?>">
    <meta name="twitter:image" content="<?= e($ogImageUrl) ?>">

    <link rel="stylesheet" href="/assets/css/nexohr.css">
    <?php if (!empty($structuredDataJson)): ?>
    <script type="application/ld+json"><?= $structuredDataJson ?></script>
    <?php endif; ?>
</head>
<body class="nx-landing-body">
<?= $content ?>
<script src="/assets/js/app.js"></script>
</body>
</html>
