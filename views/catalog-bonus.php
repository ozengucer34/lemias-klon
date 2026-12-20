<div class="catalog-bonus-list">
    <?php foreach ($entries as $item): ?>
        <?php $meta = catalog_meta($item) ?>
        <article class="catalog-card catalog-bonus">
            <?php require ROOT . '/views/catalog-logo.php' ?>
            <div class="catalog-bonus-copy">
                <?php if ($meta['tag']): ?><span class="catalog-tag gold"><?= h($meta['tag']) ?></span><?php endif ?>
                <h2><?= h($item['title']) ?></h2>
                <?php if ($item['body']): ?><p><?= h($item['body']) ?></p><?php endif ?>
            </div>
            <strong><?= h($meta['amount'] ?: '-') ?></strong>
            <?php if ($item['url']): ?>
                <a class="portal-button portal-button-gold" href="<?= h($item['url']) ?>" rel="noopener noreferrer sponsored" target="_blank">Bonusu al</a>
            <?php else: ?><span class="catalog-tag">Bağlantı bekleniyor</span><?php endif ?>
        </article>
    <?php endforeach ?>
</div>
<?php if (!$entries): ?><p class="portal-empty portal-section-empty"><?= h($empty) ?></p><?php endif ?>
