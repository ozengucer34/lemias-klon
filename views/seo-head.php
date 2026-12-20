<?php $seo = seo_metadata($path, $title, $settings, !empty($admin) || isset($authMode), $description ?? null) ?>
<title><?= h($seo['title']) ?></title>
<meta name="description" content="<?= h($seo['description']) ?>">
<link rel="icon" href="/assets/portal/favicon.png" type="image/png" sizes="64x64">
<?php if (!$seo['index']): ?>
    <meta name="robots" content="noindex, follow">
<?php else: ?>
    <link rel="canonical" href="<?= h($seo['url']) ?>">
    <meta property="og:type" content="website">
    <meta property="og:locale" content="tr_TR">
    <meta property="og:site_name" content="Yeahmur">
    <meta property="og:title" content="<?= h($seo['title']) ?>">
    <meta property="og:description" content="<?= h($seo['description']) ?>">
    <meta property="og:url" content="<?= h($seo['url']) ?>">
    <meta property="og:image" content="<?= h($seo['image']) ?>">
    <meta name="twitter:card" content="summary_large_image">
    <?php if ($path === '/'): ?>
        <script type="application/ld+json"><?= json_encode(['@context' => 'https://schema.org', '@type' => 'WebSite', 'name' => 'Yeahmur', 'url' => site_origin(), 'description' => $seo['description'], 'inLanguage' => 'tr-TR'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) ?></script>
    <?php endif ?>
<?php endif ?>
