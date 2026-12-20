<?php
$entries = array_filter($entries, static fn (array $item): bool => match ($filter) {
    'sonuclanan' => catalog_meta($item)['state'] === 'done',
    'katildiklarim' => in_array($item['id'], $joined, true),
    default => true,
});
usort($entries, static fn (array $a, array $b): int => (int) event_open($b) <=> (int) event_open($a));
?>
<div class="catalog-grid three">
    <?php foreach ($entries as $item): ?>
        <?php $meta = catalog_meta($item); $open = event_open($item); $detail = event_path($item) ?>
        <article class="catalog-card catalog-raffle<?= $open ? '' : ' catalog-finished' ?>">
            <div class="catalog-row">
                <?php require ROOT . '/views/catalog-logo.php' ?>
                <span class="catalog-tag<?= $open ? ' green' : '' ?>"><?= $open ? 'Katılım açık' : ($meta['state'] === 'done' ? 'Sonuçlandı' : 'Kapandı') ?></span>
            </div>
            <h2><?= h($item['title']) ?></h2>
            <div class="catalog-meta">
                <span>Katılımcı <b><?= h(points_label($meta['archive'] ? $meta['reference_count'] : ($counts[$item['id']] ?? 0))) ?></b></span>
                <span>Çekiliş <b><?= h(rtrim(preg_replace('/^(\d{2}\.\d{2})\.\d{4}$/', '$1', $meta['date_label']), '.')) ?: '-' ?></b></span>
                <span>Katılım <b>Ücretsiz</b></span>
            </div>
            <div class="catalog-action-row">
                <a class="portal-link" href="<?= h($detail) ?>">Detaylar</a>
                <?php if ($open): ?>
                    <?php require ROOT . '/views/join-event.php' ?>
                <?php else: ?>
                    <a class="portal-button catalog-wide-action" href="<?= h($detail) ?>#sonuclar">Kazananlar</a>
                <?php endif ?>
            </div>
        </article>
    <?php endforeach ?>
</div>
<?php if (!$entries): ?><p class="portal-empty portal-section-empty"><?= h($empty) ?></p><?php endif ?>
