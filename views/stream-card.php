<article class="stream-card">
    <?php if ($item['url'] !== ''): ?>
        <a href="<?= h($item['url']) ?>" rel="noopener noreferrer" target="_blank">
    <?php endif ?>
    <div class="stream-image">
        <?php if ($item['image'] !== null): ?>
            <img src="<?= h($item['image']) ?>" alt="" loading="lazy" width="640" height="360">
        <?php endif ?>
    </div>
    <div class="card-copy">
        <div>
            <h3><?= h($item['title']) ?></h3>
            <?php if ($item['subtitle'] !== ''): ?><p class="muted handle"><?= h($item['subtitle']) ?></p><?php endif ?>
        </div>
        <?php if ($item['url'] !== ''): ?><span aria-hidden="true" class="card-arrow"><span class="external-icon"></span></span><?php endif ?>
        <?php if ($item['body'] !== ''): ?><p class="card-description"><?= h($item['body']) ?></p><?php endif ?>
    </div>
    <?php if ($item['url'] !== ''): ?></a><?php endif ?>
</article>
