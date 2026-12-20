<?php

declare(strict_types=1);

function portal_sections(): array
{
    return [
        '/sponsors' => ['sponsor', 'Sponsorlar', 'users', 'Yayında sponsor bulunmuyor.'],
        '/cekilisler' => ['raffle', 'Çekilişler', 'gift', 'Şu an açık çekiliş yok.'],
        '/biletler' => ['ticket', 'Biletler', 'ticket', 'Şu an yayımlanmış bilet yok.'],
        '/store' => ['store', 'Store', 'shopping-bag', 'Şu an mağazada ürün yok.'],
        '/oyunlar' => ['game', 'Oyunlar ve Çark', 'steering-wheel', 'Şu an yayımlanmış oyun yok.'],
        '/duello' => ['duel', 'Düello ve Bonus Hunt', 'swords', 'Şu an açık düello yok.'],
        '/deneme-bonuslari' => ['bonus', 'Deneme Bonusları', 'star', 'Şu an yayımlanmış bonus yok.'],
        '/vip' => ['tournament', '6Q Turnuva', 'trophy', 'Şu an açık turnuva yok.'],
        '/sizden-gelenler' => ['community', 'Sizden Gelenler', 'player-play', 'Henüz topluluk paylaşımı yok.'],
    ];
}

function portal_navigation(): array
{
    return [
        ['ana-sayfa', 'Anasayfa', '/', 10],
        ['sponsorlar', 'Sponsorlar', '/sponsors', 20],
        ['cekilisler', 'Çekilişler', '/cekilisler', 30],
        ['biletler', 'Biletler', '/biletler', 40],
        ['store', 'Store', '/store', 50],
        ['oyunlar', 'Oyunlar ve Çark', '/oyunlar', 60],
        ['duello', 'Düello ve Bonus Hunt', '/duello', 70],
        ['bonuslar', 'Deneme Bonusları', '/deneme-bonuslari', 80],
        ['turnuva', '6Q Turnuva', '/vip', 110],
        ['sizden-gelenler', 'Sizden Gelenler', '/sizden-gelenler', 120],
        ['yayincilar', 'Yayıncılar', '/yayincilar', 130],
    ];
}

