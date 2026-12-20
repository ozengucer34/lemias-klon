<?php

declare(strict_types=1);

function plain_copy(string $value): string
{
    return strtr($value, ['·' => '-', '–' => '-', '—' => '-', 'â' => 'a', 'î' => 'i', 'Â' => 'A', 'Î' => 'I', '’' => "'"]);
}

function catalog_fields(string $kind): array
{
    $state = ['Durum', ['open' => 'Açık', 'paused' => 'Beklemede', 'done' => 'Sonuçlandı'], 'open'];
    $date = ['Tarih veya dönem', 'text', ''];
    $prize = ['Ödül', 'text', ''];
    $archive = ['Arşiv kaydı', 'check', 0];
    $feed = ['Sohbet akışında göster', 'check', 0];
    $count = ['Arşivdeki katılımcı veya bilet sayısı', 'number', 0];
    $results = ['Sonuçlar. Her satıra bir sonuç gir.', 'body', ''];
    return match ($kind) {
        'sponsor' => [
            'featured' => ['Geniş kart', 'check', 0],
            'tag' => ['Etiket', 'text', 'Bonus'],
            'theme' => ['Renk', ['gold' => 'Altın', 'green' => 'Yeşil', 'slate' => 'Gri', 'blue' => 'Mavi'], 'gold'],
            'background' => ['Arka plan görseli', 'media', ''],
        ],
        'bonus' => ['amount' => ['Bonus tutarı', 'text', ''], 'tag' => ['Etiket', 'text', '']],
        'raffle' => ['state' => $state, 'date_label' => $date, 'prize' => $prize, 'reference_count' => $count,
            'archive' => $archive, 'feed' => $feed, 'results' => $results],
        'ticket' => ['state' => $state, 'date_label' => $date, 'prize' => $prize, 'ticket_price' => ['Bilet başına TL', 'number', 0],
            'capacity' => ['Toplam bilet', 'number', 0], 'reference_count' => $count, 'result_count' => ['Arşivdeki sonuç sayısı', 'number', 0],
            'tiers' => ['Ödül dağılımı. Satır başına tutar x adet.', 'body', ''], 'archive' => $archive, 'feed' => $feed, 'results' => $results],
        'store' => ['state' => $state, 'price' => ['Puan fiyatı', 'number', 0], 'stock' => ['Mevcut stok', 'number', 0],
            'capacity' => ['Toplam stok', 'number', 0], 'group' => ['Bölüm', ['cash' => 'Nakit ve bakiye', 'prize' => 'Ödüller'], 'cash'],
            'vip_only' => ['VIP üyeler', 'check', 0]],
        'duel' => ['state' => $state, 'prize' => $prize, 'variant' => ['Sekme', ['duel' => 'Düello', 'hunt' => 'Bonus Hunt'], 'duel'],
            'player_one' => ['Birinci oyuncu', 'text', ''], 'player_two' => ['İkinci oyuncu', 'text', ''], 'feed' => $feed, 'results' => $results],
        'tournament' => ['state' => $state, 'date_label' => $date, 'prize' => $prize, 'feed' => $feed, 'results' => $results],
        'game' => ['state' => $state, 'engine' => ['Oyun', ['' => 'Tanıtım', 'blackjack' => 'Blackjack', 'zar' => 'Zar',
            'mayin' => 'Mayın', '101' => '101 Okey', 'rulet' => 'Rulet', 'cark' => 'Çark'], '']],
        'community' => ['provider' => ['Sağlayıcı', 'text', ''], 'amount' => ['Kazanç (TL)', 'decimal', 0],
            'stake' => ['Bahis (TL)', 'decimal', 0], 'multiplier' => ['Çarpan', 'decimal', 0], 'archive' => $archive,
            'palette' => ['Kart rengi (0-5)', 'number', 0]],
        'clip' => ['duration' => ['Süre (saniye)', 'number', 0], 'views' => ['İzlenme', 'number', 0], 'date_label' => $date],
        default => [],
    };
}

function catalog_meta(array $item): array
{
    $defaults = array_map(static fn (array $field): mixed => $field[2], catalog_fields($item['kind']));
    return array_replace($defaults, json_decode($item['details'] ?? '{}', true, 16, JSON_THROW_ON_ERROR));
}

function catalog_form_details(string $kind): array
{
    $details = [];
    foreach (catalog_fields($kind) as $key => [$label, $type, $default]) {
        $name = 'detail_' . $key;
        if ($type === 'check') {
            $details[$key] = form_value($name) === '1' ? 1 : 0;
            continue;
        }
        if (!array_key_exists($name, $_POST)) {
            continue;
        }
        if (is_array($type)) {
            $value = form_value($name);
            if (!array_key_exists($value, $type)) {
                abort_request(422, $label . ' geçersiz.');
            }
        } elseif ($type === 'media') {
            $value = validate_media(form_value($name)) ?? '';
        } elseif ($type === 'number' || $type === 'decimal') {
            $raw = str_replace(',', '.', form_value($name));
            $pattern = $type === 'number' ? '/\A[0-9]{1,9}\z/' : '/\A[0-9]{1,9}(?:\.[0-9]{1,2})?\z/';
            if (!preg_match($pattern, $raw)) {
                abort_request(422, $label . ' geçersiz.');
            }
            $value = $type === 'number' ? (int) $raw : (float) $raw;
        } else {
            $value = plain_copy(text_field($name, $type === 'body' ? 4000 : 120, $label, false, $type === 'body'));
        }
        $details[$key] = $value;
    }
    return $details;
}

