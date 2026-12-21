<?php
$siteName = $settings['site_name'];
$holiday = $settings['holiday'] === '1';
$communityPaths = ['/vip', '/turnuva', '/sizden-gelenler', '/yayincilar'];
$activePath = isset($authMode) ? '/' : ($path === '/bonus-hunt' ? '/duello' : $path);
$openDuelCount = count(array_filter(enabled_content('duel'), 'event_open'));
$tournaments = enabled_content('tournament');
$navIcons = ['/' => 'home', '/yayincilar' => 'user', '/duyurular' => 'speakerphone'];
foreach (portal_sections() as $navPath => $details) {
    $navIcons[$navPath] = $details[2];
}
?>
<!doctype html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php require ROOT . '/views/seo-head.php' ?>
    <link rel="stylesheet" href="/assets/site.css">
    <link rel="stylesheet" href="/assets/portal/icons.css">
    <link rel="stylesheet" href="/assets/portal/portal.css?v=4">
    <link rel="stylesheet" href="/assets/portal/catalog.css">
    <script defer src="/assets/portal/portal.js?v=5"></script>
</head>
<body class="portal<?= $holiday ? ' holiday' : '' ?>">
<a class="skip" href="#icerik">İçeriğe geç</a>
<div class="portal-shell"<?= isset($authMode) ? ' inert' : '' ?>>
    <aside class="portal-side" id="portal-navigation" aria-label="Site menüsü">
        <div class="portal-brand-row">
            <a class="portal-brand" href="/" aria-label="<?= h($siteName) ?> anasayfa">
                <?php if (!empty($logo)): ?><img src="<?= h($logo) ?>" width="146" height="49" alt="<?= h($siteName) ?>"><?php else: ?><?= h($siteName) ?><?php endif ?>
            </a>
            <button type="button" class="portal-icon-button portal-collapse" data-collapse-nav aria-label="Menüyü daralt" aria-pressed="false"><?= portal_icon('layout-sidebar-left-collapse') ?></button>
            <button type="button" class="portal-icon-button portal-close" data-close-drawers aria-label="Menüyü kapat"><?= portal_icon('x') ?></button>
        </div>
        <nav class="portal-nav" aria-label="Ana menü">
            <?php foreach ([false, true] as $communityGroup): ?>
                <?php $links = array_filter($menu, static fn (array $link): bool => in_array($link['url'], $communityPaths, true) === $communityGroup) ?>
                <?php if ($links && $communityGroup): ?><p class="portal-nav-caption">Topluluk</p><?php endif ?>
                <?php foreach ($links as $link): ?>
                    <a class="portal-nav-link<?= $link['url'] === '/sponsors' ? ' nav-sponsors' : '' ?>" href="<?= h($link['url']) ?>"<?= $activePath === $link['url'] ? ' aria-current="page"' : '' ?> title="<?= h($link['title']) ?>" rel="noopener noreferrer">
                        <?= portal_icon($navIcons[$link['url']] ?? 'external-link') ?>
                        <span class="portal-nav-text"><?= h($link['title']) ?></span>
                        <?php if ($link['url'] === '/duello' && $openDuelCount): ?>
                            <span class="catalog-tag gold portal-nav-badge"><?= h($openDuelCount) ?></span>
                        <?php elseif ($link['url'] === '/vip' && $tournaments && catalog_meta($tournaments[0])['state'] === 'paused'): ?>
                            <span class="catalog-tag gold portal-nav-badge">Yakında</span>
                        <?php endif ?>
                    </a>
                <?php endforeach ?>
            <?php endforeach ?>
        </nav>
        <?php if ($holiday): ?>
            <div class="portal-side-lights" aria-hidden="true"></div>
            <div class="portal-winter-corner" aria-hidden="true"><img src="/assets/portal/noel-fener.webp" alt=""><span></span></div>
        <?php endif ?>
    </aside>

    <div class="portal-center">
        <header class="portal-top">
            <button type="button" class="portal-icon-button portal-mobile-menu" data-open-nav aria-controls="portal-navigation" aria-expanded="false" aria-label="Menüyü aç"><?= portal_icon('menu-2') ?></button>
            <a class="portal-brand portal-mobile-brand" href="/" aria-label="<?= h($siteName) ?> anasayfa">
                <?php if (!empty($logo)): ?><img src="<?= h($logo) ?>" width="117" height="39" alt="<?= h($siteName) ?>"><?php else: ?><?= h($siteName) ?><?php endif ?>
            </a>
            <form class="portal-search-form" action="/ara" method="get" role="search">
                <label for="portal-search-input" class="sr-only">Çekiliş, sponsor ya da sayfa ara</label>
                <?= portal_icon('search') ?>
                <input id="portal-search-input" name="q" type="search" value="<?= h($term ?? '') ?>" maxlength="100" placeholder="Çekiliş, sponsor ya da sayfa ara">
                <kbd aria-hidden="true">/</kbd>
            </form>
            <?php if ($holiday): ?><img class="portal-garland" src="/assets/portal/noel-dal.webp" alt="" aria-hidden="true"><?php endif ?>
            <div class="portal-top-actions">
                <?php if ($settings['kick_url'] !== ''): ?>
                    <a class="portal-button portal-kick-link" href="<?= h($settings['kick_url']) ?>" rel="noopener noreferrer" target="_blank"><?= $settings['kick_live'] === '1' ? '<span class="portal-live-dot" aria-hidden="true"></span>' : portal_icon('brand-kick') ?>Kick’te izle</a>
                <?php endif ?>
                <?php if ($user): ?>
                    <a class="portal-button portal-profile-link" href="/profil" aria-label="Profilim"><?= portal_icon('coins') ?> <?= h(number_format((int) $user['points'], 0, ',', '.')) ?></a>
                    <?php if ($user['role'] === 'admin'): ?><a class="portal-button" href="<?= ADMIN_PATH ?>">Yönetim</a><?php endif ?>
                    <form action="/cikis" method="post"><?= csrf_input() ?><button class="portal-button" type="submit" aria-label="Çıkış"><?= portal_icon('logout') ?></button></form>
                <?php else: ?>
                    <a class="portal-button" href="/giris">Giriş Yap</a>
                    <?php if ($settings['registration_open'] === '1'): ?><a class="portal-button portal-button-gold" href="/uye-ol">Kayıt Ol</a><?php endif ?>
                <?php endif ?>
                <button type="button" class="portal-icon-button portal-chat-toggle" data-open-chat aria-controls="sohbet" aria-expanded="false" aria-label="Sohbeti aç"><?= portal_icon('message-circle') ?></button>
            </div>
            <?php if ($holiday): ?><div class="portal-top-lights" aria-hidden="true"></div><?php endif ?>
        </header>
        <main class="portal-main" id="icerik">
            <?php if ($notice !== '' && !isset($authMode)): ?><p class="notice" role="status"><?= h($notice) ?></p><?php endif ?>
            <?php require ROOT . '/views/' . $view . '.php' ?>
        </main>
        <?php require ROOT . '/views/portal-footer.php' ?>
    </div>

    <?php require ROOT . '/views/portal-chat.php' ?>
    <button class="portal-backdrop" type="button" data-close-drawers aria-label="Açık menüyü kapat" tabindex="-1"></button>
</div>
<?php if (isset($authMode)): ?><?php require ROOT . '/views/auth.php' ?><?php endif ?>
</body>
</html>
