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
        'hero_title' => ['Ana sayfa başlığı', 'text', 'Çekilişler, kodlar ve gerçek ödüller'],
        'hero_text' => ['Ana sayfa açıklaması', 'body', 'Yayında paylaşılan kodları gir, puan topla ve topluluk etkinliklerine katıl.'],
        'hero_image' => ['Ana sayfa görseli', 'media', 'portal-banner'],
        'hero_button' => ['Ana sayfa afiş düğmesi', 'text', 'Çekilişlere bak'],
        'hero_link' => ['Ana sayfa afiş bağlantısı', 'link', '/cekilisler'],
        'show_home_streamers' => ['Ana sayfada yayıncıları göster', 'boolean', '1'],
        'show_home_announcements' => ['Ana sayfada duyuruları göster', 'boolean', '1'],
        'auth_image' => ['Üyelik ve giriş görseli', 'media', 'login-wheel'],
        'auth_art_title' => ['Giriş görseli başlığı', 'text', 'Masaya otur'],
        'auth_art_text' => ['Giriş görseli açıklaması', 'body', 'Çekilişler, Store ödülleri ve düellolar tek hesapta.'],
        'footer_image' => ['Noel alt bilgi görseli', 'media', 'winter-footer'],
        'store_refresh' => ['Store yenilenme tarihi', 'text', ''],
        'store_note' => ['Store alt notu', 'body', 'Ödül taleplerini profilinden takip edebilirsin.'],
        'wheel_title' => ['Günlük çark başlığı', 'text', 'Günlük Ödül Çarkı'],
        'wheel_text' => ['Günlük çark açıklaması', 'body', 'Her gün bir kez ücretsiz çevir ve Yeahmur Puan kazan.'],
        'ranking_prizes' => ['Oyun sıralaması ödülleri', 'body', ''],
        'chat_enabled' => ['Sohbet açık', 'boolean', '1'],
        'kick_live' => ['Kick yayın göstergesi', 'boolean', '0'],
        'kick_profile_image' => ['Kick profil görseli', 'media', 'kick-profile'],
        'community_url' => ['Topluluğa katılma bağlantısı', 'link', '/uye-ol'],
        'telegram_url' => ['Telegram bağlantısı', 'url', ''],
        'youtube_url' => ['YouTube bağlantısı', 'url', ''],
        'streamers_title' => ['Yayıncılar sayfası başlığı', 'text', 'Yayıncılar'],
        'streamers_text' => ['Yayıncılar sayfası açıklaması', 'body', 'Takip ettiğimiz kanallar ve yayınlardan öne çıkanlar.'],
        'clips_title' => ['Klipler bölümü başlığı', 'text', 'Son Kick Klipleri'],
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
        'slide' => 'Ana sayfa slaytları',
        'sponsor' => 'Sponsorlar',
        'raffle' => 'Çekilişler',
        'ticket' => 'Biletler',
        'store' => 'Store',
        'game' => 'Oyunlar ve Çark',
        'duel' => 'Düello ve Bonus Hunt',
        'bonus' => 'Deneme Bonusları',
        'tournament' => 'Turnuva',
        'community' => 'Sizden Gelenler',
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
