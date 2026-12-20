<?php
$meta = catalog_meta($item);
$listCard = $path === '/sponsors';
$feature = $listCard && $meta['featured'];
$background = media_path($meta['background']);
?>
<article class="portal-sponsor-card catalog-sponsor-card<?= $feature ? ' catalog-featured-sponsor' : '' ?> catalog-tone-<?= h($meta['theme']) ?>">
    <?php if ($listCard && $background): ?><img class="catalog-sponsor-bg" src="<?= h($background) ?>" alt="" loading="lazy"><?php endif ?>
    <div class="portal-sponsor-logo">
        <?php if ($item['image']): ?><img src="<?= h($item['image']) ?>" alt="<?= h($item['title']) ?>" width="145" height="44" loading="lazy"><?php else: ?><strong><?= h($item['title']) ?></strong><?php endif ?>
    </div>
    <?php if ($item['subtitle'] || $item['body']): ?><p><?= h($item['subtitle'] ?: $item['body']) ?></p><?php endif ?>
    <?php if ($listCard): ?>
        <footer>
            <?php if ($meta['tag'] && !$feature): ?><span class="catalog-tag gold"><?= h($meta['tag']) ?></span><?php endif ?>
            <?php if ($item['url']): ?>
                <a class="portal-button<?= $feature ? ' portal-button-gold' : '' ?>" href="<?= h($item['url']) ?>" target="_blank" rel="noopener noreferrer sponsored">Siteye git</a>
            <?php elseif ($item['body'] && $item['body'] !== $item['subtitle']): ?>
                <details><summary>Detaylar</summary><p class="preline"><?= h($item['body']) ?></p></details>
            <?php endif ?>
        </footer>
    <?php endif ?>
</article>
