<?php

declare(strict_types=1);

function site_route(string $path, array $context): void
{
    $settings = $context['settings'];
    $user = $context['user'];
    switch ($path) {
        case '/':
            allow_methods('GET');
            render('home', $context + [
                'title' => 'Ana Sayfa',
                'heroImage' => media_path($settings['hero_image']),
                'streamers' => $settings['show_home_streamers'] === '1' ? array_slice(enabled_content('streamer'), 0, 3) : [],
                'announcements' => $settings['show_home_announcements'] === '1' ? array_slice(enabled_content('announcement'), 0, 2) : [],
            ]);
            return;
        case '/yayincilar':
            allow_methods('GET');
            render('streamers', $context + [
                'title' => $settings['streamers_title'],
                'streamers' => enabled_content('streamer'),
                'clips' => enabled_content('clip'),
            ]);
            return;
        case '/duyurular':
            allow_methods('GET');
            render('announcements', $context + [
                'title' => $settings['announcements_title'],
                'items' => enabled_content('announcement'),
            ]);
            return;
        case '/giris':
            allow_methods('GET', 'POST');
            if ($user) {
                redirect($user['role'] === 'admin' ? ADMIN_PATH : '/profil');
            }
            $data = ['title' => 'Giriş Yap', 'register' => false, 'username' => '', 'errorMessage' => '',
                'authImage' => media_path($settings['auth_image'])];
            if (is_post()) {
                try {
                    $account = login_account();
                    redirect($account['role'] === 'admin' ? ADMIN_TOTP_PATH : '/profil');
                } catch (HttpError $error) {
                    if ($error->status !== 422) {
                        throw $error;
                    }
                    $data['username'] = substr(form_value('username'), 0, 24);
                    $data['errorMessage'] = $error->getMessage();
                    render('auth', $context + $data, 422);
                    return;
                }
            }
            render('auth', $context + $data);
            return;
        case '/uye-ol':
            allow_methods('GET', 'POST');
            if ($user) {
                redirect('/profil');
            }
            if ($settings['registration_open'] !== '1') {
                abort_request(403, 'Yeni üyelikler şu an kapalı.');
            }
            $data = [
                'title' => 'Üye Ol',
                'register' => true,
                'avatars' => avatar_choices(),
                'username' => '',
                'avatarId' => 'random',
                'errorMessage' => '',
                'authImage' => media_path($settings['auth_image']),
            ];
            if (is_post()) {
                try {
                    register_account();
                    flash('Topluluğa hoş geldin!');
                    redirect('/profil');
                } catch (HttpError $error) {
                    if ($error->status !== 422) {
                        throw $error;
                    }
                    $data['username'] = substr(form_value('username'), 0, 24);
                    $data['avatarId'] = form_value('avatar_id') ?: 'random';
                    $data['errorMessage'] = $error->getMessage();
                    render('auth', $context + $data, 422);
                    return;
                }
            }
            render('auth', $context + $data);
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
             WHERE c.kind = 'page' AND c.slug = ? AND c.visible = 1",
            [$matches[1]]
        )->fetch();
        if ($item) {
            render('page', $context + ['title' => $item['title'], 'item' => $item]);
            return;
        }
    }

    abort_request(404, 'Sayfa bulunamadı.');
}
