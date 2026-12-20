<?php

declare(strict_types=1);

function setting_fields(): array
{
    return [
        'site_name' => ['Site adı', 'text', 'yeahmur'],
        'site_description' => ['Site açıklaması', 'body', 'yeahmur yayınları, klipler ve topluluk duyuruları.'],
        'logo' => ['Noel logosu', 'media', 'logo-noel'],
        'logo_standard' => ['Standart logo', 'media', ''],
        'holiday' => ['Noel teması', 'boolean', '1'],
        'hero_title' => ['Ana sayfa başlığı', 'text', 'Yayın burada başlıyor.'],
        'hero_text' => ['Ana sayfa açıklaması', 'body', 'Yayınları takip et, klipleri keşfet ve yeahmur topluluğuna katıl.'],
        'hero_image' => ['Ana sayfa görseli', 'media', 'studio'],
        'hero_button' => ['Kick düğmesi', 'text', 'Kick’te izle'],
        'show_home_streamers' => ['Ana sayfada yayıncıları göster', 'boolean', '1'],
        'show_home_announcements' => ['Ana sayfada duyuruları göster', 'boolean', '1'],
        'auth_image' => ['Üyelik ve giriş görseli', 'media', 'studio'],
        'streamers_title' => ['Yayıncılar sayfası başlığı', 'text', 'Yayıncılar'],
        'streamers_text' => ['Yayıncılar sayfası açıklaması', 'body', 'Takip ettiğimiz kanallar ve yayınlardan öne çıkanlar.'],
        'clips_title' => ['Klipler bölümü başlığı', 'text', 'Klipler'],
        'announcements_title' => ['Duyurular sayfası başlığı', 'text', 'Duyurular'],
        'announcements_text' => ['Duyurular sayfası açıklaması', 'body', 'Topluluk haberleri ve yeni yayınlar.'],
        'footer_text' => ['Alt bilgi metni', 'text', 'yeahmur topluluğu'],
        'kick_url' => ['Kick profili', 'kick', 'https://kick.com/yeahm7r'],
        'instagram_url' => ['Instagram profili', 'instagram', 'https://www.instagram.com/yeahhm8r/'],
        'registration_open' => ['Yeni üyelik açık', 'boolean', '1'],
    ];
}

function content_kinds(): array
{
    return [
        'streamer' => 'Yayıncılar',
        'clip' => 'Klipler',
        'announcement' => 'Duyurular',
        'page' => 'Sayfalar',
        'menu' => 'Menü bağlantıları',
        'social' => 'Ek sosyal bağlantılar',
    ];
}

function site_settings(): array
{
    $settings = array_map(static fn (array $field): string => $field[2], setting_fields());
    foreach (db()->query('SELECT name, value FROM settings') as $row) {
        if (array_key_exists($row['name'], $settings)) {
            $settings[$row['name']] = $row['value'];
        }
    }
    return $settings;
}
