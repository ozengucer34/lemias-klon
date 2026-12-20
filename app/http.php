<?php

declare(strict_types=1);

final class HttpError extends RuntimeException
{
    public function __construct(public readonly int $status, string $message)
    {
        parent::__construct($message);
    }
}

function abort_request(int $status, string $message): never
{
    throw new HttpError($status, $message);
}

function h(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function response_headers(): void
{
    header_remove('X-Powered-By');
    header('Content-Type: text/html; charset=UTF-8');
    header("Content-Security-Policy: default-src 'none'; script-src 'self'; connect-src 'self'; style-src 'self'; img-src 'self'; font-src 'self'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'; object-src 'none'");
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=(), usb=()');
    header('Cross-Origin-Opener-Policy: same-origin');
    header('Cache-Control: no-store');
}

function verify_request(): string
{
    if (!development()) {
        $host = strtolower((string) getenv('YEAHMUR_HOST'));
        if (!preg_match('/\A[a-z0-9](?:[a-z0-9.-]*[a-z0-9])?\.[a-z]{2,63}\z/', $host)) {
            abort_request(503, 'Site bağlantısı henüz ayarlanmadı.');
        }
        if (strtolower($_SERVER['HTTP_HOST'] ?? '') !== $host) {
            abort_request(400, 'Bu alan adı yapılandırılmamış.');
        }
        header('Strict-Transport-Security: max-age=31536000');
    }
    $path = explode('?', $_SERVER['REQUEST_URI'] ?? '/', 2)[0];
    if (strlen($path) > 250 || !preg_match('~\A/(?:[a-z0-9_/-]*|medya/u-[a-f0-9]{32}\.webp|robots\.txt|sitemap\.xml)\z~D', $path)) {
        abort_request(404, 'Sayfa bulunamadı.');
    }
    return $path;
}

function allow_methods(string ...$methods): void
{
    $allowed = in_array('GET', $methods, true) ? [...$methods, 'HEAD'] : $methods;
    if (!in_array($_SERVER['REQUEST_METHOD'] ?? '', $allowed, true)) {
        header('Allow: ' . implode(', ', $allowed));
        abort_request(405, 'Bu işlem için HTTP yöntemi geçersiz.');
    }
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
}

function redirect(string $path): never
{
    // Callers supply fixed routes or locally validated slugs and identifiers.
    header('Location: ' . $path, true, 303);
    exit;
}

function send_json(array $data): void
{
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
}

function form_value(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? $value : '';
}

function query_value(string $key): string
{
    $value = $_GET[$key] ?? '';
    return is_string($value) ? $value : '';
}

function text_field(string $key, int $max, string $label, bool $required = false, bool $multiline = false): string
{
    $value = trim(form_value($key));
    $invalidCharacters = $multiline ? '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/' : '/[\x00-\x1F\x7F]/';
    if (($required && $value === '') || strlen($value) > $max * 4
        || !mb_check_encoding($value, 'UTF-8') || mb_strlen($value) > $max
        || preg_match($invalidCharacters, $value)) {
        abort_request(422, $label . ' alanı geçersiz (en fazla ' . $max . ' karakter).');
    }
    return $value;
}

function positive_id(string $value): int
{
    if (!preg_match('/\A[1-9][0-9]{0,9}\z/', $value)) {
        abort_request(422, 'Geçersiz kayıt seçimi.');
    }
    return (int) $value;
}

function sort_order(): int
{
    $value = form_value('sort_order');
    if (!preg_match('/\A(?:0|[1-9][0-9]{0,3})\z/', $value)) {
        abort_request(422, 'Sıra değeri 0 ile 9999 arasında olmalı.');
    }
    return (int) $value;
}

function csrf_token(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function csrf_input(): string
{
    return '<input type="hidden" name="csrf" value="' . h(csrf_token()) . '">';
}

function require_csrf(): void
{
    if ((int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > REQUEST_BYTES) {
        abort_request(413, 'İstek boyutu izin verilen sınırı aşıyor.');
    }
    if (($_SERVER['HTTP_SEC_FETCH_SITE'] ?? '') === 'cross-site'
        || !isset($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], form_value('csrf'))) {
        abort_request(403, 'Form doğrulanamadı. Sayfayı yenileyip tekrar dene.');
    }
}

function flash(string $message): void
{
    $_SESSION['flash'] = $message;
}

function take_flash(): string
{
    $message = $_SESSION['flash'] ?? '';
    unset($_SESSION['flash']);
    return $message;
}

function render(string $view, array $data = [], int $status = 200): void
{
    http_response_code($status);
    extract($data, EXTR_SKIP);
    $notice = take_flash();
    require ROOT . '/views/' . (isset($path) && empty($admin) ? 'portal-layout.php' : 'layout.php');
}

function render_error(int $status, string $message, ?array $settings = null, ?array $user = null): void
{
    $settings ??= array_map(static fn (array $field): string => $field[2], setting_fields());
    $menu = $social = $pages = [];
    render('error', compact('settings', 'user', 'menu', 'social', 'pages', 'status', 'message') + ['title' => 'İşlem tamamlanamadı'], $status);
}

function checked(bool $isChecked): string
{
    return $isChecked ? ' checked' : '';
}

function selected(bool $isSelected): string
{
    return $isSelected ? ' selected' : '';
}
