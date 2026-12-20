<?php
$banners = [
    ['slug' => '', 'title' => $settings['hero_title'], 'body' => $settings['hero_text'],
        'image' => $heroImage, 'subtitle' => $settings['hero_button'], 'url' => $settings['hero_link']],
    ...$slides,
];
$activeSlide = array_search(query_value('slayt'), array_column($banners, 'slug'), true);
$activeSlide = $activeSlide === false ? 0 : $activeSlide;
?>
<section class="portal-hero" data-slideshow aria-label="Topluluk afişleri">
    <?php foreach ($banners as $index => $banner): ?>
        <article class="portal-slide" data-slide="<?= h($index) ?>"<?= $index !== $activeSlide ? ' hidden' : '' ?>>
            <?php if ($banner['image']): ?>
                <img class="portal-hero-art" src="<?= h($banner['image']) ?>" alt="" width="1850" height="617" <?= $index === $activeSlide ? 'fetchpriority="high"' : 'loading="lazy"' ?>>
            <?php endif ?>
            <div class="portal-hero-copy">
                <p class="portal-hero-kicker"><?= h($settings['site_name']) ?> topluluğu</p>
                <h1><?= h($banner['title']) ?></h1>
                <p class="portal-hero-description"><?= h($banner['body']) ?></p>
                <?php if ($banner['url'] !== '' && $banner['subtitle'] !== ''): ?>
                    <a class="portal-button portal-button-gold" href="<?= h($banner['url']) ?>" rel="noopener noreferrer"><?= h($banner['subtitle']) ?></a>
                <?php endif ?>
            </div>
        </article>
    <?php endforeach ?>
    <?php if (count($banners) > 1): ?>
        <nav class="portal-hero-dots" aria-label="Afiş seç">
            <?php foreach ($banners as $index => $banner): ?>
                <a href="<?= $index === 0 ? '/' : '/?slayt=' . h($banner['slug']) ?>" data-slide-link="<?= h($index) ?>"<?= $index === $activeSlide ? ' aria-current="true"' : '' ?> aria-label="<?= h($banner['title']) ?>"></a>
            <?php endforeach ?>
        </nav>
    <?php endif ?>
</section>

<div class="portal-shortcuts">
    <?php if ($settings['show_home_streamers'] === '1' && $settings['kick_url'] !== ''): ?>
        <?php $kickPortrait = media_path($settings['kick_profile_image']) ?>
        <article class="portal-shortcut portal-stream-shortcut">
            <?php if ($kickPortrait): ?><span class="avatar portal-stream-avatar"><img src="<?= h($kickPortrait) ?>" alt="" width="44" height="44"></span><?php endif ?>
            <div class="portal-shortcut-copy">
                <h2><?php if ($settings['kick_live'] === '1'): ?><span class="portal-live-dot" aria-hidden="true"></span><?php endif ?><?= h($streamer['title'] ?? $settings['site_name']) ?><?= $settings['kick_live'] === '1' ? ' yayında' : ' Kick’te' ?></h2>
                <a href="/yayincilar">Yayıncılar - Kick</a>
            </div>
            <a class="portal-button" href="<?= h($settings['kick_url']) ?>" target="_blank" rel="noopener noreferrer">İzle</a>
        </article>
    <?php endif ?>
    <article class="portal-shortcut portal-code-shortcut">
        <span class="portal-shortcut-icon"><?= portal_icon('bolt') ?></span>
        <div class="portal-shortcut-copy">
            <h2>Kod gir</h2>
            <p><?= $user ? 'Yayın kodunu kullan ve puan kazan.' : 'Ödüllerden yararlanmak için giriş yap.' ?></p>
        </div>
        <?php require ROOT . '/views/portal-code.php' ?>
    </article>
    <?php if ($settings['community_url'] !== ''): ?>
        <article class="portal-shortcut portal-join-shortcut">
            <span class="portal-shortcut-icon"><?= portal_icon('brand-telegram') ?></span>
            <div class="portal-shortcut-copy"><h2>Aramıza katıl</h2><p>Etkinlik ve kodları ilk sen duy.</p></div>
            <a class="portal-button portal-button-blue" href="<?= h($settings['community_url']) ?>" rel="noopener noreferrer">Katıl</a>
        </article>
    <?php endif ?>
