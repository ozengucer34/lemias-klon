<?php if (!($mediaRequired ?? false)): ?><option value="">Görsel yok</option><?php endif ?>
<?php foreach ($media as $asset): ?>
    <option value="<?= h($asset['id']) ?>"<?= selected($asset['id'] === $mediaValue) ?>><?= h($asset['label']) ?></option>
<?php endforeach ?>
