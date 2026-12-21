<?php

declare(strict_types=1);

function site_route(string $path, array $context): void
{
    $settings = $context['settings'];
    $user = $context['user'];
    if (catalog_route($path, $context)) {
        return;
    }
    switch ($path) {
        case '/':
            allow_methods('GET');
            render('home', $context + portal_home_data($settings, $user) + ['title' => 'Anasayfa']);
            return;
        case '/ara':
            allow_methods('GET');
            $term = trim(query_value('q'));
            if (strlen($term) > 400 || !mb_check_encoding($term, 'UTF-8') || mb_strlen($term) > 100) {
                abort_request(422, 'Arama terimi 100 karakteri aşmamalı.');
            }
            render('portal-search', $context + ['title' => 'Arama', 'term' => $term, 'results' => portal_search($term, $context['menu'])]);
            return;
        case '/sohbet':
        case '/kod-kullan':
        case '/etkinlige-katil':
            allow_methods('POST');
            if ($user === null) {
                redirect('/giris');
            }
            if ($path === '/sohbet') {
                portal_chat_post($user);
                redirect('/#sohbet');
            }
            if ($path === '/etkinlige-katil') {
                portal_join_event($user);
            }
            $points = portal_claim_code($user);
            flash($points . ' puan hesabına eklendi.');
            redirect('/');
        case '/yayincilar':
            allow_methods('GET');
            render('streamers', $context + [
                'title' => $settings['streamers_title'],
                'description' => $settings['streamers_text'],
                'streamers' => enabled_content('streamer'),
                'clips' => enabled_content('clip'),
            ]);
            return;
        case '/duyurular':
            allow_methods('GET');
            render('announcements', $context + [
                'title' => $settings['announcements_title'],
                'description' => $settings['announcements_text'],
                'items' => enabled_content('announcement'),
            ]);
            return;
        case '/giris':
        case '/uye-ol':
        case '/sifremi-unuttum':
        case '/telegram/hesap':
            auth_route($path, $context);
            return;
        case '/telegram/baslat':
            allow_methods('POST');
            telegram_begin($user);
            return;
        case '/telegram/durum':
            allow_methods('POST');
            telegram_poll($user);
            return;
        case '/cikis':
            allow_methods('POST');
            clear_session();
            redirect('/');
        case '/profil':
            allow_methods('GET', 'POST');
            if ($user === null) {
                redirect('/giris');
            }
            if (is_post()) {
                if (form_value('operation') === 'password') {
                    change_password($user);
                    flash('Parolan güncellendi. Önceki oturumların kapatıldı.');
                } elseif (form_value('operation') === 'profile') {
                    $name = text_field('display_name', 50, 'Görünen ad', true);
                    transaction(static function () use ($name, $user): void {
                        $avatar = form_value('avatar_id') !== '' ? select_avatar(form_value('avatar_id')) : $user['avatar_id'];
                        $updated = query(
                            'UPDATE users SET display_name = ?, avatar_id = ? WHERE id = ? AND session_version = ? AND enabled = 1',
                            [$name, $avatar, $user['id'], $user['session_version']]
                        )->rowCount();
                        if ($updated !== 1) {
                            abort_request(409, 'Hesap durumu değişti. Tekrar giriş yap.');
                        }
                    });
                    flash('Profilin güncellendi.');
                } else {
                    abort_request(422, 'İşlem geçersiz.');
                }
                redirect('/profil');
            }
            render('profile', $context + ['title' => 'Profilim', 'avatars' => avatar_choices()]);
            return;
    }

    if (preg_match('~\A/sayfa/([a-z0-9][a-z0-9-]{0,79})\z~', $path, $matches)) {
        allow_methods('GET');
        $item = query(
            "SELECT c.*, m.path AS image FROM content c LEFT JOIN media m ON m.id = c.media_id
             WHERE c.kind = 'page' AND c.slug = ? AND c.visible = 1 AND c.deleted_at IS NULL",
            [$matches[1]]
        )->fetch();
        if ($item) {
            render('page', $context + ['title' => $item['title'], 'description' => $item['body'], 'item' => $item]);
            return;
        }
    }

    abort_request(404, 'Sayfa bulunamadı.');
}
