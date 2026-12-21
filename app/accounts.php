<?php

declare(strict_types=1);

const PASSWORD_OPTIONS = ['memory_cost' => 32768, 'time_cost' => 3, 'threads' => 1];

function start_session(): void
{
    session_name(development() ? 'yeahmur_dev' : '__Host-yeahmur');
    session_save_path(data_directory() . '/sessions');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => !development(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_trans_sid', '0');
    ini_set('session.gc_maxlifetime', '43200');
    session_cache_limiter('');
    if (!session_start()) {
        throw new RuntimeException('Session storage unavailable.');
    }
}

function clear_session(): void
{
    $_SESSION = [];
    if (!session_regenerate_id(true)) {
        throw new RuntimeException('Session rotation failed.');
    }
}

function current_user(): ?array
{
    if (!isset($_SESSION['user_id'], $_SESSION['issued_at'], $_SESSION['seen_at'])) {
        return null;
    }
    $now = time();
    $user = query(
        'SELECT u.id, u.username, u.display_name, u.role, u.avatar_id, u.session_version, u.points, u.vip, u.telegram_only,
                EXISTS(SELECT 1 FROM telegram_accounts t WHERE t.user_id = u.id) AS telegram_linked,
                u.totp_secret IS NOT NULL AS has_totp, m.path AS avatar
         FROM users u LEFT JOIN avatars a ON a.id = u.avatar_id LEFT JOIN media m ON m.id = a.media_id
         WHERE u.id = ? AND u.enabled = 1',
        [$_SESSION['user_id']]
    )->fetch();
    $idleLimit = ($user['role'] ?? '') === 'admin' ? 900 : 1800;
    if (!$user || $user['session_version'] !== ($_SESSION['version'] ?? null)
        || ($user['role'] === 'admin' && (!$user['has_totp'] || ($_SESSION['totp_verified'] ?? false) !== true))
        || $now - $_SESSION['seen_at'] > $idleLimit || $now - $_SESSION['issued_at'] > 28800) {
        clear_session();
        return null;
    }
    $_SESSION['seen_at'] = $now;
    return $user;
}

function begin_login(int $userId, int $version, bool $totpVerified = false): void
{
    clear_session();
    $_SESSION['user_id'] = $userId;
    $_SESSION['version'] = $version;
    $_SESSION['issued_at'] = $_SESSION['seen_at'] = time();
    $_SESSION['totp_verified'] = $totpVerified;
}

function username_field(): string
{
    $username = strtolower(trim(form_value('username')));
    if (!preg_match('/\A[a-z0-9][a-z0-9_-]{2,23}\z/', $username)) {
        abort_request(422, 'Kullanıcı adı 3-24 karakter olmalı. Harf, rakam, alt çizgi ve kısa çizgi kullanabilirsin.');
    }
    return $username;
}

function validate_new_password(string $password, int $minimum = 12): void
{
    if (strlen($password) > 512 || !mb_check_encoding($password, 'UTF-8')
        || str_contains($password, "\0") || mb_strlen($password) < $minimum || mb_strlen($password) > 128) {
        abort_request(422, 'Parola ' . $minimum . '-128 karakter olmalı.');
    }
}

function hash_password(string $password): string
{
    return password_hash($password, PASSWORD_ARGON2ID, PASSWORD_OPTIONS);
}

function client_bucket(): string
{
    $ip = @inet_pton($_SERVER['REMOTE_ADDR'] ?? '');
    if ($ip === false) {
        return 'unknown';
    }
    // IPv4-mapped IPv6 addresses use the same bucket as plain IPv4.
    if (strlen($ip) === 16 && substr($ip, 0, 12) === str_repeat("\0", 10) . "\xFF\xFF") {
        $ip = substr($ip, 12);
    }
    return strlen($ip) === 16 ? bin2hex(substr($ip, 0, 8)) : bin2hex($ip);
}

function rate_limit(string $scope, string $bucket, int $period, int $limit): void
{
    $now = time();
    $expiry = (intdiv($now, $period) + 1) * $period;
    $hits = transaction(static function () use ($scope, $bucket, $now, $expiry): int {
        query('DELETE FROM rate_limits WHERE expires_at <= ?', [$now]);
        $statement = query(
            'INSERT INTO rate_limits (scope, bucket, expires_at, hits) VALUES (?, ?, ?, 1)
             ON CONFLICT(scope, bucket, expires_at) DO UPDATE SET hits = hits + 1 RETURNING hits',
            [$scope, $bucket, $expiry]
        );
        $hits = (int) $statement->fetchColumn();
        $statement->closeCursor();
        return $hits;
    });
    if ($hits > $limit) {
        header('Retry-After: ' . max(1, $expiry - $now));
        abort_request(429, 'Çok fazla deneme yapıldı. Biraz sonra tekrar dene.');
    }
}

function verify_account_password(): array
{
    rate_limit('login_ip', client_bucket(), 300, 20);
    $identifier = strtolower(trim(form_value('username')));
    $password = form_value('password');
    $email = strlen($identifier) <= 254 && filter_var($identifier, FILTER_VALIDATE_EMAIL);
    if ((!$email && !preg_match('/\A[a-z0-9][a-z0-9_-]{2,23}\z/', $identifier)) || strlen($password) > 512
        || str_contains($password, "\0")) {
        abort_request(422, 'Giriş bilgileri hatalı.');
    }
    $field = $email ? 'email' : 'username';
    $user = query("SELECT id, password_hash, role, enabled, session_version FROM users WHERE $field = ?", [$identifier])->fetch();
    rate_limit('login_account', $user ? (string) $user['id'] : $identifier, 300, 8);
    $hash = $user['password_hash'] ?? query('SELECT value FROM settings WHERE name = ?', ['dummy_hash'])->fetchColumn();
    $matches = password_verify($password, (string) $hash);
    if (!$matches || !$user || !(int) $user['enabled']) {
        abort_request(422, 'Giriş bilgileri hatalı.');
    }
    if (password_needs_rehash($hash, PASSWORD_ARGON2ID, PASSWORD_OPTIONS)) {
        query('UPDATE users SET password_hash = ? WHERE id = ? AND password_hash = ?', [hash_password($password), $user['id'], $hash]);
    }
    return $user;
}

function login_account(): array
{
    $user = verify_account_password();
    if ($user['role'] === 'admin') {
        start_admin_challenge($user);
    } else {
        begin_login($user['id'], $user['session_version']);
    }
    return $user;
}

function select_avatar(string $value): int
{
    if ($value === '' || $value === 'random') {
        $ids = db()->query('SELECT id FROM avatars WHERE visible = 1 ORDER BY id')->fetchAll(PDO::FETCH_COLUMN);
        if ($ids === []) {
            abort_request(422, 'Şu an seçilebilir avatar yok.');
        }
        return (int) $ids[random_int(0, count($ids) - 1)];
    }

    $id = positive_id($value);
    if (!query('SELECT 1 FROM avatars WHERE id = ? AND visible = 1', [$id])->fetchColumn()) {
        abort_request(422, 'Kullanılabilir bir avatar seç.');
    }
    return $id;
}

function register_account(): void
{
    rate_limit('register_ip', client_bucket(), 3600, 8);
    $username = username_field();
    if (form_value('adult') !== '1') {
        abort_request(422, 'Kayıt için yaş koşulunu onayla.');
    }
    $email = strtolower(text_field('email', 254, 'E-posta'));
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        abort_request(422, 'E-posta adresi geçersiz.');
    }
    $password = form_value('password');
    validate_new_password($password);
    if ($password !== form_value('confirm_password')) {
        abort_request(422, 'Parola tekrarı eşleşmiyor.');
    }
    $hash = hash_password($password);
    $id = transaction(static function () use ($username, $email, $hash): int {
        if (site_settings()['registration_open'] !== '1') {
            abort_request(403, 'Yeni üyelikler şu an kapalı.');
        }
        $avatar = select_avatar(form_value('avatar_id'));
        if (query('SELECT 1 FROM users WHERE username = ?', [$username])->fetchColumn()) {
            abort_request(422, 'Bu kullanıcı adı kullanılamıyor.');
        }
        if ($email !== '' && query('SELECT 1 FROM users WHERE email = ?', [$email])->fetchColumn()) {
            abort_request(422, 'Bu e-posta adresi kullanılamıyor.');
        }
        query(
            'INSERT INTO users (username, display_name, email, password_hash, avatar_id, created_at) VALUES (?, ?, ?, ?, ?, ?)',
            [$username, $username, $email === '' ? null : $email, $hash, $avatar, time()]
        );
        return (int) db()->lastInsertId();
    });
    begin_login($id, 1);
}

