<?php

declare(strict_types=1);

function bounded_number(string $field, int $minimum, int $maximum): int
{
    $raw = form_value($field);
    if (!preg_match('/\A[0-9]{1,9}\z/', $raw) || (int) $raw < $minimum || (int) $raw > $maximum) {
        abort_request(422, 'Girilen miktar geçersiz.');
    }
    return (int) $raw;
}

function checkout(array $user): never
{
    rate_limit('store_buy', (string) $user['id'], 60, 6);
    $id = positive_id(form_value('id'));
    transaction(static function () use ($user, $id): void {
        portal_require_active_account($user);
        $item = catalog_item('store', $id);
        if (!$item || !event_open($item)) {
            abort_request(404, 'Ödül şu an talep edilemiyor.');
        }
        $meta = catalog_meta($item);
        if ($meta['price'] < 1 || $meta['stock'] < 1 || ($meta['vip_only'] && !$user['vip'])) {
            abort_request(422, 'Bu ödül şu an hesabın için kullanılabilir değil.');
        }
        if (query("SELECT 1 FROM store_orders WHERE user_id = ? AND content_id = ? AND status = 'pending'",
            [$user['id'], $id])->fetchColumn()) {
            abort_request(409, 'Bu ödül için bekleyen bir talebin var.');
        }
        if (query('UPDATE users SET points = points - ? WHERE id = ? AND points >= ?',
            [$meta['price'], $user['id'], $meta['price']])->rowCount() !== 1) {
            abort_request(422, 'Puanın bu ödül için yeterli değil.');
        }
        query("UPDATE content SET details = json_set(details, '$.stock', ?) WHERE id = ?", [$meta['stock'] - 1, $id]);
        query('INSERT INTO store_orders (content_id, user_id, title, price, created_at) VALUES (?, ?, ?, ?, ?)',
            [$id, $user['id'], $item['title'], $meta['price'], time()]);
    });
    flash('Ödül talebin gönderildi. Durumunu profilinden takip edebilirsin.');
    redirect('/store');
}

function ticket_claim(array $user): never
{
    rate_limit('ticket_claim', (string) $user['id'], 60, 6);
    $id = positive_id(form_value('id'));
    $amount = bounded_number('amount', 1, 100000000);
    $sponsor = text_field('sponsor_account', 80, 'Sponsor hesabı', true);
    $path = transaction(static function () use ($user, $id, $amount, $sponsor): string {
        portal_require_active_account($user);
        $item = catalog_item('ticket', $id);
        if (!$item || !event_open($item)) {
            abort_request(404, 'Bilet etkinliği açık değil.');
        }
        $meta = catalog_meta($item);
        if ($meta['ticket_price'] <= 0 || $amount < $meta['ticket_price']) {
            abort_request(422, 'Bilet için gereken tutarı kontrol et.');
        }
        $count = intdiv($amount, $meta['ticket_price']);
        $sold = ticket_numbers_sold($id);
        if ($count > $meta['capacity'] - $sold) {
            abort_request(422, 'Talep, kalan bilet sayısını aşıyor.');
        }
        if (query("SELECT 1 FROM ticket_claims WHERE user_id = ? AND content_id = ? AND status = 'pending'",
            [$user['id'], $id])->fetchColumn()) {
            abort_request(409, 'Bu etkinlik için bekleyen bilet talebin var.');
        }
        query('INSERT INTO ticket_claims (content_id, user_id, amount, quantity, sponsor_account, created_at) VALUES (?, ?, ?, ?, ?, ?)',
            [$id, $user['id'], $amount, $count, $sponsor, time()]);
        return event_path($item);
    });
    flash('Bilet talebin onaya gönderildi.');
    redirect($path);
}

function ticket_numbers_sold(int $id): int
{
    return (int) query("SELECT coalesce(sum(quantity), 0) FROM ticket_claims WHERE content_id = ? AND status = 'approved'", [$id])->fetchColumn();
}

