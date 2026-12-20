<?php
$orders = query('SELECT title, price, status FROM store_orders WHERE user_id = ? ORDER BY id DESC LIMIT 50', [$user['id']])->fetchAll();
$tickets = query('SELECT c.title, t.quantity, t.first_number, t.status FROM ticket_claims t JOIN content c ON c.id = t.content_id
                  WHERE t.user_id = ? ORDER BY t.id DESC LIMIT 50', [$user['id']])->fetchAll();
$statusLabel = ['pending' => 'Bekliyor', 'approved' => 'Onaylandı', 'rejected' => 'Reddedildi'];
?>
<div class="profile-layout catalog-block">
    <section class="form-panel">
        <h2>Ödül taleplerim</h2>
        <?php if (!$orders): ?><p>Henüz ödül talebin yok.</p><?php endif ?>
        <ul class="event-result-list"><?php foreach ($orders as $order): ?>
            <li><?= h($order['title']) ?> - <?= h(points_label($order['price'])) ?> puan - <?= h($statusLabel[$order['status']]) ?></li>
        <?php endforeach ?></ul>
    </section>
    <section class="form-panel">
        <h2>Biletlerim</h2>
        <?php if (!$tickets): ?><p>Henüz bilet talebin yok.</p><?php endif ?>
        <ul class="event-result-list"><?php foreach ($tickets as $ticket): ?>
            <li><?= h($ticket['title']) ?> - <?= h($ticket['quantity']) ?> bilet - <?= h($statusLabel[$ticket['status']]) ?><?php if ($ticket['first_number']): ?>, <?= h($ticket['first_number']) ?>-<?= h($ticket['first_number'] + $ticket['quantity'] - 1) ?><?php endif ?>
            </li>
        <?php endforeach ?></ul>
    </section>
</div>
