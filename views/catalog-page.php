<?php if ($kind === 'duel'): ?>
    <nav class="catalog-tabs catalog-duel-tabs" aria-label="Etkinlik türü">
        <a href="/duello"<?= $path === '/duello' ? ' aria-current="page"' : '' ?>>Düello</a>
        <a href="/bonus-hunt"<?= $path === '/bonus-hunt' ? ' aria-current="page"' : '' ?>>Bonus Hunt</a>
    </nav>
<?php endif ?>
<?php if (!in_array($kind, ['ticket', 'store', 'community'], true)): ?>
    <header class="catalog-heading">
        <div>
            <h1><?= h($title) ?><?php if ($kind === 'tournament' && $entries && !event_open(reset($entries))): ?> <span class="catalog-tag gold">Yakında</span><?php endif ?></h1>
            <p><?= h($description) ?></p>
        </div>
        <?php if ($kind === 'raffle'): ?>
            <?php $filter = query_value('durum') ?>
            <nav class="catalog-tabs" aria-label="Çekiliş durumu">
                <a href="<?= h($path) ?>"<?= !in_array($filter, ['sonuclanan', 'katildiklarim'], true) ? ' aria-current="page"' : '' ?>>Açık</a>
                <?php if ($user): ?><a href="<?= h($path) ?>?durum=katildiklarim"<?= $filter === 'katildiklarim' ? ' aria-current="page"' : '' ?>>Katıldıklarım</a><?php endif ?>
                <a href="<?= h($path) ?>?durum=sonuclanan"<?= $filter === 'sonuclanan' ? ' aria-current="page"' : '' ?>>Sonuçlanan</a>
            </nav>
        <?php endif ?>
    </header>
<?php endif ?>
<?php require ROOT . '/views/catalog-' . $kind . '.php' ?>
