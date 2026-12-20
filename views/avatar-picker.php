<fieldset class="avatar-picker">
    <legend>Avatar seç</legend>
    <?php if (!$avatars): ?>
        <p class="muted">Şu an seçilebilir avatar yok.</p>
    <?php else: ?>
        <div class="avatar-grid">
            <?php foreach ($avatars as $avatar): ?>
                <label class="avatar-choice">
                    <input type="radio" name="avatar_id" value="<?= h($avatar['id']) ?>"<?= checked((string) $avatar['id'] === (string) $avatarId) ?><?= $avatarRequired ? ' required' : '' ?>>
                    <span class="avatar<?= avatar_class($avatar['image']) ?>">
                        <img src="<?= h($avatar['image']) ?>" alt="" loading="lazy" width="64" height="64">
                    </span>
                    <span class="sr-only"><?= h($avatar['label']) ?></span>
                </label>
            <?php endforeach ?>
        </div>
    <?php endif ?>
</fieldset>
