<header class="catalog-heading"><div><h1><?= h($settings['wheel_title']) ?></h1><p><?= h($settings['wheel_text']) ?></p></div></header>
<section class="catalog-card wheel-play">
    <span class="daily-feature-dial" aria-hidden="true"></span>
    <?php if ($done): ?>
        <p>Bugünkü hakkını kullandın.</p>
    <?php elseif ($user): ?>
        <form method="post" action="/cark/cevir"><?= csrf_input() ?><button type="submit" class="portal-button portal-button-gold">Çevir</button></form>
    <?php else: ?>
        <a href="/giris" class="portal-button portal-button-gold">Giriş yap ve çevir</a>
    <?php endif ?>
    <a class="portal-link" href="/oyunlar">Oyunlara dön</a>
</section>
