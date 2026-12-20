<div class="auth-layout">
    <section class="auth-visual" aria-hidden="true">
        <?php if ($authImage): ?><img class="auth-image" src="<?= h($authImage) ?>" width="640" height="840" alt=""><?php endif ?>
        <?php if ($logo): ?><img src="<?= h($logo) ?>" width="440" height="150" alt=""><?php endif ?>
    </section>
    <section class="form-panel">
        <h1><?= h($title) ?></h1>
        <?php if ($errorMessage !== ''): ?><p class="notice error" role="alert"><?= h($errorMessage) ?></p><?php endif ?>
        <form method="post" action="<?= $register ? '/uye-ol' : '/giris' ?>" class="form">
            <?= csrf_input() ?>
            <label>Kullanıcı adı
                <input name="username" value="<?= h($username) ?>" autocomplete="username" required maxlength="24"<?= $register ? ' minlength="3" pattern="[A-Za-z0-9][A-Za-z0-9_\-]{2,23}"' : '' ?>>
            </label>
            <label>Parola
                <input type="password" name="password" autocomplete="<?= $register ? 'new-password' : 'current-password' ?>" maxlength="128" required<?= $register ? ' minlength="12" aria-describedby="password-help"' : '' ?>>
            </label>
            <?php if ($register): ?>
                <p id="password-help" class="field-help">En az 12 karakter kullan.</p>
                <label>Parola tekrarı
                    <input type="password" name="confirm_password" autocomplete="new-password" minlength="12" maxlength="128" required>
                </label>
                <?php $avatarRequired = true; require ROOT . '/views/avatar-picker.php' ?>
            <?php endif ?>
            <button type="submit" class="button button-primary"<?= $register && !$avatars ? ' disabled' : '' ?>><?= h($title) ?></button>
        </form>
        <?php if ($register): ?>
            <p class="muted form-switch">Hesabın var mı? <a class="text-link" href="/giris">Giriş yap</a></p>
        <?php elseif ($settings['registration_open'] === '1'): ?>
            <p class="muted form-switch">Hesabın yok mu? <a class="text-link" href="/uye-ol">Üye ol</a></p>
        <?php endif ?>
    </section>
</div>
