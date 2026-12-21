<?php

declare(strict_types=1);

function telegram_config(): ?array
{
    $file = data_directory() . '/telegram.json';
    if (!is_file($file) || is_link($file)) {
        return null;
    }
    $config = json_decode((string) file_get_contents($file, false, null, 0, 2048), true);
    if (!is_array($config) || !is_string($config['bot'] ?? null) || !is_string($config['secret'] ?? null)
        || !preg_match('/\A[A-Za-z][A-Za-z0-9_]{3,30}bot\z/i', $config['bot'])
        || !preg_match('/\A[A-Za-z0-9_-]{32,128}\z/', $config['secret'])) {
        return null;
    }
    return $config;
}

function telegram_begin(?array $user): void
{
    $config = telegram_config();
    if ($config === null) {
        abort_request(503, 'Telegram girişi henüz hazır değil.');
    }
    $purpose = form_value('purpose');
    if (!in_array($purpose, ['login', 'register', 'link', 'recover'], true)
        || ($purpose === 'link' && ($user === null || $user['role'] !== 'member'))
        || ($purpose !== 'link' && $user !== null)) {
        abort_request(403, 'Bu Telegram işlemi kullanılamıyor.');
    }
    if ($purpose === 'register' && (site_settings()['registration_open'] !== '1' || form_value('adult') !== '1')) {
        abort_request(422, 'Kayıt için yaş koşulunu onayla.');
    }
    rate_limit('telegram_start', client_bucket(), 300, 10);
    $token = bin2hex(random_bytes(24));
    $digest = hash('sha256', $token);
    $expires = time() + 300;
    $code = (string) random_int(100000, 999999);
    $previous = $_SESSION['telegram_login'] ?? '';
    transaction(static function () use ($previous, $digest, $purpose, $user, $expires, $code): void {
        query('DELETE FROM telegram_logins WHERE expires_at <= ? OR digest = ?', [time(), $previous]);
        query(
            'INSERT INTO telegram_logins (digest, purpose, bound_user, match_code, expires_at) VALUES (?, ?, ?, ?, ?)',
            [$digest, $purpose, $user['id'] ?? null, $code, $expires]
        );
    });
    $_SESSION['telegram_login'] = $digest;
    send_json(['url' => 'https://t.me/' . $config['bot'] . '?start=' . $token, 'code' => $code, 'seconds' => 300]);
}

function telegram_webhook(): void
{
    allow_methods('POST');
    $secret = $_SERVER['HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN'] ?? '';
    $config = telegram_config();
    if ($config === null || !is_string($secret) || !hash_equals($config['secret'], $secret)) {
        abort_request(403, 'İstek doğrulanamadı.');
    }
    $raw = file_get_contents('php://input', false, null, 0, 65537);
    if ($raw === false || strlen($raw) > 65536) {
        abort_request(413, 'İstek çok büyük.');
    }
    $update = json_decode($raw, true, 16);
    $message = $update['message'] ?? [];
    $callback = $update['callback_query'] ?? [];
    $container = $callback['message'] ?? $message;
    $from = $callback['from'] ?? $message['from'] ?? [];
    $id = (string) ($from['id'] ?? '');
    if (!preg_match('/\A[1-9][0-9]{0,15}\z/', $id) || ($from['is_bot'] ?? true)
        || ($container['chat']['type'] ?? null) !== 'private' || (string) ($container['chat']['id'] ?? '') !== $id) {
        send_json(['ok' => true]);
        return;
    }
    if (isset($callback['id']) && is_string($callback['id'])) {
        telegram_confirm($callback, $id);
        return;
    }
    if (!is_string($message['text'] ?? null) || !preg_match('/\A\/start ([a-f0-9]{48})\z/', $message['text'], $link)) {
        send_json(['ok' => true]);
        return;
    }
    $token = $link[1];
    $digest = hash('sha256', $token);
    $name = trim((string) ($from['first_name'] ?? '') . ' ' . (string) ($from['last_name'] ?? ''));
    $name = mb_substr(preg_replace('/[\p{Cc}\p{Cf}]/u', '', $name) ?? '', 0, 50);
    $login = transaction(static function () use ($digest, $id, $name): ?array {
        $login = query('SELECT * FROM telegram_logins WHERE digest = ? AND expires_at > ?', [$digest, time()])->fetch();
        if (!$login || !in_array($login['status'], ['waiting', 'confirming'], true)
            || ($login['telegram_id'] !== null && $login['telegram_id'] !== $id)) {
            return null;
        }
        query("UPDATE telegram_logins SET status = 'confirming', telegram_id = ?, display_name = ? WHERE digest = ?",
            [$id, $name, $digest]);
        return $login;
    });
    if ($login === null) {
        send_json(['method' => 'sendMessage', 'chat_id' => $id, 'text' => 'Giriş bağlantısı geçersiz veya süresi dolmuş.']);
        return;
    }
    $actions = ['login' => 'giriş', 'register' => 'kayıt', 'link' => 'hesap bağlama', 'recover' => 'şifre yenileme'];
    send_json([
        'method' => 'sendMessage', 'chat_id' => $id,
        'text' => 'Yeahmur ' . $actions[$login['purpose']] . ' isteği. Tarayıcıda ' . $login['match_code'] .
            ' kodunu görüyorsan ve işlemi sen başlattıysan onayla.',
        'reply_markup' => ['inline_keyboard' => [[
            ['text' => 'Onayla', 'callback_data' => 'y:' . $token],
            ['text' => 'İptal et', 'callback_data' => 'n:' . $token],
        ]]],
    ]);
}

