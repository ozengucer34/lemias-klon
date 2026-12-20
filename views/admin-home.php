<h1><?= h($title) ?></h1>
<div class="stat-grid">
    <?php foreach ($counts as $label => $count): ?>
        <div class="stat"><strong><?= h($count) ?></strong><span><?= h($label) ?></span></div>
    <?php endforeach ?>
</div>
<div class="admin-shortcuts">
    <a class="admin-panel shortcut" href="<?= ADMIN_PATH ?>/ayarlar"><h2>Site ayarları</h2><p>Logo, ana sayfa ve sosyal profiller</p><span aria-hidden="true">→</span></a>
    <a class="admin-panel shortcut" href="<?= ADMIN_PATH ?>/icerik"><h2>İçerikler</h2><p>Yayıncılar, klipler, menüler ve sayfalar</p><span aria-hidden="true">→</span></a>
    <a class="admin-panel shortcut" href="<?= ADMIN_PATH ?>/medya"><h2>Medya kitaplığı</h2><p>Yayın kapakları ve site görselleri</p><span aria-hidden="true">→</span></a>
    <a class="admin-panel shortcut" href="<?= ADMIN_PATH ?>/avatarlar"><h2>Avatarlar</h2><p>Kayıtta ve profilde seçilen görseller</p><span aria-hidden="true">→</span></a>
</div>
