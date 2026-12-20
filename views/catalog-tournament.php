<?php foreach ($entries as $item): ?>
    <?php $meta = catalog_meta($item); $coming = $meta['state'] === 'paused' ?>
    <article class="catalog-card vip-stage<?= $coming ? ' vip-coming' : '' ?>">
        <div class="vip-back"<?= $coming ? ' aria-hidden="true"' : '' ?>>
            <header><?php require ROOT . '/views/catalog-logo.php' ?><b><?= h($settings['site_name']) ?> VIP</b></header>
            <p><?= h($meta['date_label']) ?></p><strong><?= h($meta['prize']) ?></strong>
            <div class="vip-podium"><span></span><span></span><span></span></div>
            <?php if ($item['image']): ?><img class="vip-mark" src="<?= h($item['image']) ?>" alt="" width="260" height="220"><?php endif ?>
        </div>
        <?php if ($coming): ?>
            <div class="vip-overlay"><h2>Yakında</h2><p><?= h($item['body']) ?></p></div>
        <?php else: ?>
            <div class="vip-details"><p><?= h($item['body']) ?></p><?php if (event_open($item)): ?><?php require ROOT . '/views/join-event.php' ?><?php endif ?>
                <a class="portal-link" href="<?= h(event_path($item)) ?>">Detaylar</a>
            </div>
        <?php endif ?>
    </article>
<?php endforeach ?>
<?php if (!$entries): ?><p class="portal-empty portal-section-empty"><?= h($empty) ?></p><?php endif ?>
