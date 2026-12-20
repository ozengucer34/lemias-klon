<div class="portal-page-heading">
    <span class="portal-page-icon"><?= portal_icon($sectionIcon) ?></span>
    <div><h1><?= h($title) ?></h1>
        <?php if ($sectionKind === 'store' && $user): ?><p><?= h(number_format((int) $user['points'], 0, ',', '.')) ?> puan</p><?php endif ?>
        <?php if ($sectionKind === 'ticket' && $user): ?><p><?= count($joined) ?> etkinlik katılımın var.</p><?php endif ?>
    </div>
</div>
<?php if (!$entries): ?>
    <p class="portal-empty portal-section-empty"><?= h($emptyMessage) ?></p>
<?php else: ?>
    <div class="portal-card-grid portal-section-grid">
        <?php foreach ($entries as $item): ?>
            <?php if ($participates): ?>
                <?php require ROOT . '/views/portal-event-card.php' ?>
            <?php else: ?>
                <?php require ROOT . '/views/sponsor-card.php' ?>
            <?php endif ?>
        <?php endforeach ?>
    </div>
<?php endif ?>
