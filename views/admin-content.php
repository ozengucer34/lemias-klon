<h1><?= h($title) ?></h1>
<nav class="admin-tabs" aria-label="İçerik türü">
    <?php foreach ($kinds as $key => $label): ?>
        <a href="<?= ADMIN_PATH ?>/icerik?tip=<?= h($key) ?>"<?= $key === $kind ? ' aria-current="page"' : '' ?>><?= h($label) ?></a>
    <?php endforeach ?>
</nav>
<div class="admin-split">
    <section class="admin-panel">
        <h2>Kayıtlar</h2>
        <?php if (!$items): ?><p class="muted">Bu türde içerik yok.</p><?php endif ?>
        <ul class="edit-list">
            <?php foreach ($items as $entry): ?>
                <li><a href="<?= h($base) ?>&amp;id=<?= h($entry['id']) ?>">
                    <strong><?= h($entry['title']) ?></strong>
                    <span class="state<?= $entry['visible'] ? ' active' : '' ?>"><?= $entry['visible'] ? 'Yayında' : 'Gizli' ?></span>
                </a></li>
            <?php endforeach ?>
        </ul>
        <?php if ($item): ?><a href="<?= h($base) ?>" class="text-link">Yeni içerik ekle</a><?php endif ?>
    </section>
    <form class="form admin-panel" action="<?= h($base) ?><?= $item ? '&amp;id=' . h($item['id']) : '' ?>" method="post">
        <h2><?= $item ? 'İçeriği düzenle' : 'Yeni içerik' ?></h2>
        <?= csrf_input() ?>
        <label>Başlık<input name="title" value="<?= h($item['title'] ?? '') ?>" required maxlength="120"></label>
        <label>Adres adı<input name="slug" value="<?= h($item['slug'] ?? '') ?>" required maxlength="80" pattern="[a-z0-9][a-z0-9\-]{0,79}" placeholder="ornek-baslik"></label>
        <label>Alt başlık<input name="subtitle" value="<?= h($item['subtitle'] ?? '') ?>" maxlength="120"></label>
        <label>Metin<textarea name="body" rows="5" maxlength="<?= $kind === 'page' ? 12000 : 4000 ?>"><?= h($item['body'] ?? '') ?></textarea></label>
        <label>Bağlantı<input name="url" value="<?= h($item['url'] ?? '') ?>" maxlength="2048" placeholder="<?= $kind === 'menu' ? '/yayincilar' : 'https://' ?>"<?= in_array($kind, ['menu', 'social', 'clip'], true) ? ' required' : '' ?>></label>
        <label>Görsel
            <?php $mediaValue = $item['media_id'] ?? ''; $mediaRequired = false ?>
            <select name="media_id"><?php require ROOT . '/views/media-options.php' ?></select>
        </label>
        <?php $detailValues = $item ? catalog_meta($item) : [] ?>
        <?php foreach (catalog_fields($kind) as $key => [$label, $type, $default]): ?>
            <?php $name = 'detail_' . $key; $value = $detailValues[$key] ?? $default ?>
            <?php if ($type === 'check'): ?>
                <label class="checkbox"><input name="<?= h($name) ?>" type="checkbox" value="1"<?= checked((bool) $value) ?>><?= h($label) ?></label>
            <?php else: ?>
                <label><?= h($label) ?>
                    <?php if (is_array($type)): ?>
                        <select name="<?= h($name) ?>"><?php foreach ($type as $option => $caption): ?><option value="<?= h($option) ?>"<?= selected($option === $value) ?>><?= h($caption) ?></option><?php endforeach ?></select>
                    <?php elseif ($type === 'body'): ?>
                        <textarea name="<?= h($name) ?>" rows="3" maxlength="4000"><?= h($value) ?></textarea>
                    <?php elseif ($type === 'media'): ?>
                        <?php $mediaValue = $value; $mediaRequired = false ?>
                        <select name="<?= h($name) ?>"><?php require ROOT . '/views/media-options.php' ?></select>
                    <?php elseif (in_array($type, ['number', 'decimal'], true)): ?>
                        <input type="number" name="<?= h($name) ?>" value="<?= h($value) ?>" min="0" max="999999999" step="<?= $type === 'decimal' ? '0.01' : '1' ?>" required>
                    <?php else: ?>
                        <input name="<?= h($name) ?>" value="<?= h($value) ?>" maxlength="120">
                    <?php endif ?>
                </label>
            <?php endif ?>
        <?php endforeach ?>
        <label>Gösterim sırası<input type="number" name="sort_order" min="0" max="9999" value="<?= h($item['sort_order'] ?? '10') ?>" required></label>
        <label class="checkbox"><input type="checkbox" name="visible" value="1"<?= checked((bool) ($item['visible'] ?? false)) ?>>Sitede göster</label>
        <button class="button button-primary" type="submit">İçeriği kaydet</button>
        <?php if ($item): ?>
            <details class="admin-delete">
                <summary>İçeriği sil</summary>
                <p>Bu kayıt yayından ve içerik listesinden kaldırılır.</p>
                <button class="button button-outline" type="submit" formnovalidate name="operation" value="delete">Silmeyi onayla</button>
            </details>
        <?php endif ?>
    </form>
</div>
