<h1><?= h($title) ?></h1>
<div class="table-wrap">
    <table>
        <thead><tr><th>Üye</th><th><?= $ticket ? 'Etkinlik' : 'Ödül' ?></th><th><?= $ticket ? 'Talep' : 'Puan' ?></th><th>Durum</th><th>İşlem</th></tr></thead>
        <tbody>
        <?php foreach ($items as $item): ?>
            <tr>
                <td><?= h($item['username']) ?></td>
                <td><?= h($ticket ? $item['content_title'] : $item['title']) ?></td>
                <td>
                    <?php if ($ticket): ?>
                        <?= h(points_label($item['amount'])) ?> TL, <?= h($item['quantity']) ?> bilet
                        <br><?= h($item['sponsor_account']) ?>
                        <?php if ($item['first_number']): ?><br>İlk numara <?= h($item['first_number']) ?><?php endif ?>
                    <?php else: ?><?= h(points_label($item['price'])) ?><?php endif ?>
                </td>
                <td><?= h(['pending' => 'Bekliyor', 'approved' => 'Onaylandı', 'rejected' => 'Reddedildi'][$item['status']]) ?></td>
                <td><?php if ($item['status'] === 'pending'): ?>
                    <form class="inline-actions" method="post" action="<?= h($path) ?>">
                        <?= csrf_input() ?><input name="id" type="hidden" value="<?= h($item['id']) ?>">
                        <button class="button button-outline" name="decision" value="approved">Onayla</button>
                        <button class="button button-quiet" name="decision" value="rejected">Reddet</button>
                    </form>
                <?php endif ?></td>
            </tr>
        <?php endforeach ?>
        <?php if (!$items): ?><tr><td colspan="5">Henüz talep yok.</td></tr><?php endif ?>
        </tbody>
    </table>
</div>
