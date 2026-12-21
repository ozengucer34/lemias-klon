<div class="auth-overlay">
    <section class="auth-dialog<?= $register ? ' auth-register' : '' ?>" role="dialog" aria-modal="true" aria-labelledby="auth-title" data-auth-dialog>
        <a href="/" class="auth-close portal-icon-button" aria-label="Kapat" data-auth-close><?= portal_icon('x') ?></a>
        <aside class="auth-dialog-art" aria-hidden="true">
            <?php if ($authImage): ?><img src="<?= h($authImage) ?>" alt="" width="480" height="415"><?php endif ?>
            <div><strong><?= h($settings['auth_art_title']) ?></strong><p><?= h($settings['auth_art_text']) ?></p></div>
        </aside>
        <div class="auth-dialog-main">
            <?php if ($notice !== ''): ?><p class="notice" role="status"><?= h($notice) ?></p><?php endif ?>
            <?php if ($authMode === 'telegram-setup'): ?>
                <?php require ROOT . '/views/telegram-setup.php' ?>
            <?php else: ?>
            <div data-telegram-default>
                <h1 id="auth-title"><?= h($title) ?></h1>
                <?php if ($errorMessage): ?><p class="notice error" role="alert"><?= h($errorMessage) ?></p><?php endif ?>
                <?php if ($authMode === 'recover'): ?>
                    <p class="auth-recovery">Hesabına bağlı Telegram ile şifreni yenile.</p>
                <?php else: ?>
                    <form class="form auth-form" method="post" action="<?= $register ? '/uye-ol' : '/giris' ?>">
                        <?= csrf_input() ?>
                        <label><?= $register ? 'Kullanıcı adı' : 'E-posta veya kullanıcı adı' ?>
                            <input name="username" value="<?= h($username) ?>" autocomplete="username" required
                                maxlength="<?= $register ? '24' : '254' ?>"<?= $register ? ' minlength="3" pattern="[A-Za-z0-9][A-Za-z0-9_\-]{2,23}"' : '' ?>>
                        </label>
                        <?php if ($register): ?>
                            <label>E-posta<input type="email" name="email" value="<?= h($email) ?>" maxlength="254" autocomplete="email"></label>
                        <?php endif ?>
                        <label for="auth-password">Şifre</label>
                        <div class="auth-password">
                            <input id="auth-password" name="password" type="password" autocomplete="<?= $register ? 'new-password' : 'current-password' ?>"
                                maxlength="128" required<?= $register ? ' minlength="12" placeholder="En az 12 karakter"' : '' ?>>
                            <button type="button" class="auth-eye" aria-label="Şifreyi göster" aria-controls="auth-password" aria-pressed="false" data-password-toggle></button>
                        </div>
                        <?php if ($register): ?>
                            <label>Şifre tekrarı<input type="password" name="confirm_password" autocomplete="new-password" minlength="12" maxlength="128" required></label>
                            <?php $avatarRequired = true; require ROOT . '/views/avatar-picker.php' ?>
                            <label class="checkbox auth-aged">
                                <input name="adult" type="checkbox" value="1"<?= checked($adult) ?> required data-auth-adult>
                                18 yaşından büyük olduğumu onaylıyorum.
                            </label>
                        <?php endif ?>
                        <button class="portal-button portal-button-gold auth-submit" type="submit"<?= $register && !$avatars ? ' disabled' : '' ?>><?= h($title) ?></button>
                    </form>
                    <?php if (!$register): ?><div class="auth-forgot"><a href="/sifremi-unuttum">Şifreni mi unuttun?</a></div><?php endif ?>
                    <div class="auth-divider"><span>Devam et</span></div>
                <?php endif ?>
                <form method="post" action="/telegram/baslat" data-telegram-form>
                    <?= csrf_input() ?><input type="hidden" name="purpose" value="<?= h($authMode) ?>">
                    <button class="portal-button auth-telegram" type="submit"><span><?= portal_icon('brand-telegram') ?></span> Telegram ile devam et</button>
                    <p class="auth-telegram-error" data-telegram-error role="status" hidden></p>
                </form>
                <?php if ($register || $authMode === 'recover'): ?>
                    <p class="auth-switch">Hesabın var mı? <a href="/giris">Giriş yap</a></p>
                <?php elseif ($settings['registration_open'] === '1'): ?>
                    <p class="auth-switch">Hesabın yok mu? <a href="/uye-ol">Hemen oluştur</a></p>
                <?php endif ?>
            </div>
            <?php require ROOT . '/views/telegram-wait.php' ?>
            <?php endif ?>
        </div>
    </section>
</div>
