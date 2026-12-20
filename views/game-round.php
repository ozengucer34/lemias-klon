<p><strong><?= h(points_label(wallet_balance($user['id']))) ?></strong> oyun puanın var.</p>
<?php if ($round && $engine === 'blackjack'): ?>
    <div class="blackjack-layout">
        <p>Krupiye<?= $round['finished'] ? ' - ' . h(blackjack_total($round['cards']['dealer'])) : '' ?></p>
        <div class="blackjack-hand">
            <?php foreach ($round['cards']['dealer'] as $index => $card): ?>
                <span><?= $index > 0 && !$round['finished'] ? '?' : h(playing_card($card)) ?></span>
            <?php endforeach ?>
        </div>
        <p>Sen - <?= h(blackjack_total($round['cards']['player'])) ?></p>
        <div class="blackjack-hand">
            <?php foreach ($round['cards']['player'] as $card): ?><span><?= h(playing_card($card)) ?></span><?php endforeach ?>
        </div>
    </div>
<?php endif ?>
<?php if (!$round || $round['finished']): ?>
    <?php if ($round): ?><p role="status"><?= h($round['label'] . ' - ' . points_label($round['reward'])) ?> oyun puanı</p><?php endif ?>
    <form class="form game-play-form" method="post" action="/oyun/tur">
        <?= csrf_input() ?><input name="id" type="hidden" value="<?= h($item['id']) ?>">
        <label>Oyun puanı<input name="bet" type="number" min="10" max="1000" value="10" required></label>
        <button class="portal-button portal-button-gold" type="submit" name="action" value="start">Turu başlat</button>
    </form>
<?php else: ?>
    <form class="form game-play-form" method="post" action="/oyun/tur">
        <?= csrf_input() ?><input name="id" type="hidden" value="<?= h($item['id']) ?>">
        <input name="step" type="hidden" value="<?= h($round['step']) ?>">
        <?php if ($engine === 'blackjack'): ?>
            <div class="game-pick">
                <button class="portal-button" type="submit" name="action" value="hit">Kart çek</button>
                <button class="portal-button portal-button-gold" type="submit" name="action" value="stand">Dur</button>
                <?php if (count($round['cards']['player']) === 2): ?><button class="portal-button" type="submit" name="action" value="double">İkiye katla</button><?php endif ?>
            </div>
        <?php else: ?>
            <input name="action" type="hidden" value="reveal">
            <div class="game-pick mine-board">
                <?php for ($cell = 1; $cell <= 25; $cell++): ?>
                    <?php $revealed = in_array($cell, $round['cards']['revealed'], true) ?>
                    <button class="portal-button<?= $revealed ? ' portal-button-gold' : '' ?>" type="submit" name="cell"
                        aria-label="<?= h($cell) ?> numaralı kare" value="<?= h($cell) ?>"<?= $revealed ? ' disabled' : '' ?>><?= $revealed ? '◆' : h($cell) ?></button>
                <?php endfor ?>
            </div>
        <?php endif ?>
    </form>
    <?php if ($engine === 'mayin' && $round['cards']['revealed']): ?>
        <form class="game-play-form" method="post" action="/oyun/tur">
            <?= csrf_input() ?><input name="id" type="hidden" value="<?= h($item['id']) ?>"><input name="step" type="hidden" value="<?= h($round['step']) ?>">
            <button type="submit" class="portal-button portal-button-gold" name="action" value="withdraw">Çekil - <?= h(points_label(mines_reward($round['bet'], count($round['cards']['revealed'])))) ?> puan</button>
        </form>
    <?php endif ?>
<?php endif ?>
