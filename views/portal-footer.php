<?php
$footerImage = $holiday ? media_path($settings['footer_image']) : null;
$channels = [
    ['Instagram', $settings['instagram_url'], 'brand-instagram'],
    ['Kick', $settings['kick_url'], 'brand-kick'],
    ['Telegram', $settings['telegram_url'], 'brand-telegram'],
    ['YouTube', $settings['youtube_url'], 'brand-youtube'],
];
foreach ($social as $link) {
    $channels[] = [$link['title'], $link['url'], 'external-link'];
}
?>
<footer class="portal-footer catalog-footer">
    <?php if ($footerImage): ?><img class="catalog-footer-image" src="<?= h($footerImage) ?>" alt="" loading="lazy"><?php endif ?>
    <div class="catalog-footer-columns">
        <div class="catalog-footer-brand">
            <a class="portal-brand" href="/">
                <?php if ($logo): ?><img src="<?= h($logo) ?>" width="124" height="49" alt="<?= h($siteName) ?>"><?php else: ?><?= h($siteName) ?><?php endif ?>
            </a>
            <p><?= h($settings['footer_text']) ?></p>
        </div>
        <section><h2>Sosyal</h2>
            <?php foreach ($channels as [$label, $url, $icon]): ?>
                <?php if ($url): ?><a href="<?= h($url) ?>" rel="noopener noreferrer" target="_blank"><?= portal_icon($icon) ?> <?= h($label) ?></a><?php endif ?>
            <?php endforeach ?>
        </section>
        <section><h2>Keşfet</h2>
            <?php foreach ($menu as $link): ?>
                <?php if (in_array($link['url'], ['/', '/sponsors', '/cekilisler', '/biletler', '/store', '/sizden-gelenler', '/deneme-bonuslari'], true)): ?>
                    <a href="<?= h($link['url']) ?>" rel="noopener noreferrer"><?= h($link['title']) ?></a>
                <?php endif ?>
            <?php endforeach ?>
            <a href="/mersobahis-etkinlikleri">Mersobahis Etkinlikleri</a>
        </section>
        <section><h2>Diğer</h2>
            <?php foreach ($pages as $page): ?><a href="/sayfa/<?= h($page['slug']) ?>"><?= h($page['title']) ?></a><?php endforeach ?>
        </section>
    </div>
    <div class="catalog-footer-bottom"><span>© <?= h(istanbul_date('Y')) ?> <?= h($siteName) ?></span><span class="catalog-tag">18+</span></div>
</footer>
