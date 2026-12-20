<?php

declare(strict_types=1);

ini_set('display_errors', '0');
ini_set('log_errors', '1');
require dirname(__DIR__) . '/app/bootstrap.php';
require ROOT . '/app/site.php';
require ROOT . '/app/catalog-routes.php';
require ROOT . '/app/admin.php';

response_headers();
$context = [];
try {
    $path = verify_request();
    ensure_schema();
    if ($path === '/robots.txt' || $path === '/sitemap.xml') {
        seo_endpoint($path);
        return;
    }
    if ($path === '/telegram/guncelleme') {
        telegram_webhook();
        return;
    }
    if ($path === '/hazirlik') {
        allow_methods('GET');
        db()->query('SELECT 1 FROM settings LIMIT 1')->fetchColumn();
        header('Content-Type: text/plain; charset=UTF-8');
        echo "ok\n";
        return;
    }
    if (str_starts_with($path, '/medya/')) {
        allow_methods('GET');
        serve_image($path);
        return;
    }
    if ($path === '/sohbet/mesajlar') {
        portal_chat_feed();
        return;
    }

    start_session();
    $user = current_user();
    $settings = site_settings();
    $context = [
        'settings' => $settings,
        'user' => $user,
        'path' => $path,
        'logo' => media_path($settings[$settings['holiday'] === '1' ? 'logo' : 'logo_standard']),
        'menu' => enabled_content('menu'),
        'social' => enabled_content('social'),
        'pages' => enabled_content('page'),
    ];
    if (is_post()) {
        require_csrf();
    }
    if ($path === ADMIN_TOTP_PATH || $path === ADMIN_TOTP_PATH . '/qr') {
        header('X-Robots-Tag: noindex');
        admin_totp_route($path, $context);
    } elseif ($path === ADMIN_PATH || str_starts_with($path, ADMIN_PATH . '/')) {
        header('X-Robots-Tag: noindex');
        if ($user === null) {
            redirect('/giris');
        }
        if ($user['role'] !== 'admin') {
            abort_request(403, 'Bu sayfa yöneticilere açık.');
        }
        admin_route($path, $context);
    } else {
        site_route($path, $context);
    }
} catch (HttpError $error) {
    render_error($error->status, $error->getMessage(), $context['settings'] ?? null, $context['user'] ?? null);
} catch (Throwable $error) {
    $reference = bin2hex(random_bytes(6));
    error_log(sprintf('yeahmur error %s (%s at %s:%d)', $reference, $error::class, basename($error->getFile()), $error->getLine()));
    render_error(500, 'Beklenmeyen bir hata oluştu. Hata kodu ' . $reference . '.');
}