function telegram_confirm(array $callback, string $id): void
{
    $button = $callback['data'] ?? null;
    $updated = 0;
    if (is_string($button) && preg_match('/\A([yn]):([a-f0-9]{48})\z/', $button, $match)) {
        $status = $match[1] === 'y' ? 'approved' : 'cancelled';
        $updated = query(
            "UPDATE telegram_logins SET status = ?
             WHERE digest = ? AND telegram_id = ? AND expires_at > ? AND status = 'confirming'",
            [$status, hash('sha256', $match[2]), $id, time()]
        )->rowCount();
    }
    send_json(['method' => 'answerCallbackQuery', 'callback_query_id' => $callback['id'],
        'text' => $updated === 1 ? 'İşlem kaydedildi. Tarayıcıya dönebilirsin.' : 'İstek sona erdi.']);
}

function telegram_approved_login(string $digest): ?array
{
    return query(
        "SELECT * FROM telegram_logins WHERE digest = ? AND status = 'approved' AND expires_at > ?",
        [$digest, time()]
    )->fetch() ?: null;
}

function telegram_linked_account(string $telegramId): ?array
{
    return query(
        'SELECT u.id, u.enabled, u.role, u.session_version FROM users u
         JOIN telegram_accounts t ON t.user_id = u.id WHERE t.telegram_id = ?',
        [$telegramId]
    )->fetch() ?: null;
}

function telegram_link_member(string $telegramId, array $member, ?array $linked): bool
{
    if ($member['role'] !== 'member' || ($linked && $linked['id'] !== $member['id'])) {
        return false;
    }
    portal_require_active_account($member);
    $previous = query('SELECT telegram_id FROM telegram_accounts WHERE user_id = ?', [$member['id']])->fetchColumn();
    if ($previous !== false) {
        return $previous === $telegramId;
    }
    query('INSERT INTO telegram_accounts (telegram_id, user_id) VALUES (?, ?)', [$telegramId, $member['id']]);
    return true;
}

function telegram_create_member(array $login): array
{
    $name = 'uye_' . bin2hex(random_bytes(6));
    query(
        'INSERT INTO users (username, display_name, password_hash, avatar_id, created_at, telegram_only)
         VALUES (?, ?, ?, ?, ?, 1)',
        [$name, $login['display_name'] ?: $name, hash_password(bin2hex(random_bytes(24))), select_avatar('random'), time()]
    );
    $id = (int) db()->lastInsertId();
    query('INSERT INTO telegram_accounts (telegram_id, user_id) VALUES (?, ?)', [$login['telegram_id'], $id]);
    return ['id' => $id, 'session_version' => 1];
}

