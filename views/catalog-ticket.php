<?php
$sales = array_values(array_filter($entries, static fn (array $item): bool => catalog_meta($item)['state'] === 'open'));
$pool = $sales ? catalog_meta($sales[0])['prize'] : '';
?>
<header class="catalog-card ticket-hero">
    <div>
        <?php if ($sales): ?><span class="catalog-tag green"><?= count($sales) ?> etkinlik açık</span><?php endif ?>
        <h1>Yatırımın <strong>bilete dönüşsün</strong></h1>
        <p>Her bilet bir numara. Çekiliş canlı yayında.</p>
        <div class="catalog-steps">
            <section><span>1</span><div><b>Yatırım yap</b><small>Sponsor sitede</small></div></section>
            <section><span>2</span><div><b>Tutarını yaz</b><small>Bilet talebi</small></div></section>
            <section><span>3</span><div><b>Canlı çekiliş</b><small>Numaran çıksın</small></div></section>
        </div>
    </div>
    <div class="ticket-art" aria-hidden="true">
        <div class="ticket-sample"><img src="/assets/portal/favicon.png" width="46" height="46" alt=""><div><small>YEAHMUR BİLET</small><strong>Y190700</strong></div></div>
        <?php if ($pool): ?><span class="ticket-pool">Dağıtılacak ödül <b><?= h($pool) ?></b></span><?php endif ?>
    </div>
</header>
<section class="catalog-block">
    <h2>Bilet etkinlikleri</h2>
    <div class="catalog-grid two">
        <?php foreach ($entries as $item): ?>
            <?php
            $meta = catalog_meta($item);
            $open = $meta['state'] === 'open';
            $sold = $meta['archive'] ? $meta['reference_count'] : ticket_numbers_sold($item['id']);
            $detail = event_path($item);
            ?>
            <article class="catalog-card ticket-card">
                <div class="ticket-card-head">
                    <?php require ROOT . '/views/catalog-logo.php' ?>
                    <div><span class="catalog-tag<?= $open ? ' green' : '' ?>"><?= $open ? ($meta['archive'] ? 'Arşiv' : 'Satış açık') : 'Sonuçlandı' ?></span><h3><?= h($item['title']) ?></h3></div>
                </div>
                <div class="ticket-prize"><small>Dağıtılacak ödül</small><strong><?= h($meta['prize'] ?: '-') ?></strong></div>
                <div class="catalog-meta">
                    <span>1 bilet = <b><?= h(points_label($meta['ticket_price'])) ?> TL</b> yatırım</span>
                    <span>Dağıtılan <b><?= h(points_label($sold)) ?></b> / <?= h(points_label($meta['capacity'])) ?></span>
                </div>
                <progress value="<?= h(min($sold, $meta['capacity'])) ?>" max="<?= h(max(1, $meta['capacity'])) ?>" aria-label="Dağıtılan bilet"></progress>
                <?php if ($meta['tiers']): ?>
                    <ol class="ticket-tiers">
                        <?php foreach (array_slice(explode("\n", $meta['tiers']), 0, 4) as $tier): ?>
                            <?php $pair = explode(' x ', $tier, 2) ?>
                            <li><b><?= ctype_digit($pair[0]) ? h(points_label((int) $pair[0]) . ' TL') : h($pair[0]) ?></b><?php if (isset($pair[1])): ?><small>x<?= h($pair[1]) ?></small><?php endif ?></li>
                        <?php endforeach ?>
                    </ol>
                <?php endif ?>
                <footer class="catalog-action-row">
                    <a class="portal-link" href="<?= h($detail) ?>">Detaylar</a>
                    <?php if ($meta['result_count'] || $meta['results']): ?><a class="portal-button" href="<?= h($detail) ?>#sonuclar">Sonuçlar<?= $meta['result_count'] ? ' - ' . h($meta['result_count']) : '' ?></a><?php endif ?>
                    <?php if ($item['url']): ?><a class="portal-button" href="<?= h($item['url']) ?>" target="_blank" rel="noopener noreferrer sponsored">Siteye git</a><?php endif ?>
                    <?php if (event_open($item)): ?><a class="portal-button portal-button-gold" href="<?= h($detail) ?>#bilet">Bilet al</a><?php endif ?>
                </footer>
            </article>
        <?php endforeach ?>
    </div>
    <?php if (!$entries): ?><p class="portal-empty portal-section-empty"><?= h($empty) ?></p><?php endif ?>
</section>
