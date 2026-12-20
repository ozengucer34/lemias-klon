<?php
$storeGroups = ['cash' => [], 'prize' => []];
$stockOnly = query_value('stok') === '1';
foreach ($entries as $item) {
    $meta = catalog_meta($item);
    if (!$stockOnly || $meta['group'] === 'cash' || $meta['stock'] > 0) {
        $storeGroups[$meta['group']][] = $item;
    }
}
$distributed = (int) db()->query("SELECT coalesce(sum(price), 0) FROM store_orders WHERE status = 'approved'")->fetchColumn();
?>
<header class="catalog-card store-banner">
    <div><h1>Store</h1><p>Yeahmur Puan ile dilediğin gibi harca</p></div>
    <dl>
        <?php if ($settings['store_refresh']): ?><div><dt>Sonraki yenilenme</dt><dd><?= h($settings['store_refresh']) ?></dd></div><?php endif ?>
        <div><dt>Dağıtılan ödül puanı</dt><dd><?= h(points_label($distributed)) ?></dd></div>
        <div><dt>Ürün adedi</dt><dd><?= count($storeGroups['cash']) ?></dd></div>
        <?php if ($user): ?><div><dt>Puanın</dt><dd><?= h(points_label($user['points'])) ?></dd></div><?php endif ?>
    </dl>
</header>
<?php foreach (['cash' => ['Nakit ve bakiye', 'Puanla alınabilecek bakiye ve ödüller.'], 'prize' => ['Ödüller', 'VIP etiketli ödüller VIP üyelere açık.']] as $group => [$label, $note]): ?>
    <section class="catalog-block">
        <div class="catalog-heading compact">
            <div><h2><?= h($label) ?></h2><p><?= h($note) ?></p></div>
            <?php if ($group === 'prize'): ?><a class="portal-button" href="<?= $stockOnly ? '/store#oduller' : '/store?stok=1#oduller' ?>"><?= $stockOnly ? 'Tüm ödüller' : 'Sadece stokta olanlar' ?></a><?php endif ?>
        </div>
        <div class="catalog-grid three"<?= $group === 'prize' ? ' id="oduller"' : '' ?>>
            <?php foreach ($storeGroups[$group] as $item): ?>
                <?php $meta = catalog_meta($item); $available = $meta['stock'] > 0 && event_open($item); ?>
                <article class="catalog-card store-product<?= $meta['stock'] < 1 ? ' catalog-finished' : '' ?>">
                    <div class="store-product-info">
                        <span class="catalog-tag gold store-price"><img src="/assets/portal/favicon.png" alt="" width="19" height="19"><?= h(points_label($meta['price'])) ?></span>
                        <?php if ($meta['vip_only']): ?><span class="catalog-tag gold">VIP</span><?php endif ?>
                        <h3><?= h($item['title']) ?></h3>
                        <p><?= h($item['subtitle'] ?: $item['body']) ?></p>
                        <div class="store-product-purchase">
                            <?php if ($available && (!$user || !$meta['vip_only'] || $user['vip'])): ?>
                                <?php if ($user): ?>
                                    <form method="post" action="/store/talep" data-confirm="<?= h($item['title'] . ' için ' . points_label($meta['price']) . ' puanlık talep gönderilsin mi?') ?>">
                                        <?= csrf_input() ?><input type="hidden" name="id" value="<?= h($item['id']) ?>">
                                        <button class="portal-button portal-button-gold" type="submit">Satın al</button>
                                    </form>
                                <?php else: ?><a class="portal-button portal-button-gold" href="/giris">Satın al</a><?php endif ?>
                            <?php else: ?>
                                <span class="catalog-tag"><?= $meta['stock'] < 1 ? 'Stok yok' : ($available ? 'VIP' : 'Satış kapalı') ?></span>
                            <?php endif ?>
                            <progress max="<?= h(max(1, $meta['capacity'])) ?>" value="<?= h(min($meta['capacity'], $meta['stock'])) ?>" aria-label="Stok"></progress>
                            <small><?= h($meta['stock'] . '/' . $meta['capacity']) ?></small>
                        </div>
                    </div>
                    <?php if ($item['image']): ?><img class="store-product-image" src="<?= h($item['image']) ?>" alt="" width="144" height="144" loading="lazy"><?php endif ?>
                </article>
            <?php endforeach ?>
        </div>
        <?php if (!$storeGroups[$group]): ?><p class="portal-empty portal-section-empty">Bu bölümde ürün bulunmuyor.</p><?php endif ?>
    </section>
<?php endforeach ?>
<?php if ($settings['store_note'] || $settings['telegram_url']): ?>
    <div class="catalog-card store-note"><p><?= h($settings['store_note']) ?></p>
        <?php if ($settings['telegram_url']): ?><a class="portal-button" href="<?= h($settings['telegram_url']) ?>" rel="noopener noreferrer" target="_blank">Telegram kanalı</a><?php endif ?>
    </div>
<?php endif ?>
