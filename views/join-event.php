<?php if (in_array($item['id'], $joined, true)): ?>
    <span class="portal-state">Katıldın</span>
<?php elseif ($user): ?>
    <form method="post" action="/etkinlige-katil">
        <?= csrf_input() ?><input name="id" type="hidden" value="<?= h($item['id']) ?>">
        <button class="portal-button portal-button-gold" type="submit">Katıl</button>
    </form>
<?php else: ?>
    <a class="portal-button portal-button-gold" href="/giris">Katıl</a>
<?php endif ?>