function encode_details(array $details): string
{
    return json_encode((object) $details, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
}

function catalog_item(string $kind, int|string $identifier): ?array
{
    $key = is_int($identifier) ? 'id' : 'slug';
    return query(
        "SELECT c.*, m.path AS image FROM content c LEFT JOIN media m ON m.id = c.media_id
         WHERE c.kind = ? AND c.$key = ? AND c.visible = 1 AND c.deleted_at IS NULL",
        [$kind, $identifier]
    )->fetch() ?: null;
}

function event_path(array $item): string
{
    return '/etkinlik/' . $item['kind'] . '/' . $item['slug'];
}

function points_label(int|float $value): string
{
    return number_format($value, $value === floor($value) || is_int($value) ? 0 : 2, ',', '.');
}

function event_open(array $item): bool
{
    $meta = catalog_meta($item);
    return $meta['state'] === 'open' && empty($meta['archive']);
}

function section_descriptions(): array
{
    return [
        'sponsor' => 'Yayın sponsorları ve güncel teklifleri.',
        'raffle' => 'Çekilişlere ücretsiz katıl. Sonuçları canlı yayında ve bu sayfada takip et.',
        'ticket' => 'Bilet etkinliklerini, bilet sayısını ve sonuçları takip et.',
        'store' => 'Yeahmur Puan ile ödüllere göz at.',
        'game' => 'Günlük çarkı çevir ve oyun puanıyla oyna.',
        'duel' => 'Düelloya katıl ve canlı yayında seçilen oyuncuları takip et.',
        'bonus' => 'Deneme bonuslarını ve katılım şartlarını incele.',
        'tournament' => 'Aylık turnuva ve ödüller.',
        'community' => 'Yayında izlemek istediğin tekrarları toplulukla paylaş.',
    ];
}

function seed_catalog(): void
{
    $data = json_decode(file_get_contents(ROOT . '/database/catalog.json'), true, 32, JSON_THROW_ON_ERROR);
    $media = [
        ['login-wheel', '/assets/portal/login-wheel.webp', 'Giriş rulet görseli'],
        ['winter-footer', '/assets/portal/noel-footer.webp', 'Noel alt bilgi görseli'],
        ...$data['media'],
    ];
    foreach ($media as $image) {
        query('INSERT INTO media (id, path, label) VALUES (?, ?, ?) ON CONFLICT(id) DO NOTHING', $image);
    }
    foreach (setting_fields() as $key => $field) {
        query('INSERT INTO settings (name, value) VALUES (?, ?) ON CONFLICT(name) DO NOTHING', [$key, $field[2]]);
    }
    foreach ($data['entries'] as $entry) {
        $details = array_pop($entry);
        query(
            'INSERT INTO content (kind, slug, title, subtitle, body, url, media_id, sort_order, visible, details, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?) ON CONFLICT(kind, slug) DO NOTHING',
            [...$entry, encode_details($details), time()]
        );
    }
    query("UPDATE settings SET value = 'login-wheel' WHERE name = 'auth_image' AND value IN ('portal-banner', 'studio')");
    query("UPDATE settings SET value = 'Son Kick Klipleri' WHERE name = 'clips_title' AND value = 'Klipler'");
    query("UPDATE content SET title = '6Q Turnuva', url = '/vip' WHERE kind = 'menu' AND slug = 'turnuva' AND title = 'Turnuva' AND url = '/turnuva'");
    foreach (query('SELECT id, title, subtitle, body FROM content')->fetchAll() as $item) {
        $copy = array_map('plain_copy', [$item['title'], $item['subtitle'], $item['body']]);
        if ($copy !== [$item['title'], $item['subtitle'], $item['body']]) {
            query('UPDATE content SET title = ?, subtitle = ?, body = ? WHERE id = ?', [...$copy, $item['id']]);
        }
    }
    foreach (setting_fields() as $key => [, $type]) {
        if (in_array($type, ['text', 'body'], true)) {
            $value = query('SELECT value FROM settings WHERE name = ?', [$key])->fetchColumn();
            if ($value !== plain_copy($value)) {
                query('UPDATE settings SET value = ? WHERE name = ?', [plain_copy($value), $key]);
            }
        }
    }
}

function delete_content(string $kind, int $id, array $actor): void
{
    transaction(static function () use ($kind, $id, $actor): void {
        portal_require_active_account($actor);
        $deleted = query(
            'UPDATE content SET visible = 0, deleted_at = ?, slug = ? WHERE id = ? AND kind = ? AND deleted_at IS NULL',
            [time(), 'deleted-' . $id . '-' . bin2hex(random_bytes(6)), $id, $kind]
        )->rowCount();
        if ($deleted !== 1) {
            abort_request(404, 'İçerik bulunamadı.');
        }
        if ($kind === 'game') {
            return_open_game_points($id);
        }
        audit($actor['id'], 'content.deleted', $kind . ':' . $id);
    });
}
