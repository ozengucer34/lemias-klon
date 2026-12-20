<div class="portal-page-heading">
    <span class="portal-page-icon"><?= portal_icon('search') ?></span>
    <div><h1>Arama</h1><?php if ($term !== ''): ?><p>“<?= h($term) ?>” için sonuçlar</p><?php endif ?></div>
</div>
<?php if ($results): ?>
    <ul class="portal-search-results">
        <?php foreach ($results as $item): ?>
            <li><a href="<?= h($item['url']) ?>" rel="noopener noreferrer"><strong><?= h($item['title']) ?></strong><?= portal_icon('arrow-right') ?></a></li>
        <?php endforeach ?>
    </ul>
<?php else: ?>
    <p class="portal-empty portal-section-empty"><?= $term === '' ? 'Site menüsünü veya içerikleri arayın.' : 'Aramanıza uygun sonuç bulunamadı.' ?></p>
<?php endif ?>
