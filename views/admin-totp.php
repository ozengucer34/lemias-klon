<section class="form-panel totp-panel">
    <h1><?= h($title) ?></h1>
    <?php if ($message !== ''): ?><p class="notice error" role="alert"><?= h($message) ?></p><?php endif ?>
    <?php if (!$enrolled && $setupSecret === null): ?>
        <p>Yönetici hesabını Google Authenticator’a bağlamak için sunucu konsolunda oluşturulan tek kullanımlık kurulum kodunu gir.</p>
        <form class="form" action="<?= ADMIN_TOTP_PATH ?>" method="post">
            <?= csrf_input() ?>
            <input type="hidden" name="operation" value="enroll">
            <label>Kurulum kodu<input type="password" name="grant" maxlength="48" autocomplete="off" required></label>
            <button type="submit" class="button button-primary">Kurulumu başlat</button>
        </form>
    <?php else: ?>
        <?php if ($setupSecret !== null): ?>
            <p>Google Authenticator’da QR kodunu tara. Elle eklemek için zaman tabanlı bir hesap aç ve aşağıdaki anahtarı kullan.</p>
            <img class="totp-qr" width="240" height="240" src="<?= ADMIN_TOTP_PATH ?>/qr" alt="Google Authenticator kurulum QR kodu">
            <p class="totp-key"><code id="totp-secret"><?= h($setupSecret) ?></code></p>
        <?php else: ?>
            <p>Google Authenticator’da görünen altı haneli kodu gir.</p>
        <?php endif ?>
        <form class="form" action="<?= ADMIN_TOTP_PATH ?>" method="post">
            <?= csrf_input() ?>
            <label>Doğrulama kodu<input name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" required autofocus></label>
            <button type="submit" class="button button-primary">Doğrula ve devam et</button>
        </form>
    <?php endif ?>
</section>
