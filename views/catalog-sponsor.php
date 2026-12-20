<div class="portal-card-grid catalog-sponsors">
    <?php foreach ($entries as $item): ?><?php require ROOT . '/views/sponsor-card.php' ?><?php endforeach ?>
</div>
<?php if (!$entries): ?><p class="portal-empty portal-section-empty"><?= h($empty) ?></p><?php endif ?>
