<div class="page-intro">
    <h1><?= h($settings['streamers_title']) ?></h1>
    <p><?= h($settings['streamers_text']) ?></p>
</div>
<?php if ($streamers): ?>
    <div class="card-grid">
        <?php foreach ($streamers as $item): ?><?php require ROOT . '/views/stream-card.php' ?><?php endforeach ?>
    </div>
<?php else: ?>
    <p class="empty">Henüz yayıncı eklenmedi.</p>
<?php endif ?>
<?php if ($clips): ?>
    <section class="block" aria-labelledby="clips-heading">
        <div class="section-head"><h2 id="clips-heading"><?= h($settings['clips_title']) ?></h2></div>
        <div class="card-grid">
            <?php foreach ($clips as $item): ?><?php require ROOT . '/views/stream-card.php' ?><?php endforeach ?>
        </div>
    </section>
<?php endif ?>
