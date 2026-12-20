<?php $meta = catalog_meta($item); $open = event_open($item); $kind = $item['kind'] ?>
<header class="catalog-heading">
    <div><h1><?= h($item['title']) ?></h1><p><?= h($item['subtitle']) ?></p></div>
    <?php if (!empty($meta['archive'])): ?><span class="catalog-tag">Arşiv kaydı</span><?php endif ?>
</header>
<section class="catalog-card event-detail">
    <?php require ROOT . '/views/catalog-logo.php' ?>
    <?php if ($item['body']): ?><p class="preline"><?= h($item['body']) ?></p><?php endif ?>
    <?php if ($meta['prize']): ?><p>Ödül <strong><?= h($meta['prize']) ?></strong></p><?php endif ?>
    <?php if ($kind !== 'ticket' && $open): ?><?php require ROOT . '/views/join-event.php' ?><?php endif ?>
    <?php if ($kind === 'ticket' && $open): ?>
        <div id="bilet">
            <h2>Bilet al</h2>
            <?php if ($user): ?>
                <form action="/biletler/talep" method="post" class="form event-ticket-form">
                    <?= csrf_input() ?><input type="hidden" name="id" value="<?= h($item['id']) ?>">
                    <label>Sponsor kullanıcı adı<input name="sponsor_account" maxlength="80" required></label>
                    <label>Onaylanan yatırım tutarı (TL)<input type="number" name="amount" min="<?= h(max(1, $meta['ticket_price'])) ?>" max="100000000" required></label>
                    <button class="portal-button portal-button-gold" type="submit">Talep gönder</button>
                </form>
            <?php else: ?><a class="portal-button portal-button-gold" href="/giris">Giriş yap</a><?php endif ?>
        </div>
    <?php endif ?>
    <?php if (!$open || ($meta['results'] ?? '')): ?>
        <section id="sonuclar" class="catalog-block">
            <h2><?= $kind === 'ticket' ? 'Sonuçlar' : 'Kazananlar' ?></h2>
            <?php if ($meta['results'] ?? ''): ?><ul class="event-result-list">
                <?php foreach (explode("\n", $meta['results']) as $winner): ?><li><?= h($winner) ?></li><?php endforeach ?>
            </ul><?php else: ?><p>Bu kayıt için kazanan listesi yayımlanmadı.</p><?php endif ?>
        </section>
    <?php endif ?>
</section>
