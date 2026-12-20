<?php if ($path === '/duello'): ?>
    <div class="catalog-steps duel-steps">
        <section><span>1</span><div><b>Katıl</b><small>Katıl düğmesiyle adını listeye ekle.</small></div></section>
        <section><span>2</span><div><b>Canlı çekiliş</b><small>Yayında iki kişi seçilir.</small></div></section>
        <section><span>3</span><div><b>Kazanan açıklanır</b><small>Sonucu bu sayfadan takip et.</small></div></section>
    </div>
<?php endif ?>
<?php foreach ($entries as $item): ?>
    <?php $meta = catalog_meta($item); $isOpen = event_open($item); ?>
    <article class="catalog-card duel-stage<?= $isOpen ? ' duel-open' : '' ?>">
        <header><span class="catalog-tag<?= $isOpen ? ' green' : '' ?>"><?= $isOpen ? 'Katılım açık' : 'Sonuçlandı' ?></span><h2><?= h($item['title']) ?></h2></header>
        <?php if ($path === '/duello'): ?>
            <div class="duel-arena">
                <div class="duel-player"><span>?</span><b><?= h($meta['player_one'] ?: '1. oyuncu') ?></b><?php if (!$meta['player_one']): ?><small>Canlı yayında seçilecek</small><?php endif ?></div>
                <div class="duel-join">
                    <?php if ($isOpen): ?><?php require ROOT . '/views/join-event.php' ?>
                    <?php else: ?><a class="portal-button portal-button-gold" href="<?= h(event_path($item)) ?>#sonuclar">Sonuç</a><?php endif ?>
                </div>
                <div class="duel-player"><span>?</span><b><?= h($meta['player_two'] ?: '2. oyuncu') ?></b><?php if (!$meta['player_two']): ?><small>Canlı yayında seçilecek</small><?php endif ?></div>
            </div>
        <?php else: ?>
            <p class="preline"><?= h($item['body']) ?></p>
            <?php if ($isOpen): ?><?php require ROOT . '/views/join-event.php' ?><?php endif ?>
        <?php endif ?>
        <footer><b><?= h(points_label($counts[$item['id']] ?? 0)) ?></b> katılımcı
            <?php if ($meta['prize']): ?><strong><?= h($meta['prize']) ?></strong><?php endif ?>
            <a class="portal-link" href="<?= h(event_path($item)) ?>">Detaylar</a>
        </footer>
    </article>
<?php endforeach ?>
<?php if (!$entries): ?><p class="portal-empty portal-section-empty"><?= h($empty) ?></p><?php endif ?>
