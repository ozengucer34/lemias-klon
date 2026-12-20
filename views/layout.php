<?php
$admin = $admin ?? false;
$path = $path ?? '';
$siteName = $settings['site_name'];
$holiday = $settings['holiday'] === '1';
?>
<!doctype html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php require ROOT . '/views/seo-head.php' ?>
    <link rel="stylesheet" href="/assets/site.css">
    <?php if ($admin): ?><link rel="stylesheet" href="/assets/admin.css"><?php endif ?>
</head>
<body<?= $holiday ? ' class="holiday"' : '' ?>>
<a class="skip" href="#icerik">İçeriğe geç</a>
<header class="header">
    <div class="shell header-inner">
        <a class="brand" href="/" aria-label="<?= h($siteName) ?> ana sayfa">
            <?php if (!empty($logo)): ?>
                <img src="<?= h($logo) ?>" alt="<?= h($siteName) ?>" width="170" height="56">
            <?php else: ?>
                <span><?= h($siteName) ?></span>
            <?php endif ?>
        </a>
        <nav class="navigation" aria-label="Ana menü">
            <?php foreach ($menu as $link): ?>
                <a href="<?= h($link['url']) ?>"<?= $path === $link['url'] ? ' aria-current="page"' : '' ?> rel="noopener noreferrer"><?= h($link['title']) ?></a>
            <?php endforeach ?>
        </nav>
        <div class="account">
            <?php if ($user): ?>
                <?php if ($user['role'] === 'admin'): ?><a class="text-link" href="<?= ADMIN_PATH ?>">Yönetim</a><?php endif ?>
                <a class="button button-outline profile-link" href="/profil">
                    <?php if ($user['avatar']): ?>
                        <span class="avatar mini<?= avatar_class($user['avatar']) ?>">
                            <img src="<?= h($user['avatar']) ?>" alt="" width="24" height="24">
                        </span>
                    <?php endif ?>
                    Profilim
                </a>
                <form action="/cikis" method="post">
                    <?= csrf_input() ?>
                    <button class="button button-quiet" type="submit">Çıkış</button>
                </form>
            <?php else: ?>
                <a class="button button-quiet" href="/giris">Giriş Yap</a>
                <?php if ($settings['registration_open'] === '1'): ?>
                    <a class="button button-primary" href="/uye-ol">Üye Ol</a>
                <?php endif ?>
            <?php endif ?>
        </div>
    </div>
</header>
<?php if ($admin): ?>
<div class="shell admin-frame">
    <aside class="admin-sidebar">
        <nav aria-label="Yönetim menüsü">
            <?php foreach ([
                ADMIN_PATH => 'Genel bakış',
                ADMIN_PATH . '/ayarlar' => 'Site ayarları',
                ADMIN_PATH . '/icerik' => 'İçerikler',
                ADMIN_PATH . '/avatarlar' => 'Avatarlar',
                ADMIN_PATH . '/medya' => 'Medya kitaplığı',
                ADMIN_PATH . '/uyeler' => 'Üyeler',
                ADMIN_PATH . '/sohbet' => 'Sohbet',
                ADMIN_PATH . '/kodlar' => 'Yayın kodları',
                ADMIN_PATH . '/odul-talepleri' => 'Ödül talepleri',
                ADMIN_PATH . '/bilet-talepleri' => 'Bilet talepleri',
                ADMIN_PATH . '/islemler' => 'İşlem geçmişi',
            ] as $route => $label): ?>
                <a href="<?= h($route) ?>"<?= $route === $path ? ' aria-current="page"' : '' ?>><?= h($label) ?></a>
            <?php endforeach ?>
        </nav>
    </aside>
    <main id="icerik" class="admin-main">
<?php else: ?>
    <main id="icerik" class="shell main">
<?php endif ?>
        <?php if ($notice !== ''): ?><p class="notice" role="status"><?= h($notice) ?></p><?php endif ?>
        <?php require ROOT . '/views/' . $view . '.php' ?>
    </main>
<?php if ($admin): ?></div><?php endif ?>
<footer class="footer">
    <div class="shell footer-inner">
        <span class="footer-signature"><?= h($settings['footer_text']) ?></span>
        <nav aria-label="Alt menü">
            <?php foreach ($pages as $page): ?>
                <a href="/sayfa/<?= h($page['slug']) ?>"><?= h($page['title']) ?></a>
            <?php endforeach ?>
            <?php if ($settings['instagram_url'] !== ''): ?><a href="<?= h($settings['instagram_url']) ?>" rel="noopener noreferrer" target="_blank">Instagram <span class="external-icon" aria-hidden="true"></span></a><?php endif ?>
            <?php if ($settings['kick_url'] !== ''): ?><a href="<?= h($settings['kick_url']) ?>" rel="noopener noreferrer" target="_blank">Kick <span class="external-icon" aria-hidden="true"></span></a><?php endif ?>
            <?php foreach ($social as $link): ?>
                <a href="<?= h($link['url']) ?>" rel="noopener noreferrer" target="_blank"><?= h($link['title']) ?></a>
            <?php endforeach ?>
        </nav>
    </div>
</footer>
</body>
</html>
