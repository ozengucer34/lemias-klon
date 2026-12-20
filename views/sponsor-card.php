<article class="portal-sponsor-card">
    <?php if ($item['url'] !== ''): ?><a href="<?= h($item['url']) ?>" rel="noopener noreferrer" target="_blank"><?php endif ?>
    <div class="portal-sponsor-logo">
        <?php if ($item['image']): ?><img src="<?= h($item['image']) ?>" alt="<?= h($item['title']) ?>" width="180" height="48" loading="lazy"><?php else: ?><h3><?= h($item['title']) ?></h3><?php endif ?>
    </div>
    <p class="preline"><?= h($item['body'] ?: $item['subtitle']) ?></p>
    <?php if ($item['url'] !== ''): ?></a><?php endif ?>
</article>
