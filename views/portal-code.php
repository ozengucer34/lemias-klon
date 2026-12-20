<form class="portal-code-form" action="/kod-kullan" method="post">
    <?php if ($user): ?><?= csrf_input() ?><?php endif ?>
    <input name="code" maxlength="32" placeholder="Kod" aria-label="Yayın kodu" autocomplete="off"<?= $user ? ' required' : ' disabled' ?>>
    <?php if ($user): ?>
        <button type="submit" class="portal-button portal-button-gold portal-code-submit" aria-label="Kodu kullan"><?= portal_icon('arrow-right') ?></button>
    <?php else: ?>
        <a href="/giris" class="portal-button portal-button-gold portal-code-submit" aria-label="Kod kullanmak için giriş yap"><?= portal_icon('arrow-right') ?></a>
    <?php endif ?>
</form>
