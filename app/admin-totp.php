<?php

declare(strict_types=1);

use BaconQrCode\Renderer\GDLibRenderer;
use BaconQrCode\Writer;
use RobThree\Auth\Providers\Qr\IQRCodeProvider;
use RobThree\Auth\TwoFactorAuth;

const ADMIN_CHALLENGE_SECONDS = 600;
const ADMIN_ENROLL_SECONDS = 1800;

function admin_qr_provider(): IQRCodeProvider
{
    require_once ROOT . '/vendor/autoload.php';
    static $provider;
    return $provider ??= new class implements IQRCodeProvider {
        public function getMimeType(): string
        {
            return 'image/png';
        }

        public function getQRCodeImage(#[SensitiveParameter] string $qrText, int $size): string
        {
            return (new Writer(new GDLibRenderer($size)))->writeString($qrText);
        }
    };
}

function admin_authenticator(): TwoFactorAuth
{
    $provider = admin_qr_provider();
    return new TwoFactorAuth($provider, 'Yeahmur');
}

function admin_totp_key(): string
{
    $path = data_directory() . '/totp.key';
    $key = is_file($path) && !is_link($path) ? file_get_contents($path) : false;
    if ($key === false || strlen($key) !== SODIUM_CRYPTO_SECRETBOX_KEYBYTES) {
        throw new RuntimeException('Restore the original TOTP encryption key.');
    }
    return $key;
}

function initialize_totp_key(): void
{
    $path = data_directory() . '/totp.key';
    if (file_exists($path) || is_link($path)) {
        admin_totp_key();
        return;
    }
    if (query('SELECT 1 FROM users WHERE totp_secret IS NOT NULL LIMIT 1')->fetchColumn()) {
        throw new RuntimeException('Restore the original TOTP encryption key before running init.');
    }

    $handle = fopen($path, 'xb');
    if ($handle === false) {
        throw new RuntimeException('TOTP encryption key could not be created.');
    }
    $complete = false;
    try {
        $key = random_bytes(SODIUM_CRYPTO_SECRETBOX_KEYBYTES);
        $complete = fwrite($handle, $key) === strlen($key) && fflush($handle);
        if (!$complete) {
            throw new RuntimeException('TOTP encryption key could not be written.');
        }
    } finally {
        fclose($handle);
        if (!$complete) {
            unlink($path);
        }
    }
}

function seal_totp_secret(#[SensitiveParameter] string $secret): string
{
    $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
    return base64_encode($nonce . sodium_crypto_secretbox($secret, $nonce, admin_totp_key()));
}

function open_totp_secret(#[SensitiveParameter] string $sealed): string
{
    $bytes = base64_decode($sealed, true);
    $nonceLength = SODIUM_CRYPTO_SECRETBOX_NONCEBYTES;
    if ($bytes === false || strlen($bytes) <= $nonceLength + SODIUM_CRYPTO_SECRETBOX_MACBYTES) {
        throw new RuntimeException('Stored TOTP secret is invalid.');
    }
    $secret = sodium_crypto_secretbox_open(substr($bytes, $nonceLength), substr($bytes, 0, $nonceLength), admin_totp_key());
    if ($secret === false) {
        throw new RuntimeException('Stored TOTP secret could not be decrypted.');
    }
    return $secret;
}

function issue_admin_enrollment(string $username, bool $reset): string
{
    $code = bin2hex(random_bytes(24));
    transaction(static function () use ($username, $reset, $code): void {
        $admin = query("SELECT id, totp_secret FROM users WHERE username = ? AND role = 'admin' AND enabled = 1", [$username])->fetch();
        if (!$admin) {
            throw new RuntimeException('Etkin yönetici hesabı bulunamadı.');
        }
        if ($admin['totp_secret'] !== null && !$reset) {
            throw new RuntimeException('Hesapta 2FA kurulu. Cihazı değiştirmek için admin:2fa-reset kullanın.');
        }
        admin_totp_key();
        query(
            'UPDATE users SET totp_secret = NULL, totp_last_step = -1, totp_enroll_hash = ?, totp_enroll_until = ?,
             session_version = session_version + 1 WHERE id = ?',
            [hash('sha256', $code), time() + ADMIN_ENROLL_SECONDS, $admin['id']]
        );
        audit($admin['id'], $reset ? 'admin.totp_reset' : 'admin.totp_enrollment_issued', (string) $admin['id']);
    });
    return $code;
}

function start_admin_challenge(array $user): void
{
    clear_session();
    $_SESSION['admin_challenge'] = [
        'id' => $user['id'],
        'version' => $user['session_version'],
        'expires' => time() + ADMIN_CHALLENGE_SECONDS,
    ];
}

function pending_admin(): ?array
{
    $challenge = $_SESSION['admin_challenge'] ?? null;
    if ($challenge === null) {
        return null;
    }
    $admin = query(
        "SELECT id, username, session_version, totp_secret, totp_enroll_hash, totp_enroll_until
         FROM users WHERE id = ? AND enabled = 1 AND role = 'admin'",
        [$challenge['id']]
    )->fetch();
    if (!$admin || $admin['session_version'] !== $challenge['version'] || $challenge['expires'] <= time()) {
        clear_session();
        return null;
    }
    return $admin;
}

function admin_setup_secret(array $admin): ?string
{
    $setup = $_SESSION['admin_challenge']['setup'] ?? null;
    if ($admin['totp_secret'] !== null || $setup === null || $admin['totp_enroll_hash'] === null
        || $admin['totp_enroll_until'] <= time() || !hash_equals($admin['totp_enroll_hash'], $setup['hash'])) {
        return null;
    }
    return open_totp_secret($setup['secret']);
}

function begin_admin_enrollment(array $admin, #[SensitiveParameter] string $grant): void
{
    if ($admin['totp_secret'] !== null || $admin['totp_enroll_hash'] === null || $admin['totp_enroll_until'] <= time()
        || !preg_match('/\A[a-f0-9]{48}\z/', $grant) || !hash_equals($admin['totp_enroll_hash'], hash('sha256', $grant))) {
        abort_request(422, 'Kurulum kodu geçersiz veya süresi doldu.');
    }
    $_SESSION['admin_challenge']['setup'] ??= [
        'hash' => $admin['totp_enroll_hash'],
        'secret' => seal_totp_secret(admin_authenticator()->createSecret()),
    ];
}

function verify_admin_totp(array $admin, #[SensitiveParameter] string $code): void
{
    $enrolling = $admin['totp_secret'] === null;
    $secret = $enrolling ? admin_setup_secret($admin) : open_totp_secret($admin['totp_secret']);
    $step = 0;
    if ($secret === null || !preg_match('/\A[0-9]{6}\z/', $code)
        || !admin_authenticator()->verifyCode($secret, $code, 1, null, $step)) {
        abort_request(422, 'Doğrulama kodu geçersiz. Uygulamadaki güncel kodu gir.');
    }

    transaction(static function () use ($admin, $enrolling, $secret, $step): void {
        if ($enrolling) {
            $change = query(
                "UPDATE users SET totp_secret = ?, totp_last_step = ?, totp_enroll_hash = NULL, totp_enroll_until = NULL
                 WHERE id = ? AND role = 'admin' AND enabled = 1 AND session_version = ?
                 AND totp_secret IS NULL AND totp_enroll_hash = ? AND totp_enroll_until > ?",
                [seal_totp_secret($secret), $step, $admin['id'], $admin['session_version'], $admin['totp_enroll_hash'], time()]
            );
        } else {
            $change = query(
                "UPDATE users SET totp_last_step = ? WHERE id = ? AND role = 'admin' AND enabled = 1
                 AND session_version = ? AND totp_secret = ? AND totp_last_step < ?",
                [$step, $admin['id'], $admin['session_version'], $admin['totp_secret'], $step]
            );
        }
        if ($change->rowCount() !== 1) {
            abort_request(422, 'Kod daha önce kullanıldı veya oturum değişti. Güncel kodla tekrar dene.');
        }
        if ($enrolling) {
            audit($admin['id'], 'admin.totp_enabled', (string) $admin['id']);
        }
        audit($admin['id'], 'admin.login', (string) $admin['id']);
    });
    begin_login($admin['id'], $admin['session_version'], true);
}

function admin_totp_route(string $path, array $context): void
{
    header('Referrer-Policy: no-referrer');
    $admin = pending_admin();
    if ($path === ADMIN_TOTP_PATH . '/qr') {
        allow_methods('GET');
        $secret = $admin ? admin_setup_secret($admin) : null;
        if ($secret === null) {
            abort_request(404, 'Kurulum kodu bulunamadı.');
        }
        header('Content-Type: image/png');
        header('Cross-Origin-Resource-Policy: same-origin');
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'HEAD') {
            $uri = admin_authenticator()->getQRText('Yeahmur:' . $admin['username'], $secret);
            echo admin_qr_provider()->getQRCodeImage($uri, 240);
        }
        return;
    }
    allow_methods('GET', 'POST');
    if ($admin === null) {
        redirect(($context['user']['role'] ?? '') === 'admin' ? ADMIN_PATH : '/giris');
    }

    $message = '';
    if (is_post()) {
        rate_limit('admin_totp_user', (string) $admin['id'], 300, 8);
        try {
            if (form_value('operation') === 'enroll') {
                begin_admin_enrollment($admin, trim(form_value('grant')));
                redirect(ADMIN_TOTP_PATH);
            }
            verify_admin_totp($admin, trim(form_value('code')));
            redirect(ADMIN_PATH);
        } catch (HttpError $error) {
            if ($error->status !== 422) {
                throw $error;
            }
            $message = $error->getMessage();
        }
    }

    render('admin-totp', $context + [
        'title' => 'İki adımlı doğrulama',
        'setupSecret' => admin_setup_secret($admin),
        'enrolled' => $admin['totp_secret'] !== null,
        'message' => $message,
    ], $message === '' ? 200 : 422);
}
