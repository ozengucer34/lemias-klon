<?php

declare(strict_types=1);

function audit(int $userId, string $action, string $target): void
{
    query('INSERT INTO audit_log (user_id, action, target, created_at) VALUES (?, ?, ?, ?)', [$userId, $action, $target, time()]);
}

function enabled_content(string $kind): array
{
    return query(
        'SELECT c.*, m.path AS image FROM content c LEFT JOIN media m ON m.id = c.media_id
         WHERE c.kind = ? AND c.visible = 1 AND c.deleted_at IS NULL ORDER BY c.sort_order, c.id',
        [$kind]
    )->fetchAll();
}

function avatar_choices(): array
{
    return query(
        'SELECT a.*, m.path AS image FROM avatars a JOIN media m ON m.id = a.media_id
         WHERE a.visible = 1 ORDER BY a.sort_order, a.id'
    )->fetchAll();
}

function media_path(string $id): ?string
{
    if ($id === '') {
        return null;
    }
    $path = query('SELECT path FROM media WHERE id = ?', [$id])->fetchColumn();
    return is_string($path) ? $path : null;
}

function validate_media(string $id, bool $required = false): ?string
{
    if ($id === '' && !$required) {
        return null;
    }
    if (strlen($id) > 64 || media_path($id) === null) {
        abort_request(422, 'Medya kitaplığından geçerli bir görsel seç.');
    }
    return $id;
}

function validated_url(string $value, bool $internal = false, ?string $platform = null): string
{
    if ($value === '') {
        return '';
    }
    if ($internal && (isset(portal_sections()[$value])
        || in_array($value, ['/', '/yayincilar', '/duyurular', '/uye-ol', '/giris', '/bonus-hunt', '/cark', '/turnuva'], true)
        || preg_match('~\A/sayfa/[a-z0-9][a-z0-9-]{0,79}\z~', $value))) {
        return $value;
    }
    if (strlen($value) > 2048 || preg_match('/[\x00-\x20\x7f\\\\]/', $value) || !filter_var($value, FILTER_VALIDATE_URL)) {
        abort_request(422, 'Geçerli bir HTTPS bağlantısı gir.');
    }
    $parts = parse_url($value);
    if ($parts === false || ($parts['scheme'] ?? '') !== 'https'
        || empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])) {
        abort_request(422, 'Bağlantı kullanıcı bilgisi içermeyen bir HTTPS adresi olmalı.');
    }
    $allowed = match ($platform) {
        'kick' => ['kick.com', 'www.kick.com'],
        'instagram' => ['instagram.com', 'www.instagram.com'],
        default => null,
    };
    if ($allowed !== null && (!in_array(strtolower($parts['host']), $allowed, true)
        || isset($parts['port']) || isset($parts['query']) || isset($parts['fragment'])
        || !preg_match('~\A/[a-zA-Z0-9_.-]+/?\z~', $parts['path'] ?? ''))) {
        abort_request(422, 'Platformun profil adresini gir.');
    }
    return $value;
}

function save_settings(array $actor): void
{
    $values = [];
    foreach (setting_fields() as $key => [$label, $type]) {
        $values[$key] = match ($type) {
            'boolean' => form_value($key) === '1' ? '1' : '0',
            'media' => validate_media(form_value($key)) ?? '',
            'kick', 'instagram' => validated_url(text_field($key, 300, $label), false, $type),
            'url', 'link' => validated_url(text_field($key, 2048, $label), $type === 'link'),
            'body' => plain_copy(text_field($key, 1200, $label, false, true)),
            default => plain_copy(text_field($key, 120, $label, $key === 'site_name')),
        };
    }
    transaction(static function () use ($values, $actor): void {
        foreach ($values as $key => $value) {
            query(
                'INSERT INTO settings (name, value) VALUES (?, ?) ON CONFLICT(name) DO UPDATE SET value = excluded.value',
                [$key, $value]
            );
        }
        audit($actor['id'], 'settings.saved', 'site');
    });
}

function slug_field(): string
{
    $slug = strtolower(form_value('slug'));
    if (!preg_match('/\A[a-z0-9][a-z0-9-]{0,79}\z/', $slug)) {
        abort_request(422, 'Adres adı 1-80 karakter olmalı. Küçük harf, rakam ve kısa çizgi kullan.');
    }
    return $slug;
}

function save_content(string $kind, ?int $id, array $actor): void
{
    $slug = slug_field();
    $title = plain_copy(text_field('title', 120, 'Başlık', true));
    $subtitle = plain_copy(text_field('subtitle', 120, 'Alt başlık'));
    $body = plain_copy(text_field('body', $kind === 'page' ? 12000 : 4000, 'Metin', false, true));
    $url = validated_url(text_field('url', 2048, 'Bağlantı', in_array($kind, ['menu', 'social', 'clip'], true)), $kind !== 'social');
    $mediaId = validate_media(form_value('media_id'));
    $sort = sort_order();
    $visible = form_value('visible') === '1' ? 1 : 0;
    $details = catalog_form_details($kind);
    transaction(static function () use ($kind, $id, $actor, $slug, $title, $subtitle, $body, $url, $mediaId, $sort, $visible, $details): void {
        portal_require_active_account($actor);
        if (query('SELECT 1 FROM content WHERE kind = ? AND slug = ? AND id != ?', [$kind, $slug, $id ?? 0])->fetchColumn()) {
            abort_request(422, 'Bu adres adı zaten kullanılıyor.');
        }
        $data = [$slug, $title, $subtitle, $body, $url, $mediaId, $sort, $visible, time()];
        if ($id === null) {
            query(
                'INSERT INTO content (slug, title, subtitle, body, url, media_id, sort_order, visible, updated_at, kind, details)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [...$data, $kind, encode_details($details)]
            );
            $id = (int) db()->lastInsertId();
        } else {
            $old = query('SELECT details FROM content WHERE id = ? AND kind = ? AND deleted_at IS NULL', [$id, $kind])->fetchColumn();
            if ($old === false) {
                abort_request(404, 'İçerik bulunamadı.');
            }
            $previous = json_decode($old, true, 16, JSON_THROW_ON_ERROR);
            $merged = array_replace($previous, $details);
            if ($kind === 'game' && (!$visible || ($previous['engine'] ?? '') !== ($merged['engine'] ?? ''))) {
                return_open_game_points($id);
            }
            $count = query(
                'UPDATE content SET slug = ?, title = ?, subtitle = ?, body = ?, url = ?, media_id = ?, sort_order = ?,
                 visible = ?, updated_at = ?, details = ? WHERE kind = ? AND id = ? AND deleted_at IS NULL',
                [...$data, encode_details($merged), $kind, $id]
            )->rowCount();
            if ($count !== 1) {
                abort_request(404, 'İçerik bulunamadı.');
            }
        }
        audit($actor['id'], 'content.saved', $kind . ':' . $id);
    });
}

