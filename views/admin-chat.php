<h1>Sohbet</h1>
<div class="table-wrap">
    <table><thead><tr><th>Üye</th><th>Mesaj</th><th>Durum</th><th>İşlem</th></tr></thead>
    <tbody>
        <?php foreach ($items as $item): ?>
            <tr>
                <td><?= h($item['name']) ?></td>
                <td><?= h($item['message']) ?></td>
                <td><?= $item['visible'] ? 'Görünür' : 'Gizli' ?></td>
                <td><form method="post" action="<?= ADMIN_PATH ?>/sohbet">
                    <?= csrf_input() ?><input type="hidden" name="id" value="<?= h($item['id']) ?>">
                    <button class="button button-outline" name="visible" value="<?= $item['visible'] ? '0' : '1' ?>"><?= $item['visible'] ? 'Gizle' : 'Göster' ?></button>
                </form></td>
            </tr>
        <?php endforeach ?>
        <?php if (!$items): ?><tr><td colspan="4">Henüz sohbet mesajı yok.</td></tr><?php endif ?>
    </tbody></table>
</div>
