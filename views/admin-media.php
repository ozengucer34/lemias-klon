<h1><?= h($title) ?></h1>
<form class="form admin-panel admin-upload" action="<?= ADMIN_PATH ?>/medya" method="post" enctype="multipart/form-data">
    <?= csrf_input() ?>
    <label>Görsel adı<input name="label" maxlength="80" required></label>
    <label>Dosya<input type="file" name="image" accept="image/jpeg,image/png,image/webp" required aria-describedby="upload-help"></label>
    <p id="upload-help" class="field-help">JPEG, PNG veya WebP. En fazla 4 MB ve 10 megapiksel.</p>
    <button class="button button-primary" type="submit">Görseli yükle</button>
</form>
<div class="media-grid">
    <?php foreach ($media as $asset): ?>
        <figure>
            <img src="<?= h($asset['path']) ?>" alt="" width="200" height="120" loading="lazy">
            <figcaption><?= h($asset['label']) ?></figcaption>
        </figure>
    <?php endforeach ?>
</div>
