<span class="catalog-logo">
    <?php if ($item['image']): ?>
        <img src="<?= h($item['image']) ?>" alt="" width="140" height="45" loading="lazy">
    <?php elseif ($logo): ?>
        <img src="<?= h($logo) ?>" alt="" width="140" height="45" loading="lazy">
    <?php else: ?>
        <strong><?= h($settings['site_name']) ?></strong>
    <?php endif ?>
</span>
