<h1><?= h($title) ?></h1>
<div class="table-wrap">
    <table>
        <thead><tr><th scope="col">Kullanıcı</th><th scope="col">Rol</th><th scope="col">Durum</th><th scope="col">İşlem</th></tr></thead>
        <tbody>
        <?php foreach ($items as $entry): ?>
            <tr>
                <td><strong><?= h($entry['display_name']) ?></strong><br><span class="muted">@<?= h($entry['username']) ?></span></td>
                <td><?= $entry['role'] === 'admin' ? 'Yönetici' : 'Üye' ?></td>
                <td><?= $entry['enabled'] ? 'Aktif' : 'Kapalı' ?></td>
                <td>
                    <?php if ($entry['role'] === 'member'): ?>
                        <form class="actions" action="<?= ADMIN_PATH ?>/uyeler" method="post">
                            <?= csrf_input() ?>
                            <input type="hidden" name="id" value="<?= h($entry['id']) ?>">
                            <button class="button button-quiet" name="operation" value="<?= $entry['vip'] ? 'vip-off' : 'vip-on' ?>"><?= $entry['vip'] ? 'VIP kaldır' : 'VIP yap' ?></button>
                            <button class="button button-outline" name="operation" value="<?= $entry['enabled'] ? 'disable' : 'enable' ?>"><?= $entry['enabled'] ? 'Hesabı kapat' : 'Hesabı aç' ?></button>
                            <?php if ($entry['enabled']): ?><button class="button button-quiet" name="operation" value="revoke">Oturumları kapat</button><?php endif ?>
                        </form>
                    <?php else: ?>-<?php endif ?>
                </td>
            </tr>
        <?php endforeach ?>
        </tbody>
    </table>
</div>
<nav class="actions pagination" aria-label="Üye sayfaları">
    <?php if ($page > 1): ?><a class="button button-outline" href="<?= ADMIN_PATH ?>/uyeler?sayfa=<?= h($page - 1) ?>">← Önceki</a><?php endif ?>
    <?php if ($hasMore): ?><a class="button button-outline" href="<?= ADMIN_PATH ?>/uyeler?sayfa=<?= h($page + 1) ?>">Sonraki →</a><?php endif ?>
</nav>