</div>

<div class="portal-home-events">
    <section class="portal-raffles" aria-labelledby="raffles-title">
        <div class="portal-section-heading">
            <h2 id="raffles-title">Açık çekilişler</h2>
            <a class="portal-link" href="/cekilisler">Tümünü gör</a>
        </div>
        <div class="portal-raffle-grid">
            <?php if (!$raffles): ?><div class="portal-empty portal-raffle-empty">Şu an açık çekiliş yok.</div><?php endif ?>
            <?php foreach ($raffles as $item): ?><?php require ROOT . '/views/portal-event-card.php' ?><?php endforeach ?>
        </div>
    </section>
    <section class="portal-duels" aria-labelledby="duels-title">
        <div class="portal-section-heading">
            <h2 id="duels-title">Düellolar</h2>
            <a class="portal-link portal-link-gold" href="/duello">Düelloları gör</a>
        </div>
        <?php if (!$duels): ?><p class="portal-empty portal-duel-empty">Şu an açık düello yok.</p><?php endif ?>
        <?php foreach ($duels as $item): ?><?php require ROOT . '/views/portal-event-card.php' ?><?php endforeach ?>
    </section>
</div>

<section class="portal-home-section" aria-labelledby="sponsors-title">
    <div class="portal-section-heading">
        <h2 id="sponsors-title">Öne çıkan sponsorlar</h2>
        <a class="portal-link" href="/sponsors">Tümünü gör</a>
    </div>
    <?php if ($sponsors): ?>
        <div class="portal-card-grid">
            <?php foreach ($sponsors as $item): ?><?php require ROOT . '/views/sponsor-card.php' ?><?php endforeach ?>
        </div>
    <?php else: ?>
        <p class="portal-empty portal-sponsor-empty">Yayında sponsor bulunmuyor.</p>
    <?php endif ?>
</section>

<?php
$networks = [
    ['Instagram', 'brand-instagram', 'Fotoğraflar ve hikayeler', $settings['instagram_url'], 'Takip Et', 'pink'],
    ['Kick', 'brand-kick', 'Canlı yayınlar', $settings['kick_url'], 'Takip Et', 'green'],
    ['Telegram', 'brand-telegram', 'Etkinlik duyuruları', $settings['telegram_url'], 'Aramıza Katıl', 'blue'],
    ['YouTube', 'brand-youtube', 'Videolar ve klipler', $settings['youtube_url'], 'Takip Et', 'red'],
];
$networks = array_filter($networks, static fn (array $network): bool => $network[3] !== '');
foreach ($social as $link) {
    $networks[] = [$link['title'], 'external-link', $link['subtitle'], $link['url'], 'Takip Et', 'gold'];
}
?>
<?php if ($networks): ?>
<section class="portal-home-section" aria-labelledby="follow-title">
    <div class="portal-section-heading"><h2 id="follow-title">Bizi takip et</h2></div>
    <div class="portal-card-grid portal-social-grid">
        <?php foreach ($networks as [$label, $icon, $description, $url, $action, $color]): ?>
            <a class="portal-social-card <?= h($color) ?>" href="<?= h($url) ?>" target="_blank" rel="noopener noreferrer">
                <span class="portal-social-icon"><?= portal_icon($icon) ?></span>
                <span class="portal-social-copy"><strong><?= h($label) ?></strong><small><?= h($description) ?></small></span>
                <span class="portal-button"><?= h($action) ?></span>
            </a>
        <?php endforeach ?>
    </div>
</section>
<?php endif ?>
