<article class="article">
    <div class="page-intro">
        <h1><?= h($item['title']) ?></h1>
        <?php if ($item['subtitle'] !== ''): ?><p><?= h($item['subtitle']) ?></p><?php endif ?>
    </div>
    <?php if ($item['image']): ?><img class="article-image" src="<?= h($item['image']) ?>" alt="" width="800" height="450"><?php endif ?>
    <p class="preline article-copy"><?= h($item['body']) ?></p>
    <?php if ($item['url'] !== ''): ?><a class="text-link" href="<?= h($item['url']) ?>" rel="noopener noreferrer">Bağlantıyı aç <span class="external-icon" aria-hidden="true"></span></a><?php endif ?>
</article>
