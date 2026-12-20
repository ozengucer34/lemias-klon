<?php $meta = catalog_meta($item); $engine = $meta['engine']; $multiStep = in_array($engine, ['blackjack', 'mayin'], true) ?>
<header class="catalog-heading"><div><h1><?= h($item['title']) ?></h1><p><?= h($item['body']) ?></p></div><a class="portal-button" href="/oyunlar">Tüm oyunlar</a></header>
<div class="catalog-card game-play-card">
    <?php if ($item['image']): ?><img src="<?= h($item['image']) ?>" alt="" width="200" height="240"><?php endif ?>
    <section>
        <?php if ($result): ?><h2><?= h($result['text']) ?></h2><p role="status"><?= h(points_label($result['reward'])) ?> oyun puanı dönüşü</p><?php endif ?>
        <?php if (!event_open($item) && (!$round || $round['finished'])): ?>
            <p>Yakında</p>
        <?php elseif (!$user): ?>
            <a class="portal-button portal-button-gold" href="/giris">Giriş yap ve oyna</a>
        <?php elseif ($multiStep): ?>
            <?php require ROOT . '/views/game-round.php' ?>
        <?php elseif (in_array($engine, ['zar', 'rulet', 'cark'], true)): ?>
            <p><strong><?= h(points_label(wallet_balance($user['id']))) ?></strong> oyun puanın var.</p>
            <form class="form game-play-form" method="post" action="/oyun/oyna">
                <?= csrf_input() ?><input type="hidden" name="id" value="<?= h($item['id']) ?>">
                <label>Oyun puanı<input name="bet" type="number" min="10" max="1000" value="10" required></label>
                <?php
                $picks = match ($engine) {
                    'zar' => ['under' => '1-50', 'over' => '51-100'],
                    'rulet' => ['red' => 'Kırmızı', 'black' => 'Siyah', 'green' => 'Yeşil'],
                    default => ['spin' => 'Çevir'],
                };
                ?>
                <div class="game-pick">
                    <?php foreach ($picks as $value => $label): ?>
                        <button class="portal-button portal-button-gold" type="submit" name="pick" value="<?= h($value) ?>"><?= h($label) ?></button>
                    <?php endforeach ?>
                </div>
            </form>
        <?php endif ?>
    </section>
</div>