function resolve_request(array $actor, string $table): void
{
    $id = positive_id(form_value('id'));
    $decision = form_value('decision');
    if (!in_array($table, ['store_orders', 'ticket_claims'], true) || !in_array($decision, ['approved', 'rejected'], true)) {
        abort_request(422, 'Karar geçersiz.');
    }
    transaction(static function () use ($actor, $table, $id, $decision): void {
        portal_require_active_account($actor);
        $row = query("SELECT * FROM $table WHERE id = ? AND status = 'pending'", [$id])->fetch();
        if (!$row) {
            abort_request(409, 'Talep daha önce işleme alınmış.');
        }
        $number = null;
        if ($table === 'store_orders' && $decision === 'rejected') {
            query('UPDATE users SET points = points + ? WHERE id = ?', [$row['price'], $row['user_id']]);
            query("UPDATE content SET details = json_set(details, '$.stock', coalesce(json_extract(details, '$.stock'), 0) + 1)
                   WHERE id = ?", [$row['content_id']]);
        }
        if ($table === 'ticket_claims' && $decision === 'approved') {
            $item = catalog_item('ticket', $row['content_id']);
            if (!$item || catalog_meta($item)['archive']) {
                abort_request(409, 'Bilet etkinliği kullanılamıyor.');
            }
            $sold = ticket_numbers_sold($row['content_id']);
            if ($sold + $row['quantity'] > catalog_meta($item)['capacity']) {
                abort_request(409, 'Bu talep için yeterli bilet kalmamış.');
            }
            $number = $sold + 1;
        }
        if ($table === 'ticket_claims') {
            query('UPDATE ticket_claims SET status = ?, first_number = ? WHERE id = ?', [$decision, $number, $id]);
        } else {
            query('UPDATE store_orders SET status = ? WHERE id = ?', [$decision, $id]);
        }
        audit($actor['id'], $table . '.' . $decision, (string) $id);
    });
}

function replay_submit(array $user): never
{
    rate_limit('replay_submit', (string) $user['id'], 3600, 5);
    $title = plain_copy(text_field('title', 120, 'Oyun', true));
    $provider = plain_copy(text_field('provider', 80, 'Sağlayıcı'));
    $url = validated_url(text_field('url', 2048, 'Replay bağlantısı', true));
    $stake = bounded_number('stake', 1, 10000000);
    $amount = bounded_number('amount', 1, 999999999);
    $multiple = round($amount / $stake, 2);
    transaction(static function () use ($user, $title, $provider, $url, $stake, $amount, $multiple): void {
        portal_require_active_account($user);
        $meta = encode_details(['provider' => $provider, 'amount' => $amount, 'stake' => $stake, 'multiplier' => $multiple]);
        query(
            "INSERT INTO content (kind, slug, title, subtitle, body, url, sort_order, visible, updated_at, details)
             VALUES ('community', ?, ?, '', '', ?, 0, 0, ?, ?)",
            ['replay-' . bin2hex(random_bytes(10)), $title, $url, time(), $meta]
        );
        query('INSERT INTO replay_submissions (content_id, user_id) VALUES (?, ?)', [(int) db()->lastInsertId(), $user['id']]);
    });
    flash('Replay incelemeye gönderildi.');
    redirect('/sizden-gelenler');
}

function istanbul_date(string $format): string
{
    return (new DateTimeImmutable('@' . ($_SERVER['REQUEST_TIME'] ?? time())))->setTimezone(new DateTimeZone('Europe/Istanbul'))->format($format);
}

function daily_spin(array $user): never
{
    rate_limit('daily_spin', (string) $user['id'], 60, 5);
    $awards = [30, 50, 75, 100, 125, 150, 200, 300];
    $points = $awards[random_int(0, count($awards) - 1)];
    transaction(static function () use ($user, $points): void {
        portal_require_active_account($user);
        if (query('INSERT INTO daily_spins (user_id, spin_date, points) VALUES (?, ?, ?)
                   ON CONFLICT(user_id, spin_date) DO NOTHING', [$user['id'], istanbul_date('Y-m-d'), $points])->rowCount() !== 1) {
            abort_request(409, 'Bugünkü çark hakkını kullandın.');
        }
        query('UPDATE users SET points = points + ? WHERE id = ?', [$points, $user['id']]);
    });
    flash(points_label($points) . ' puan kazandın.');
    redirect('/cark');
}

function wallet_balance(int $userId): int
{
    $balance = query('SELECT balance FROM game_wallets WHERE user_id = ? AND month = ?',
        [$userId, istanbul_date('Y-m')])->fetchColumn();
    return $balance === false ? 10000 : (int) $balance;
}

function game_board(): array
{
    return query(
        "SELECT u.display_name, m.path AS avatar, w.balance
         FROM game_wallets w JOIN users u ON u.id = w.user_id
         LEFT JOIN avatars a ON a.id = u.avatar_id LEFT JOIN media m ON m.id = a.media_id
         WHERE w.month = ? AND u.enabled = 1 AND u.role = 'member'
         ORDER BY w.balance DESC, w.user_id LIMIT 20",
        [istanbul_date('Y-m')]
    )->fetchAll();
}

function settle_game(array $user): never
{
    rate_limit('game_play', (string) $user['id'], 60, 30);
    $game = catalog_item('game', positive_id(form_value('id')));
    if (!$game || !event_open($game)) {
        abort_request(404, 'Oyun şu an açık değil.');
    }
    $engine = catalog_meta($game)['engine'];
    $pick = form_value('pick');
    $bet = bounded_number('bet', 10, 1000);
    $result = transaction(static function () use ($user, $engine, $pick, $bet): array {
        portal_require_active_account($user);
        $balance = wallet_balance($user['id']);
        if ($balance < $bet) {
            abort_request(422, 'Oyun puanın bu tur için yeterli değil.');
        }
        $result = game_result($engine, $pick, $bet);
        adjust_wallet($user['id'], $result['reward'] - $bet);
        return $result;
    });
    $_SESSION['game_result'] = ['id' => $game['id'], ...$result];
    redirect('/oyun/' . $game['slug']);
}

function game_result(string $engine, string $pick, int $bet): array
{
    switch ($engine) {
        case 'zar':
            if (!in_array($pick, ['under', 'over'], true)) {
                break;
            }
            $number = random_int(1, 100);
            $won = ($number <= 50) === ($pick === 'under');
            return ['text' => 'Zar sonucu: ' . $number, 'reward' => $won ? (int) floor($bet * 1.9) : 0];
        case 'rulet':
            if (!in_array($pick, ['red', 'black', 'green'], true)) {
                break;
            }
            $number = random_int(0, 36);
            $red = in_array($number, [1,3,5,7,9,12,14,16,18,19,21,23,25,27,30,32,34,36], true);
            $color = $number === 0 ? 'green' : ($red ? 'red' : 'black');
            $caption = ['green' => 'yeşil', 'red' => 'kırmızı', 'black' => 'siyah'][$color];
            return ['text' => $number . ' - ' . $caption, 'reward' => $color === $pick ? $bet * ($number === 0 ? 36 : 2) : 0];
        case 'cark':
            $multipliers = [0, 0, 0, 0.5, 1, 1.5, 2, 2.5];
            $multiplier = $multipliers[random_int(0, count($multipliers) - 1)];
            return ['text' => points_label($multiplier) . 'x', 'reward' => (int) floor($bet * $multiplier)];
    }
    abort_request(422, 'Oyun seçimi geçersiz.');
}

function blackjack_total(array $cards): int
{
    $count = 0;
    $aces = 0;
    foreach ($cards as $card) {
        $rank = $card % 13 + 1;
        $count += min(10, $rank);
        $aces += (int) ($rank === 1);
    }
    return $aces > 0 && $count <= 11 ? $count + 10 : $count;
}