function change_password(array $user): void
{
    rate_limit('password_user', (string) $user['id'], 300, 8);
    $current = form_value('current_password');
    $new = form_value('password');
    validate_new_password($new, $user['role'] === 'admin' ? 16 : 12);
    if ($new !== form_value('confirm_password')) {
        abort_request(422, 'Parola tekrarı eşleşmiyor.');
    }
    $hash = query('SELECT password_hash FROM users WHERE id = ?', [$user['id']])->fetchColumn();
    if (!can_set_password($user) && (strlen($current) > 512 || str_contains($current, "\0") || !password_verify($current, (string) $hash))) {
        abort_request(422, 'Mevcut parola hatalı.');
    }
    $replacement = hash_password($new);
    transaction(static function () use ($replacement, $user, $hash): void {
        $changed = query(
            'UPDATE users SET password_hash = ?, telegram_only = 0, session_version = session_version + 1
             WHERE id = ? AND password_hash = ? AND session_version = ? AND enabled = 1',
            [$replacement, $user['id'], $hash, $user['session_version']]
        )->rowCount();
        if ($changed !== 1) {
            abort_request(409, 'Hesap durumu değişti. Tekrar giriş yap.');
        }
        if ($user['role'] === 'admin') {
            audit($user['id'], 'admin.password_changed', (string) $user['id']);
        }
    });
    begin_login($user['id'], $user['session_version'] + 1, $user['role'] === 'admin');
}

function can_set_password(array $user): bool
{
    return $user['role'] === 'member' && ($user['telegram_only'] || time() - ($_SESSION['telegram_recovered'] ?? 0) <= 300);
}

function avatar_class(?string $path): string
{
    if ($path !== null && preg_match('~\A/assets/avatars/([0-9]{2})\.webp\z~', $path, $match)) {
        return ' avatar-' . $match[1];
    }
    return '';
}