function seed_portal(): void
{
    $images = [
        ['portal-banner', '/assets/portal/yeahmur-banner.webp', 'yeahmur topluluk afişi'],
        ['kick-cover', '/assets/portal/kick-yeahmur-thumbnail.webp', 'yeahmur Kick yayın kapağı'],
        ['kick-profile', '/assets/portal/kick-yeahmur-profile.webp', 'yeahmur Kick profil görseli'],
    ];
    foreach ($images as $image) {
        query('INSERT INTO media (id, path, label) VALUES (?, ?, ?)', $image);
    }
    foreach (setting_fields() as $name => $field) {
        query('INSERT INTO settings (name, value) VALUES (?, ?) ON CONFLICT(name) DO NOTHING', [$name, $field[2]]);
    }

    // Replace the previous stock settings only when they still contain their seeded values.
    $defaults = [
        ['hero_title', 'Yayın burada başlıyor.', 'Çekilişler, kodlar ve gerçek ödüller'],
        ['hero_text', 'Yayınları takip et, klipleri keşfet ve yeahmur topluluğuna katıl.',
            'Yayında paylaşılan kodları gir, puan topla ve topluluk etkinliklerine katıl.'],
        ['hero_image', 'studio', 'portal-banner'],
        ['hero_button', 'Kick’te izle', 'Çekilişlere bak'],
        ['auth_image', 'studio', 'portal-banner'],
    ];
    foreach ($defaults as [$name, $old, $new]) {
        query('UPDATE settings SET value = ? WHERE name = ? AND value = ?', [$new, $name, $old]);
    }
    query("UPDATE content SET title = 'Anasayfa' WHERE kind = 'menu' AND slug = 'ana-sayfa' AND title = 'Ana Sayfa' AND url = '/'");
    query("UPDATE content SET sort_order = 130 WHERE kind = 'menu' AND slug = 'yayincilar' AND sort_order = 20 AND url = '/yayincilar'");
    query("UPDATE content SET visible = 0 WHERE kind = 'menu' AND slug = 'duyurular' AND title = 'Duyurular' AND sort_order = 30 AND url = '/duyurular'");
    foreach (portal_navigation() as [$slug, $title, $url, $sort]) {
        query(
            "INSERT INTO content (kind, slug, title, subtitle, body, url, sort_order, visible, updated_at)
             VALUES ('menu', ?, ?, '', '', ?, ?, 1, ?) ON CONFLICT(kind, slug) DO NOTHING",
            [$slug, $title, $url, $sort, time()]
        );
    }

    $slides = [
        ['kodlar', 'Yayın kodlarını kullan', 'Yayında duyurulan topluluk kodlarını gir ve puanlarını biriktir.', '/store'],
        ['duellolar', 'Düellolara katıl', 'Açık düelloları incele ve katılımını kaydet.', '/duello'],
        ['yayincilar', 'Yayıncıları keşfet', 'Yeahmur yayınlarını ve topluluğun yayıncılarını takip et.', '/yayincilar'],
        ['duyurular', 'Topluluk duyuruları', 'Yeni yayınları ve etkinlikleri duyurulardan takip et.', '/duyurular'],
    ];
    foreach ($slides as $index => [$slug, $title, $body, $url]) {
        query(
            "INSERT INTO content (kind, slug, title, subtitle, body, url, media_id, sort_order, visible, updated_at)
             VALUES ('slide', ?, ?, 'İncele', ?, ?, 'portal-banner', ?, 1, ?)",
            [$slug, $title, $body, $url, 10 * ($index + 1), time()]
        );
    }
    query("UPDATE content SET media_id = 'kick-cover'
           WHERE kind = 'streamer' AND slug = 'yeahmur' AND media_id = 'studio' AND url = 'https://kick.com/yeahm7r'");
}

function portal_icon(string $name): string
{
    return '<span class="ti ti-' . h($name) . '" aria-hidden="true"></span>';
}

function portal_event_counts(): array
{
    return db()->query('SELECT content_id, count(*) FROM event_entries GROUP BY content_id')->fetchAll(PDO::FETCH_KEY_PAIR);
}

function portal_joined_events(?array $user): array
{
    return $user ? query('SELECT content_id FROM event_entries WHERE user_id = ?', [$user['id']])->fetchAll(PDO::FETCH_COLUMN) : [];
}

function portal_chat_messages(bool $moderating = false): array
{
    $filter = $moderating ? '' : 'WHERE c.visible = 1 AND u.enabled = 1';
    $rows = db()->query(
        "SELECT c.id, c.message, c.visible, c.created_at, u.display_name AS name, u.role,
                u.id % 5 AS tone, m.path AS avatar
         FROM chat_messages c
         JOIN users u ON u.id = c.user_id
         LEFT JOIN avatars a ON a.id = u.avatar_id
         LEFT JOIN media m ON m.id = a.media_id
         $filter ORDER BY c.id DESC LIMIT 40"
    )->fetchAll();
    return $moderating ? $rows : array_reverse($rows);
}

function portal_chat_feed(): void
{
    allow_methods('GET');
    send_json(site_settings()['chat_enabled'] === '1' ? portal_activity() : []);
}

function portal_activity(): array
{
    $messages = array_map(static fn (array $row): array => ['type' => 'chat'] + $row, portal_chat_messages());
    $rows = db()->query(
        "SELECT c.*, m.path AS image FROM content c LEFT JOIN media m ON m.id = c.media_id
         WHERE c.visible = 1 AND c.deleted_at IS NULL AND c.kind IN ('raffle', 'ticket', 'duel', 'tournament')
           AND (json_extract(c.details, '$.state') = 'done' OR json_extract(c.details, '$.feed') = 1)
         ORDER BY coalesce(json_extract(c.details, '$.feed_at'), c.updated_at) DESC, c.id DESC LIMIT 20"
    )->fetchAll();
    foreach ($rows as $item) {
        $typeLabel = match ($item['kind']) {
            'ticket' => 'Bilet etkinliği', 'duel' => 'Düello', 'tournament' => 'Turnuva',
            default => $item['subtitle'] ?: 'Çekiliş',
        };
        $finish = event_open($item) ? 'Katılım açık' : 'Sona erdi';
        $date = catalog_meta($item)['feed_at'] ?? $item['updated_at'];
        $messages[] = ['type' => 'event', 'id' => $item['id'], 'title' => $item['title'], 'label' => $typeLabel . ' - ' . $finish,
            'url' => event_path($item), 'image' => $item['image'], 'created_at' => $date];
    }
    usort($messages, static fn (array $a, array $b): int => [$a['created_at'], $a['id']] <=> [$b['created_at'], $b['id']]);
    return array_slice($messages, -40);
}

function portal_chat_post(array $user): void
{
    if (site_settings()['chat_enabled'] !== '1') {
        abort_request(403, 'Sohbet şu an kapalı.');
    }
    rate_limit('portal_chat', (string) $user['id'], 60, 8);
    $message = text_field('message', 280, 'Mesaj', true);
    transaction(static function () use ($user, $message): void {
        portal_require_active_account($user);
        if (site_settings()['chat_enabled'] !== '1') {
            abort_request(403, 'Sohbet şu an kapalı.');
        }
        query('INSERT INTO chat_messages (user_id, message, created_at) VALUES (?, ?, ?)', [$user['id'], $message, time()]);
    });
}

function portal_require_active_account(array $user): void
{
    if (!query('SELECT 1 FROM users WHERE id = ? AND session_version = ? AND enabled = 1',
        [$user['id'], $user['session_version']])->fetchColumn()) {
        abort_request(409, 'Hesap durumu değişti. Tekrar giriş yap.');
    }
}

function promo_digest(string $code): string
{
    $code = strtoupper(trim($code));
    if (!preg_match('/\A[A-Z0-9][A-Z0-9_-]{3,31}\z/', $code)) {
        abort_request(422, 'Kod 4-32 harf veya rakam içermeli.');
    }
    return hash('sha256', $code);
}

function portal_claim_code(array $user): int
{
    rate_limit('portal_codes', (string) $user['id'], 300, 8);
    $digest = promo_digest(form_value('code'));
    return transaction(static function () use ($user, $digest): int {
        portal_require_active_account($user);
        $code = query(
            'SELECT c.*, (SELECT count(*) FROM promo_claims p WHERE p.code_id = c.id) AS claims
             FROM promo_codes c WHERE c.digest = ? AND c.active = 1',
            [$digest]
        )->fetch();
        if (!$code || $code['claims'] >= $code['max_uses']) {
            abort_request(422, 'Bu kod şu an kullanılamıyor.');
        }
        $claimed = query(
            'INSERT INTO promo_claims (code_id, user_id, points, claimed_at) VALUES (?, ?, ?, ?)
             ON CONFLICT(code_id, user_id) DO NOTHING',
            [$code['id'], $user['id'], $code['points'], time()]
        )->rowCount();
        if ($claimed !== 1) {
            abort_request(409, 'Bu kodu daha önce kullandın.');
        }
        query('UPDATE users SET points = points + ? WHERE id = ?', [$code['points'], $user['id']]);
        return $code['points'];
    });
}

function portal_join_event(array $user): void
{
    rate_limit('portal_events', (string) $user['id'], 60, 8);
    $id = positive_id(form_value('id'));
    $kind = transaction(static function () use ($id, $user): string {
        portal_require_active_account($user);
        $item = query(
            "SELECT * FROM content WHERE id = ? AND visible = 1 AND deleted_at IS NULL AND kind IN ('raffle', 'duel', 'tournament')",
            [$id]
        )->fetch();
        if (!$item || !event_open($item)) {
            abort_request(404, 'Etkinlik bulunamadı.');
        }
        query('INSERT OR IGNORE INTO event_entries (content_id, user_id, joined_at) VALUES (?, ?, ?)', [$id, $user['id'], time()]);
        return $item['kind'];
    });
    flash('Katılımın kaydedildi.');
    redirect(match ($kind) {
        'raffle' => '/cekilisler',
        'duel' => '/duello',
        default => '/vip',
    });
}

function portal_moderate_message(array $actor): void
{
    $id = positive_id(form_value('id'));
    $visible = form_value('visible') === '1' ? 1 : 0;
    transaction(static function () use ($actor, $id, $visible): void {
        portal_require_active_account($actor);
        if (query('UPDATE chat_messages SET visible = ? WHERE id = ?', [$visible, $id])->rowCount() !== 1) {
            abort_request(404, 'Mesaj bulunamadı.');
        }
        audit($actor['id'], 'chat.moderated', (string) $id);
    });
}

function portal_save_promo(array $actor): void
{
    $id = form_value('id');
    transaction(static function () use ($actor, $id): void {
        portal_require_active_account($actor);
        $active = form_value('active') === '1' ? 1 : 0;
        if ($id !== '') {
            $recordId = positive_id($id);
            if (query('UPDATE promo_codes SET active = ? WHERE id = ?', [$active, $recordId])->rowCount() !== 1) {
                abort_request(404, 'Kod bulunamadı.');
            }
        } else {
            $label = text_field('label', 100, 'Kod etiketi', true);
            $digest = promo_digest(form_value('code'));
            $points = positive_id(form_value('points'));
            $maxUses = positive_id(form_value('max_uses'));
            if ($points > 1000000 || $maxUses > 100000) {
                abort_request(422, 'Puan veya kullanım limiti geçersiz.');
            }
            if (query(
                'INSERT INTO promo_codes (digest, label, points, max_uses, active, created_at) VALUES (?, ?, ?, ?, ?, ?)
                 ON CONFLICT(digest) DO NOTHING',
                [$digest, $label, $points, $maxUses, $active, time()]
            )->rowCount() !== 1) {
                abort_request(409, 'Bu kod daha önce oluşturulmuş.');
            }
            $recordId = (int) db()->lastInsertId();
        }
        audit($actor['id'], 'promo.saved', (string) $recordId);
    });
}

function portal_search(string $term, array $menu): array
{
    if ($term === '') {
        return [];
    }
    $results = [];
    foreach ($menu as $item) {
        if (mb_stripos($item['title'], $term, 0, 'UTF-8') !== false) {
            $results[] = $item;
        }
    }
    $matches = query(
        "SELECT title, subtitle, url, slug, kind FROM content
         WHERE visible = 1 AND deleted_at IS NULL AND kind IN ('sponsor', 'raffle', 'duel', 'store', 'game', 'bonus', 'tournament', 'page', 'streamer', 'ticket', 'community')
           AND (instr(lower(title), lower(?)) > 0 OR instr(lower(subtitle), lower(?)) > 0)
         ORDER BY sort_order, id LIMIT 24",
        [$term, $term]
    )->fetchAll();
    foreach ($matches as $item) {
        if ($item['kind'] === 'page') {
            $item['url'] = '/sayfa/' . $item['slug'];
        } elseif ($item['url'] === '') {
            foreach (portal_sections() as $path => [$kind]) {
                if ($kind === $item['kind']) {
                    $item['url'] = $path;
                    break;
                }
            }
        }
        if ($item['url'] !== '') {
            $results[] = $item;
        }
    }
    return $results;
}
