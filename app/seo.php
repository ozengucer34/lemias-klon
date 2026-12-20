<?php

declare(strict_types=1);

const HOME_TITLE = 'Yeahmur - Kick Yayıncısı Çekilişler, Yeahmur Puan ve Ödüller';

function site_origin(): string
{
    $host = strtolower((string) getenv('YEAHMUR_HOST'));
    return 'https://' . (preg_match('/\A[a-z0-9](?:[a-z0-9.-]*[a-z0-9])?\.[a-z]{2,63}\z/', $host) ? $host : 'yeni.yeahmur1.com');
}

function indexable_pages(): array
{
    return ['/', ...array_keys(portal_sections()), '/bonus-hunt', '/cark', '/yayincilar', '/duyurular', '/mersobahis-etkinlikleri'];
}

function seo_metadata(string $path, string $title, array $settings, bool $isPrivate, ?string $description = null): array
{
    $index = !$isPrivate && (in_array($path, indexable_pages(), true)
        || preg_match('~\A/(?:sayfa|etkinlik/(?:raffle|ticket|duel|tournament)|oyun)/[a-z0-9][a-z0-9-]{0,79}\z~', $path));
    $description = preg_replace('/\s+/u', ' ', trim($description ?: $settings['site_description']));
    $description = mb_strimwidth($description, 0, 160, '...');
    $image = $index ? media_path($settings['hero_image']) : null;
    return [
        'title' => $path === '/' ? HOME_TITLE : $title . ' - Yeahmur',
        'description' => $description,
        'url' => site_origin() . $path,
        'index' => (bool) $index,
        'image' => site_origin() . ($image ?? '/assets/portal/yeahmur-banner.webp'),
    ];
}

function seo_endpoint(string $path): void
{
    allow_methods('GET');
    header('Cache-Control: public, max-age=300');
    if ($path === '/robots.txt') {
        header('Content-Type: text/plain; charset=UTF-8');
        echo "User-agent: *\nAllow: /\nSitemap: " . site_origin() . "/sitemap.xml\n";
        return;
    }
    header('Content-Type: application/xml; charset=UTF-8');
    $routes = indexable_pages();
    foreach (enabled_content('page') as $page) {
        $routes[] = '/sayfa/' . $page['slug'];
    }
    foreach (['raffle', 'ticket', 'duel', 'tournament', 'game'] as $kind) {
        foreach (enabled_content($kind) as $entry) {
            $routes[] = $kind === 'game' ? '/oyun/' . $entry['slug'] : event_path($entry);
        }
    }
    echo '<?xml version="1.0" encoding="UTF-8"?>', "\n", '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">', "\n";
    foreach (array_unique($routes) as $route) {
        echo '<url><loc>', htmlspecialchars(site_origin() . $route, ENT_XML1, 'UTF-8'), "</loc></url>\n";
    }
    echo "</urlset>\n";
}
