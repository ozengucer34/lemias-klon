<section class="hero">
    <?php if ($heroImage): ?><img class="hero-image" src="<?= h($heroImage) ?>" alt="" fetchpriority="high" width="1600" height="900"><?php endif ?>
    <div class="hero-content">
        <h1><?= h($settings['hero_title']) ?></h1>
        <p><?= h($settings['hero_text']) ?></p>
        <div class="actions">
            <?php if ($settings['kick_url'] !== '' && $settings['hero_button'] !== ''): ?>
                <a class="button button-primary" href="<?= h($settings['kick_url']) ?>" target="_blank" rel="noopener noreferrer"><?= h($settings['hero_button']) ?> <span class="external-icon" aria-hidden="true"></span></a>
            <?php endif ?>
            <a class="button button-glass" href="/yayincilar"><?= h($settings['streamers_title']) ?></a>
        </div>
    </div>
</section>
<?php if ($streamers): ?>
<section class="block" aria-labelledby="streamers-heading">
    <div class="section-head">
        <h2 id="streamers-heading"><?= h($settings['streamers_title']) ?></h2>
        <a class="text-link" href="/yayincilar">Tüm yayıncılar <span aria-hidden="true">→</span></a>
    </div>
    <div class="card-grid">
        <?php foreach ($streamers as $item): ?><?php require ROOT . '/views/stream-card.php' ?><?php endforeach ?>
    </div>
</section>
<?php endif ?>
<?php if ($announcements): ?>
<section class="block" aria-labelledby="announcements-heading">
    <div class="section-head">
        <h2 id="announcements-heading"><?= h($settings['announcements_title']) ?></h2>
        <a class="text-link" href="/duyurular">Tüm duyurular <span aria-hidden="true">→</span></a>
    </div>
    <div class="announcement-grid">
        <?php foreach ($announcements as $item): ?><?php require ROOT . '/views/announcement-card.php' ?><?php endforeach ?>
    </div>
</section>
<?php endif ?>
