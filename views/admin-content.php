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
        <label>Gösterim sırası<input type="number" name="sort_order" min="0" max="9999" value="<?= h($item['sort_order'] ?? '10') ?>" required></label>
        <label class="checkbox"><input type="checkbox" name="visible" value="1"<?= checked((bool) ($item['visible'] ?? false)) ?>>Sitede göster</label>
        <button class="button button-primary" type="submit">İçeriği kaydet</button>
    </form>
</div>
