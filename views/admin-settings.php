<div class="admin-heading"><h1><?= h($title) ?></h1><a class="text-link" href="<?= ADMIN_PATH ?>/medya">Medya kitaplığı →</a></div>
<form class="form admin-panel" action="<?= ADMIN_PATH ?>/ayarlar" method="post">
    <?= csrf_input() ?>
    <div class="field-grid">
        <?php foreach ($fields as $key => [$label, $type]): ?>
            <?php if ($type === 'boolean'): ?>
                <label class="checkbox"><input type="checkbox" name="<?= h($key) ?>" value="1"<?= checked($settings[$key] === '1') ?>><?= h($label) ?></label>
            <?php else: ?>
                <label><?= h($label) ?>
                    <?php if ($type === 'body'): ?>
                        <textarea name="<?= h($key) ?>" rows="3" maxlength="1200"><?= h($settings[$key]) ?></textarea>
                    <?php elseif ($type === 'media'): ?>
                        <?php $mediaValue = $settings[$key]; $mediaRequired = false ?>
                        <select name="<?= h($key) ?>"><?php require ROOT . '/views/media-options.php' ?></select>
                    <?php else: ?>
                        <input type="<?= in_array($type, ['kick', 'instagram', 'url'], true) ? 'url' : 'text' ?>" name="<?= h($key) ?>" value="<?= h($settings[$key]) ?>" maxlength="<?= in_array($type, ['link', 'url', 'kick', 'instagram'], true) ? 2048 : 120 ?>"<?= $key === 'site_name' ? ' required' : '' ?>>
                    <?php endif ?>
                </label>
            <?php endif ?>
        <?php endforeach ?>
    </div>
    <button class="button button-primary" type="submit">Ayarları kaydet</button>
</form>
