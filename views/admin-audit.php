<h1><?= h($title) ?></h1>
<?php
$labels = [
    'admin.login' => 'Yönetici girişi',
    'admin.totp_enabled' => 'Yönetici iki adımlı doğrulamayı kurdu',
    'admin.totp_reset' => 'Yönetici iki adımlı doğrulaması sıfırlandı',
    'admin.totp_enrollment_issued' => 'İki adımlı doğrulama kurulum kodu oluşturuldu',
    'admin.password_changed' => 'Yönetici parolası değişti',
    'settings.saved' => 'Site ayarları kaydedildi',
    'content.saved' => 'İçerik kaydedildi',
    'avatar.saved' => 'Avatar kaydedildi',
    'media.uploaded' => 'Görsel yüklendi',
    'member.disable' => 'Üye hesabı kapatıldı',
    'member.enable' => 'Üye hesabı açıldı',
    'member.revoke' => 'Üye oturumları kapatıldı',
];
$zone = new DateTimeZone('Europe/Istanbul');
?>
<?php if (!$items): ?>
    <p class="empty">Henüz yönetim işlemi yok.</p>
<?php else: ?>
    <p class="muted">Son 100 işlem</p>
    <div class="table-wrap">
        <table>
            <thead><tr><th scope="col">Zaman</th><th scope="col">Yönetici</th><th scope="col">İşlem</th><th scope="col">Kayıt</th></tr></thead>
            <tbody>
                <?php foreach ($items as $entry): ?>
                    <tr>
                        <td><?= h((new DateTimeImmutable('@' . $entry['created_at']))->setTimezone($zone)->format('d.m.Y H:i')) ?></td>
                        <td><?= h($entry['username']) ?></td>
                        <td><?= h($labels[$entry['action']] ?? $entry['action']) ?></td>
                        <td><?= h($entry['target']) ?></td>
                    </tr>
                <?php endforeach ?>
            </tbody>
        </table>
    </div>
<?php endif ?>
