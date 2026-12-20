<article class="announcement">
    <?php if ($item['image']): ?><img src="<?= h($item['image']) ?>" alt="" loading="lazy" width="640" height="360"><?php endif ?>
    <div class="announcement-copy">
        <?php if ($item['subtitle'] !== ''): ?><p class="eyebrow"><?= h($item['subtitle']) ?></p><?php endif ?>
        <h3><?= h($item['title']) ?></h3>
        <p class="preline"><?= h($item['body']) ?></p>
        <?php if ($item['url'] !== ''): ?><a class="text-link" href="<?= h($item['url']) ?>" rel="noopener noreferrer" target="_blank">Bağlantıyı aç <span class="external-icon" aria-hidden="true"></span></a><?php endif ?>
    </div>
</article>
