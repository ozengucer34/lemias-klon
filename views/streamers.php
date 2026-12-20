<header class="catalog-card streamers-heading">
    <h1>Yayıncılara Git</h1>
    <p><?= h($settings['streamers_text']) ?></p>
</header>
<section class="catalog-grid two streamers-grid" aria-label="Yayıncılar">
    <?php foreach ($streamers as $item): ?>
        <article class="catalog-card streamer-card">
            <?php $portrait = $item['slug'] === 'yeahmur' ? (media_path($settings['kick_profile_image']) ?: $item['image']) : $item['image'] ?>
            <?php if ($portrait): ?><img src="<?= h($portrait) ?>" alt="" width="86" height="86" loading="lazy"><?php endif ?>
            <div>
                <small>Kick</small>
                <h2><?= h($item['title']) ?></h2>
                <?php if ($item['body']): ?><p><?= h($item['body']) ?></p><?php endif ?>
                <?php if ($item['url']): ?><a class="portal-button portal-button-gold" href="<?= h($item['url']) ?>" rel="noopener noreferrer" target="_blank">Yayına Git</a><?php endif ?>
            </div>
        </article>
    <?php endforeach ?>
</section>
<?php if (!$streamers): ?><p class="portal-empty">Henüz yayıncı eklenmedi.</p><?php endif ?>
<section class="catalog-card streamer-clips" aria-labelledby="clips-heading">
    <div class="catalog-heading compact">
        <h2 id="clips-heading"><?= h($settings['clips_title']) ?></h2>
        <?php if ($settings['kick_url']): ?><a class="portal-link" href="<?= h(rtrim($settings['kick_url'], '/') . '/clips') ?>" rel="noopener noreferrer" target="_blank">Tümü Kick'te</a><?php endif ?>
    </div>
    <?php if ($clips): ?>
        <div class="catalog-grid four">
            <?php foreach ($clips as $item): ?>
                <?php $meta = catalog_meta($item) ?>
                <a class="kick-clip" href="<?= h($item['url']) ?>" target="_blank" rel="noopener noreferrer">
                    <div class="kick-clip-art">
                        <?php if ($item['image']): ?><img src="<?= h($item['image']) ?>" alt="" width="320" height="180" loading="lazy"><?php endif ?>
                        <span class="kick-badge">KICK</span><span class="kick-play" aria-hidden="true">▶</span>
                        <?php if ($meta['duration']): ?><span class="kick-duration"><?= h(gmdate('i:s', $meta['duration'])) ?></span><?php endif ?>
                    </div>
                    <strong><?= h($item['title']) ?></strong>
                    <small><?= $meta['views'] ? h(points_label($meta['views']) . ' izlenme') : '' ?><?= $meta['date_label'] ? ' ' . h($meta['date_label']) : '' ?></small>
                </a>
            <?php endforeach ?>
        </div>
    <?php elseif ($streamers && $streamers[0]['image'] && $settings['kick_url']): ?>
        <div class="catalog-grid four">
            <a class="kick-clip" href="<?= h(rtrim($settings['kick_url'], '/') . '/clips') ?>" target="_blank" rel="noopener noreferrer">
                <div class="kick-clip-art"><img src="<?= h($streamers[0]['image']) ?>" alt="" width="320" height="180" loading="lazy">
                    <span class="kick-badge">KICK</span><span class="kick-play" aria-hidden="true">▶</span>
                </div>
                <strong>Yeahmur'un kliplerini gör</strong>
            </a>
        </div>
    <?php endif ?>
</section>
