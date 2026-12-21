<?php

declare(strict_types=1);

function portal_home_data(array $settings, ?array $user): array
{
    return [
        'heroImage' => media_path($settings['hero_image']),
        'slides' => array_slice(enabled_content('slide'), 0, 8),
        'streamer' => $settings['show_home_streamers'] === '1' ? (enabled_content('streamer')[0] ?? null) : null,
        'sponsors' => array_slice(enabled_content('sponsor'), 0, 4),
        'raffles' => array_slice(array_filter(enabled_content('raffle'), 'event_open'), 0, 2),
        'duels' => array_slice(array_filter(enabled_content('duel'), static fn (array $item): bool =>
            event_open($item) && catalog_meta($item)['variant'] === 'duel'), 0, 2),
        'counts' => portal_event_counts(),
        'joined' => portal_joined_events($user),
    ];
}

function catalog_route(string $path, array $context): bool
{
    $user = $context['user'];
    $special = [
        '/bonus-hunt' => ['duel', 'Bonus Hunt', 'swords', 'Şu an açık Bonus Hunt yok.'],
        '/mersobahis-etkinlikleri' => ['raffle', 'Mersobahis Etkinlikleri', 'gift', 'Şu an etkinlik yok.'],
    ];
    if (isset(portal_sections()[$path]) || isset($special[$path])) {
        allow_methods('GET');
        [$kind, $title, $icon, $empty] = portal_sections()[$path] ?? $special[$path];
        if ($path === '/duello') {
            $title = 'Düello';
        }
        $description = section_descriptions()[$kind];
        $entries = enabled_content($kind);
        if ($path === '/mersobahis-etkinlikleri') {
            $entries = array_filter($entries, static fn (array $item): bool => $item['media_id'] === 'sponsor-4' || str_contains(mb_strtolower($item['title']), 'mersobahis'));
        }
        $counts = in_array($kind, ['raffle', 'duel', 'tournament'], true) ? portal_event_counts() : [];
        $joined = in_array($kind, ['raffle', 'duel', 'tournament'], true) ? portal_joined_events($user) : [];
        if ($kind === 'duel') {
            $variant = $path === '/duello' ? 'duel' : 'hunt';
            $entries = array_filter($entries, static fn (array $item): bool => catalog_meta($item)['variant'] === $variant);
        }
        render('catalog-page', $context + compact('kind', 'title', 'icon', 'empty', 'description', 'entries', 'counts', 'joined'));
        return true;
    }
    if ($path === '/turnuva') {
        allow_methods('GET');
        header('Location: /vip', true, 301);
        return true;
    }
    if ($path === '/cark') {
        allow_methods('GET');
        $done = $user && query('SELECT 1 FROM daily_spins WHERE user_id = ? AND spin_date = ?',
            [$user['id'], istanbul_date('Y-m-d')])->fetchColumn();
        render('daily-wheel', $context + ['title' => 'Günlük Ödül Çarkı', 'description' => $context['settings']['wheel_text'], 'done' => $done]);
        return true;
    }
    if (in_array($path, ['/store/talep', '/biletler/talep', '/sizden-gelenler/gonder', '/cark/cevir', '/oyun/oyna', '/oyun/tur'], true)) {
        allow_methods('POST');
        if (!$user) {
            redirect('/giris');
        }
        match ($path) {
            '/store/talep' => checkout($user),
            '/biletler/talep' => ticket_claim($user),
            '/sizden-gelenler/gonder' => replay_submit($user),
            '/cark/cevir' => daily_spin($user),
            '/oyun/oyna' => settle_game($user),
            '/oyun/tur' => round_action($user),
        };
    }
    if (preg_match('~\A/oyun/([a-z0-9][a-z0-9-]{0,79})\z~', $path, $match)) {
        allow_methods('GET');
        $item = catalog_item('game', $match[1]);
        if (!$item) {
            abort_request(404, 'Oyun bulunamadı.');
        }
        $gameResult = $_SESSION['game_result'] ?? null;
        if ($gameResult && $gameResult['id'] === $item['id']) {
            unset($_SESSION['game_result']);
        } else {
            $gameResult = null;
        }
        $round = $user && in_array(catalog_meta($item)['engine'], ['blackjack', 'mayin'], true) ? current_round($user['id'], $item['id']) : null;
        render('game-play', $context + ['title' => $item['title'], 'description' => $item['body'], 'item' => $item, 'result' => $gameResult, 'round' => $round]);
        return true;
    }
    if (preg_match('~\A/etkinlik/(raffle|ticket|duel|tournament)/([a-z0-9][a-z0-9-]{0,79})\z~', $path, $match)) {
        allow_methods('GET');
        $item = catalog_item($match[1], $match[2]);
        if (!$item) {
            abort_request(404, 'Etkinlik bulunamadı.');
        }
        render('event-detail', $context + ['title' => $item['title'], 'description' => $item['body'], 'item' => $item,
            'counts' => portal_event_counts(), 'joined' => portal_joined_events($user)]);
        return true;
    }
    return false;
}

function auth_route(string $path, array $context): void
{
    $mode = match ($path) {
        '/uye-ol' => 'register',
        '/sifremi-unuttum' => 'recover',
        '/telegram/hesap' => 'telegram-setup',
        default => 'login',
    };
    allow_methods(...($mode === 'recover' ? ['GET'] : ['GET', 'POST']));
    if ($context['user']) {
        redirect($context['user']['role'] === 'admin' ? ADMIN_PATH : '/profil');
    }
    if ($mode === 'telegram-setup' && (telegram_config() === null || !telegram_setup_login())) {
        flash('Telegram onayı bulunamadı. Telegram ile giriş işlemini tekrar başlat.');
        redirect('/giris');
    }
    $settings = $context['settings'];
    $register = $mode === 'register';
    if ($register && $settings['registration_open'] !== '1') {
        abort_request(403, 'Yeni üyelikler şu an kapalı.');
    }
    $data = portal_home_data($settings, null) + [
        'title' => match ($mode) {
            'register' => 'Hesap oluştur',
            'recover' => 'Şifreni yenile',
            'telegram-setup' => 'Telegram doğrulandı',
            default => 'Giriş yap',
        },
        'authMode' => $mode,
        'register' => $register,
        'authImage' => media_path($settings['auth_image']),
        'avatars' => $register ? avatar_choices() : [],
        'username' => '',
        'email' => '',
        'adult' => false,
        'avatarId' => 'random',
        'errorMessage' => '',
    ];
    $status = 200;
    if (is_post()) {
        try {
            if ($mode === 'telegram-setup') {
                telegram_complete_setup();
                redirect('/profil');
            }
            if ($register) {
                register_account();
                flash('Topluluğa hoş geldin!');
                redirect('/profil');
            }
            $account = login_account();
            redirect($account['role'] === 'admin' ? ADMIN_TOTP_PATH : '/profil');
        } catch (HttpError $error) {
            if ($error->status !== 422) {
                throw $error;
            }
            $data['username'] = mb_substr(form_value('username'), 0, 254);
            $data['email'] = mb_substr(form_value('email'), 0, 254);
            $data['adult'] = form_value('adult') === '1';
            $data['avatarId'] = form_value('avatar_id') ?: 'random';
            $data['errorMessage'] = $error->getMessage();
            $status = 422;
        }
    }
    render('home', $context + $data, $status);
}
