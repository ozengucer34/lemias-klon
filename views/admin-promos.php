<h1>Yayın kodları</h1>
<form class="form admin-panel" method="post" action="<?= ADMIN_PATH ?>/kodlar">
    <?= csrf_input() ?>
    <div class="field-grid">
        <label>Kod etiketi<input name="label" maxlength="100" required></label>
        <label>Yayında paylaşılacak kod<input name="code" minlength="4" maxlength="32" required></label>
        <label>Puan<input type="number" name="points" min="1" max="1000000" required></label>
        <label>Kullanım sınırı<input type="number" name="max_uses" min="1" max="100000" required></label>
        <label class="checkbox"><input type="checkbox" name="active" value="1" checked> Etkin</label>
    </div>
    <button class="button button-primary">Kod oluştur</button>
</form>
<div class="table-wrap">
    <table><thead><tr><th>Etiket</th><th>Puan</th><th>Kullanım</th><th>Durum</th><th>İşlem</th></tr></thead>
    <tbody>
        <?php foreach ($items as $item): ?>
            <tr>
                <td><?= h($item['label']) ?></td><td><?= h($item['points']) ?></td>
                <td><?= h($item['claims']) ?> / <?= h($item['max_uses']) ?></td>
                <td><?= $item['active'] ? 'Etkin' : 'Kapalı' ?></td>
                <td><form method="post" action="<?= ADMIN_PATH ?>/kodlar">
                    <?= csrf_input() ?><input type="hidden" name="id" value="<?= h($item['id']) ?>">
                    <button class="button button-outline" name="active" value="<?= $item['active'] ? '0' : '1' ?>"><?= $item['active'] ? 'Kapat' : 'Etkinleştir' ?></button>
                </form></td>
            </tr>
        <?php endforeach ?>
        <?php if (!$items): ?><tr><td colspan="5">Henüz yayın kodu yok.</td></tr><?php endif ?>
    </tbody></table>
</div>
