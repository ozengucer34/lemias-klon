<article class="portal-event-card">
    <?php if ($item['image']): ?><img class="portal-card-art" src="<?= h($item['image']) ?>" alt="" width="640" height="360" loading="lazy"><?php endif ?>
    <div class="portal-event-info">
        <span class="portal-event-icon"><?= portal_icon($item['kind'] === 'duel' ? 'swords' : ($item['kind'] === 'tournament' ? 'trophy' : 'gift')) ?></span>
        <div>
            <h3><?= h($item['title']) ?></h3>
            <p><?= h($counts[$item['id']] ?? 0) ?> katılımcı<?= $item['subtitle'] !== '' ? ' - ' . h($item['subtitle']) : '' ?></p>
        </div>
        <?php if (in_array($item['id'], $joined, true)): ?>
            <span class="portal-state"><?= portal_icon('circle-check') ?> Katıldın</span>
        <?php elseif ($user): ?>
            <form method="post" action="/etkinlige-katil">
                <?= csrf_input() ?>
                <input type="hidden" name="id" value="<?= h($item['id']) ?>">
                <button class="portal-button portal-button-gold" type="submit">Katıl</button>
            </form>
        <?php else: ?>
            <a class="portal-button portal-button-gold" href="/giris">Katıl</a>
        <?php endif ?>
    </div>
    <?php if ($item['body'] !== ''): ?><p class="portal-event-description preline"><?= h($item['body']) ?></p><?php endif ?>
</article>
