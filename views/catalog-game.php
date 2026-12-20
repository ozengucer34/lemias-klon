<a class="catalog-card daily-feature" href="/cark">
    <span class="daily-feature-dial" aria-hidden="true"></span>
    <div><span class="catalog-tag gold">Günde bir hak</span><h2><?= h($settings['wheel_title']) ?></h2><p><?= h($settings['wheel_text']) ?></p></div>
    <span class="portal-button portal-button-gold">Çevir</span>
</a>
<div class="catalog-card game-wallet">
    <img src="/assets/portal/favicon.png" alt="" width="31" height="31">
    <div><small>Oyun puanı</small><strong><?= $user ? h(points_label(wallet_balance($user['id']))) : 'Giriş yap, oyna' ?></strong></div>
    <p>Her ay 10.000 oyun puanıyla başla.</p>
    <?php if (!$user): ?><a class="portal-button portal-button-gold" href="/giris">Giriş yap</a><?php endif ?>
</div>
<div class="catalog-grid six">
    <?php foreach ($entries as $item): ?>
        <a class="catalog-card game-card" href="/oyun/<?= h($item['slug']) ?>">
            <div class="game-card-art">
                <?php if ($item['image']): ?><img src="<?= h($item['image']) ?>" width="250" height="310" alt="" loading="lazy"><?php endif ?>
                <span class="catalog-tag gold"><?= event_open($item) ? 'Oyna' : 'Yakında' ?></span>
            </div>
            <div class="game-card-copy"><h2><?= h($item['title']) ?></h2><p><?= h($item['body']) ?></p></div>
        </a>
    <?php endforeach ?>
</div>
<?php if (!$entries): ?><p class="portal-empty portal-section-empty"><?= h($empty) ?></p><?php endif ?>
<section class="catalog-block game-ranking" aria-labelledby="ranking-title">
    <h2 id="ranking-title">Oyun puanı sıralaması</h2>
    <div class="game-ranking-layout">
        <aside class="catalog-card game-ranking-prizes">
            <img src="/assets/portal/favicon.png" alt="" width="34" height="34">
            <h3>Ayın ödülleri</h3>
            <?php if ($settings['ranking_prizes']): ?>
                <ol><?php foreach (explode("\n", $settings['ranking_prizes']) as $row): ?><li><?= h($row) ?></li><?php endforeach ?></ol>
            <?php endif ?>
            <p>Oyun puanları her ay yenilenir.</p>
        </aside>
        <ol class="catalog-card game-ranking-rows">
            <?php $board = game_board() ?>
            <?php if (!$board): ?><li><p>Sıralamaya henüz oyuncu girmedi.</p></li><?php endif ?>
            <?php foreach ($board as $index => $player): ?>
                <li><span><?= $index + 1 ?>.</span>
                    <?php if ($player['avatar']): ?><span class="avatar mini<?= avatar_class($player['avatar']) ?>"><img src="<?= h($player['avatar']) ?>" alt="" width="27" height="27"></span><?php endif ?>
                    <strong><?= h($player['display_name']) ?></strong>
                    <img src="/assets/portal/favicon.png" alt="" width="19" height="19"><b><?= h(points_label($player['balance'])) ?></b>
                </li>
            <?php endforeach ?>
        </ol>
    </div>
</section>