function save_avatar(?int $id, array $actor): void
{
    $label = text_field('label', 80, 'Avatar adı', true);
    $media = validate_media(form_value('media_id'), true);
    $sort = sort_order();
    $visible = form_value('visible') === '1' ? 1 : 0;
    transaction(static function () use ($id, $actor, $label, $media, $sort, $visible): void {
        if ($id === null) {
            query('INSERT INTO avatars (label, media_id, sort_order, visible) VALUES (?, ?, ?, ?)', [$label, $media, $sort, $visible]);
            $id = (int) db()->lastInsertId();
        } elseif (query('UPDATE avatars SET label = ?, media_id = ?, sort_order = ?, visible = ? WHERE id = ?',
            [$label, $media, $sort, $visible, $id])->rowCount() !== 1) {
            abort_request(404, 'Avatar bulunamadı.');
        }
        audit($actor['id'], 'avatar.saved', (string) $id);
    });
}

function upload_image(array $actor): void
{
    $file = $_FILES['image'] ?? null;
    if (!is_array($file) || !is_string($file['tmp_name'] ?? null)
        || ($file['error'] ?? null) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        abort_request(422, 'Yükleme başarısız. 4 MB altında bir JPEG, PNG veya WebP seç.');
    }
    $label = text_field('label', 80, 'Görsel adı', true);
    $source = $file['tmp_name'];
    $size = filesize($source);
    $info = @getimagesize($source);
    if ($size === false || $size < 1 || $size > UPLOAD_BYTES || !$info
        || $info[0] < 1 || $info[1] < 1 || $info[0] > 4096 || $info[1] > 4096
        || $info[0] * $info[1] > 10000000) {
        abort_request(422, 'Görselin boyutu veya çözünürlüğü izin verilen sınırı aşıyor.');
    }
    $types = [IMAGETYPE_JPEG => 'image/jpeg', IMAGETYPE_PNG => 'image/png', IMAGETYPE_WEBP => 'image/webp'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($source);
    if (!isset($types[$info[2]]) || $mime !== $types[$info[2]]) {
        abort_request(422, 'Yalnızca JPEG, PNG ve WebP yüklenebilir.');
    }
    $image = match ($info[2]) {
        IMAGETYPE_JPEG => @imagecreatefromjpeg($source),
        IMAGETYPE_PNG => @imagecreatefrompng($source),
        IMAGETYPE_WEBP => @imagecreatefromwebp($source),
    };
    if ($image === false) {
        abort_request(422, 'Görsel okunamadı.');
    }

    $scale = min(1.0, 1600 / max($info[0], $info[1]));
    $width = max(1, (int) round($info[0] * $scale));
    $height = max(1, (int) round($info[1] * $scale));
    $output = imagecreatetruecolor($width, $height);
    imagealphablending($output, false);
    imagesavealpha($output, true);
    imagecopyresampled($output, $image, 0, 0, 0, 0, $width, $height, $info[0], $info[1]);

    $id = 'u-' . bin2hex(random_bytes(16));
    $storage = data_directory() . '/uploads/' . $id . '.webp';
    $handle = fopen($storage, 'xb');
    if ($handle === false) {
        throw new RuntimeException('Could not create media file.');
    }
    try {
        try {
            if (!imagewebp($output, $handle, 87) || !fflush($handle)) {
                throw new RuntimeException('Could not write WebP file.');
            }
        } finally {
            fclose($handle);
        }
        if (!(filesize($storage) > 0) || (@getimagesize($storage)[2] ?? null) !== IMAGETYPE_WEBP) {
            throw new RuntimeException('WebP conversion failed.');
        }
        transaction(static function () use ($actor, $id, $label): void {
            query('INSERT INTO media (id, path, label) VALUES (?, ?, ?)', [$id, '/medya/' . $id . '.webp', $label]);
            audit($actor['id'], 'media.uploaded', $id);
        });
    } catch (Throwable $error) {
        unlink($storage);
        throw $error;
    }
}

function serve_image(string $path): void
{
    if (!query('SELECT 1 FROM media WHERE path = ?', [$path])->fetchColumn()) {
        abort_request(404, 'Görsel bulunamadı.');
    }
    $file = data_directory() . '/uploads/' . basename($path);
    if (!is_file($file)) {
        abort_request(404, 'Görsel bulunamadı.');
    }
    header('Content-Type: image/webp');
    header('Content-Length: ' . filesize($file));
    header('Cache-Control: public, max-age=604800, immutable');
    header('Cross-Origin-Resource-Policy: same-origin');
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'HEAD') {
        readfile($file);
    }
}
