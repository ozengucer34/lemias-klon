<div class="page-intro profile-intro">
    <?php if ($user['avatar']): ?>
        <span class="avatar profile-avatar<?= avatar_class($user['avatar']) ?>">
            <img src="<?= h($user['avatar']) ?>" alt="" width="88" height="88">
        </span>
    <?php endif ?>
    <div><h1>Profilim</h1><p>@<?= h($user['username']) ?> · <?= h(number_format((int) $user['points'], 0, ',', '.')) ?> puan</p></div>
</div>
<div class="profile-layout">
    <section class="form-panel">
        <h2>Profil bilgileri</h2>
        <form class="form" action="/profil" method="post">
            <?= csrf_input() ?>
            <input type="hidden" name="operation" value="profile">
            <label>Görünen ad<input name="display_name" maxlength="50" value="<?= h($user['display_name']) ?>" required></label>
            <?php $avatarId = $user['avatar_id']; $avatarRequired = false; require ROOT . '/views/avatar-picker.php' ?>
            <button class="button button-primary" type="submit">Profili kaydet</button>
        </form>
    </section>
    <section class="form-panel">
        <h2>Parolanı değiştir</h2>
        <form class="form" action="/profil" method="post">
            <?= csrf_input() ?>
            <input type="hidden" name="operation" value="password">
            <label>Mevcut parola<input type="password" name="current_password" required autocomplete="current-password" maxlength="128"></label>
            <?php $minimum = $user['role'] === 'admin' ? 16 : 12 ?>
            <label>Yeni parola<input type="password" name="password" required autocomplete="new-password" minlength="<?= $minimum ?>" maxlength="128"></label>
            <label>Yeni parola tekrarı<input type="password" name="confirm_password" required autocomplete="new-password" minlength="<?= $minimum ?>" maxlength="128"></label>
            <button class="button button-outline" type="submit">Parolayı değiştir</button>
        </form>
    </section>
</div>
