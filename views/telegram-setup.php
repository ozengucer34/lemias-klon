<h1 id="auth-title"><?= h($title) ?></h1>
<p class="auth-recovery">Mevcut Yeahmur hesabını bağlamak için kullanıcı adını ve şifreni gir.</p>
<?php if ($errorMessage): ?><p class="notice error" role="alert"><?= h($errorMessage) ?></p><?php endif ?>
<form class="form auth-form" method="post" action="/telegram/hesap">
    <?= csrf_input() ?>
    <input type="hidden" name="telegram_action" value="link">
    <label>E-posta veya kullanıcı adı<input name="username" value="<?= h($username) ?>" autocomplete="username" required maxlength="254"></label>
    <label>Şifre<input name="password" type="password" autocomplete="current-password" required maxlength="128"></label>
    <button class="portal-button portal-button-gold" type="submit">Mevcut hesabı bağla</button>
</form>
<?php if ($settings['registration_open'] === '1'): ?>
    <div class="auth-divider"><span>Yeni hesap</span></div>
    <form class="form auth-form" method="post" action="/telegram/hesap">
        <?= csrf_input() ?>
        <input type="hidden" name="telegram_action" value="register">
        <label class="checkbox auth-aged"><input name="adult" type="checkbox" value="1" required>18 yaşından büyük olduğumu onaylıyorum.</label>
        <button class="portal-button auth-telegram" type="submit">Telegram ile yeni hesap aç</button>
    </form>
<?php endif ?>
