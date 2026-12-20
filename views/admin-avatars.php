<div class="admin-heading"><h1><?= h($title) ?></h1><a class="text-link" href="<?= ADMIN_PATH ?>/medya">Görsel yükle →</a></div>
<div class="admin-split">
    <section class="admin-panel">
        <h2>Kayıtlar</h2>
        <ul class="edit-list">
            <?php foreach ($items as $entry): ?>
                <li><a href="<?= ADMIN_PATH ?>/avatarlar?id=<?= h($entry['id']) ?>">
                    <span class="avatar mini<?= avatar_class($entry['image']) ?>"><img src="<?= h($entry['image']) ?>" width="32" height="32" alt="" loading="lazy"></span>
                    <strong><?= h($entry['label']) ?></strong>
                    <span class="state<?= $entry['visible'] ? ' active' : '' ?>"><?= $entry['visible'] ? 'Aktif' : 'Gizli' ?></span>
                </a></li>
            <?php endforeach ?>
        </ul>
        <?php if ($item): ?><a href="<?= ADMIN_PATH ?>/avatarlar" class="text-link">Yeni avatar ekle</a><?php endif ?>
    </section>
    <form class="form admin-panel" action="<?= ADMIN_PATH ?>/avatarlar<?= $item ? '?id=' . h($item['id']) : '' ?>" method="post">
        <h2><?= $item ? 'Avatarı düzenle' : 'Yeni avatar' ?></h2>
        <?= csrf_input() ?>
        <label>Avatar adı<input name="label" value="<?= h($item['label'] ?? '') ?>" maxlength="80" required></label>
        <label>Görsel
            <?php $mediaValue = $item['media_id'] ?? ''; $mediaRequired = true ?>
            <select name="media_id" required><?php require ROOT . '/views/media-options.php' ?></select>
        </label>
        <label>Gösterim sırası<input type="number" name="sort_order" min="0" max="9999" value="<?= h($item['sort_order'] ?? '10') ?>" required></label>
        <label class="checkbox"><input type="checkbox" name="visible" value="1"<?= checked((bool) ($item['visible'] ?? true)) ?>>Seçilebilir</label>
        <button class="button button-primary" type="submit">Avatarı kaydet</button>
    </form>
</div>
