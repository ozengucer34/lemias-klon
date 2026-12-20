<?php
$providers = array_values(array_unique(array_filter(array_map(static fn (array $item): string => catalog_meta($item)['provider'], $entries))));
$chosen = query_value('saglayici');
$sort = query_value('sirala');
$sorts = ['yeni' => 'En yeni', 'kazanc' => 'En büyük kazanç', 'carpan' => 'En yüksek X'];
$sort = isset($sorts[$sort]) ? $sort : 'yeni';
$wins = array_map(static fn (array $item): float => (float) catalog_meta($item)['amount'], $entries);
$shown = $chosen ? array_filter($entries, static fn (array $item): bool => catalog_meta($item)['provider'] === $chosen) : $entries;
if ($sort !== 'yeni') {
    $field = $sort === 'kazanc' ? 'amount' : 'multiplier';
    usort($shown, static fn (array $a, array $b): int => catalog_meta($b)[$field] <=> catalog_meta($a)[$field]);
}
?>
<header class="catalog-heading replay-heading">
    <div><h1>Sizden Gelenler</h1><p><?= h($description) ?></p></div>
    <dl><div><dt>Replay</dt><dd><?= count($entries) ?></dd></div><div><dt>En büyük kazanç</dt><dd><?= h(points_label($wins ? max($wins) : 0)) ?> TL</dd></div></dl>
</header>
<div class="replay-layout">
    <section>
        <nav class="replay-filters" aria-label="Replay filtreleri">
            <?php foreach ($sorts as $key => $label): ?>
                <a href="/sizden-gelenler?<?= h(http_build_query(['sirala' => $key, 'saglayici' => $chosen])) ?>"<?= $sort === $key ? ' aria-current="true"' : '' ?>><?= h($label) ?></a>
            <?php endforeach ?>
            <a href="/sizden-gelenler?<?= h(http_build_query(['sirala' => $sort])) ?>"<?= $chosen === '' ? ' aria-current="true"' : '' ?>>Tüm sağlayıcılar</a>
            <?php foreach ($providers as $provider): ?>
                <a href="/sizden-gelenler?<?= h(http_build_query(['sirala' => $sort, 'saglayici' => $provider])) ?>"<?= $chosen === $provider ? ' aria-current="true"' : '' ?>><?= h($provider) ?></a>
            <?php endforeach ?>
        </nav>
        <div class="catalog-grid replay-grid">
            <?php foreach ($shown as $item): ?>
                <?php $meta = catalog_meta($item); $decor = max(0, (int) $meta['palette']) % 6 ?>
                <article class="replay-card">
                    <div class="replay-art replay-palette-<?= $decor ?>">
                        <?php if ($item['image']): ?><img src="<?= h($item['image']) ?>" width="240" height="320" alt="" loading="lazy"><?php endif ?>
                        <strong><?= h($item['title']) ?></strong>
                        <?php if ($meta['multiplier']): ?><span class="replay-multiplier"><?= h(points_label($meta['multiplier'])) ?>x</span><?php endif ?>
                        <?php if ($meta['archive']): ?><small>Arşiv</small><?php endif ?>
                    </div>
                    <div class="replay-card-info">
                        <div><h2 title="<?= h($item['title']) ?>"><?= h($item['title']) ?></h2><strong><?= h(points_label($meta['amount'])) ?> TL</strong></div>
                        <?php if ($item['url']): ?><a href="<?= h($item['url']) ?>" target="_blank" rel="noopener noreferrer ugc" aria-label="<?= h($item['title']) ?> videosunu aç">▶</a><?php endif ?>
                    </div>
                </article>
            <?php endforeach ?>
        </div>
        <?php if (!$shown): ?><p class="portal-empty portal-section-empty"><?= h($empty) ?></p><?php endif ?>
    </section>
    <aside class="catalog-card replay-submit">
        <h2>Replay Gönder</h2>
        <p>Tekrar bağlantını, oyun adını ve tutarları gönder. Onaylanan paylaşımlar galeride yayımlanır.</p>
        <form class="form" method="post" action="/sizden-gelenler/gonder">
            <?= csrf_input() ?>
            <label>Oyun<input name="title" maxlength="120" placeholder="Oyun adı" required></label>
            <label>Sağlayıcı<input name="provider" maxlength="80" placeholder="Sağlayıcı adı"></label>
            <label>Replay bağlantısı<input name="url" type="url" maxlength="2048" placeholder="https://" required></label>
            <div class="field-grid">
                <label>Bahis (TL)<input name="stake" type="number" min="1" max="10000000" placeholder="100" data-replay-stake required></label>
                <label>Kazanç (TL)<input name="amount" type="number" min="1" max="999999999" placeholder="250000" data-replay-amount required></label>
            </div>
            <p class="replay-preview">Çarpan <output data-replay-multiplier>-</output></p>
            <?php if ($user): ?><button class="portal-button portal-button-gold" type="submit">İncelemeye gönder</button>
            <?php else: ?><a class="portal-button portal-button-gold" href="/giris">Göndermek için giriş yap</a><?php endif ?>
        </form>
    </aside>
</div>
