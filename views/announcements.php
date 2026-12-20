<div class="page-intro">
    <h1><?= h($settings['announcements_title']) ?></h1>
    <p><?= h($settings['announcements_text']) ?></p>
</div>
<?php if ($items): ?>
    <div class="announcement-grid">
        <?php foreach ($items as $item): ?><?php require ROOT . '/views/announcement-card.php' ?><?php endforeach ?>
    </div>
<?php else: ?>
    <p class="empty">Henüz duyuru yok.</p>
<?php endif ?>