function telegram_poll(?array $user): void
{
    $digest = $_SESSION['telegram_login'] ?? '';
    if ($digest === '' || telegram_config() === null) {
        send_json(['status' => 'expired']);
        return;
    }
    $login = query('SELECT * FROM telegram_logins WHERE digest = ? AND expires_at > ?', [$digest, time()])->fetch();
    if (!$login || $login['status'] === 'cancelled') {
        unset($_SESSION['telegram_login']);
        send_json(['status' => $login ? 'cancelled' : 'expired']);
        return;
    }
    if ($login['status'] !== 'approved') {
        send_json(['status' => 'waiting']);
        return;
    }
    $account = transaction(static function () use ($digest, $user): array|null|false {
        $login = telegram_approved_login($digest);
        if (!$login) {
            return null;
        }
        $linked = telegram_linked_account($login['telegram_id']);
        if ($login['purpose'] === 'login' && !$linked) {
            return false;
        }
        query('DELETE FROM telegram_logins WHERE digest = ?', [$digest]);
        if ($login['purpose'] === 'link') {
            return $user && $user['id'] === $login['bound_user']
                && telegram_link_member($login['telegram_id'], $user, $linked) ? $user : null;
        }
        if ($linked) {
            return $linked['enabled'] && $linked['role'] === 'member' ? $linked : null;
        }
        if ($login['purpose'] !== 'register' || site_settings()['registration_open'] !== '1') {
            return null;
        }
        return telegram_create_member($login);
    });
    if ($account === false) {
        send_json(['status' => 'choose_account', 'url' => '/telegram/hesap']);
        return;
    }
    unset($_SESSION['telegram_login']);
    if ($account === null) {
        send_json(['status' => 'unlinked']);
        return;
    }
    begin_login($account['id'], $account['session_version']);
    if ($login['purpose'] === 'recover') {
        $_SESSION['telegram_recovered'] = time();
    }
    send_json(['status' => 'approved', 'url' => $login['purpose'] === 'recover' ? '/profil#parola' : '/profil']);
}

function telegram_setup_login(): ?array
{
    $digest = $_SESSION['telegram_login'] ?? '';
    $login = $digest === '' ? null : telegram_approved_login($digest);
    return ($login['purpose'] ?? null) === 'login' ? $login : null;
}

function telegram_complete_setup(): void
{
    $action = form_value('telegram_action');
    if (!in_array($action, ['link', 'register'], true)) {
        abort_request(422, 'Bir hesap seçeneği seç.');
    }
    if ($action === 'register' && form_value('adult') !== '1') {
        abort_request(422, 'Kayıt için yaş koşulunu onayla.');
    }
    $member = $action === 'link' ? verify_account_password() : null;
    if ($member && $member['role'] !== 'member') {
        abort_request(422, 'Yönetici hesabına şifren ve Google Authenticator ile giriş yap.');
    }

    $account = transaction(static function () use ($member): array {
        $login = telegram_setup_login();
        if (!$login) {
            abort_request(422, 'Telegram onayının süresi doldu. Giriş ekranından tekrar dene.');
        }
        $linked = telegram_linked_account($login['telegram_id']);
        if ($member) {
            if (!telegram_link_member($login['telegram_id'], $member, $linked)) {
                abort_request(422, 'Bu hesaplar daha önce başka bir eşleşmeyle bağlanmış.');
            }
            $account = $member;
        } else {
            if ($linked) {
                abort_request(422, 'Bu Telegram hesabı bağlandı. Telegram ile yeniden giriş yap.');
            }
            if (site_settings()['registration_open'] !== '1') {
                abort_request(422, 'Yeni üyelikler şu an kapalı. Mevcut hesabını bağlayabilirsin.');
            }
            $account = telegram_create_member($login);
        }
        query('DELETE FROM telegram_logins WHERE digest = ?', [$login['digest']]);
        return $account;
    });
    begin_login($account['id'], $account['session_version']);
}
