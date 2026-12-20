<?php

declare(strict_types=1);

function admin_route(string $path, array $context): void
{
    $actor = $context['user'];
    $context['admin'] = true;
    switch ($path) {
        case ADMIN_PATH:
            allow_methods('GET');
            $counts = [
                'Üyeler' => (int) db()->query("SELECT count(*) FROM users WHERE role = 'member'")->fetchColumn(),
                'Yayıncılar' => (int) db()->query("SELECT count(*) FROM content WHERE kind = 'streamer' AND visible = 1")->fetchColumn(),
                'Aktif avatarlar' => (int) db()->query('SELECT count(*) FROM avatars WHERE visible = 1')->fetchColumn(),
            ];
            render('admin-home', $context + ['title' => 'Yönetim Paneli', 'counts' => $counts]);
            return;
        case ADMIN_PATH . '/ayarlar':
            allow_methods('GET', 'POST');
            if (is_post()) {
                save_settings($actor);
                flash('Site ayarları güncellendi.');
                redirect($path);
            }
            render('admin-settings', $context + ['title' => 'Site ayarları', 'fields' => setting_fields(), 'media' => admin_media()]);
            return;
        case ADMIN_PATH . '/icerik':
            allow_methods('GET', 'POST');
            $kinds = content_kinds();
            $kind = query_value('tip') ?: 'streamer';
            if (!isset($kinds[$kind])) {
                abort_request(404, 'İçerik türü bulunamadı.');
            }
            $base = ADMIN_PATH . '/icerik?tip=' . $kind;
            $id = query_value('id') !== '' ? positive_id(query_value('id')) : null;
            if (is_post()) {
                if ($id !== null && form_value('operation') === 'delete') {
                    delete_content($kind, $id, $actor);
                    flash('İçerik silindi.');
                    redirect($base);
                }
                save_content($kind, $id, $actor);
                flash('İçerik kaydedildi.');
                redirect($base);
            }
            $items = query('SELECT * FROM content WHERE kind = ? AND deleted_at IS NULL ORDER BY sort_order, id', [$kind])->fetchAll();
            $item = $id === null ? null : query('SELECT * FROM content WHERE kind = ? AND id = ? AND deleted_at IS NULL', [$kind, $id])->fetch();
            if ($item === false) {
                abort_request(404, 'İçerik bulunamadı.');
            }
            render('admin-content', $context + compact('items', 'item', 'kinds', 'kind', 'base') + [
                'title' => $kinds[$kind], 'media' => admin_media(),
            ]);
            return;
        case ADMIN_PATH . '/avatarlar':
            allow_methods('GET', 'POST');
            $id = query_value('id') !== '' ? positive_id(query_value('id')) : null;
            if (is_post()) {
                save_avatar($id, $actor);
                flash('Avatar kaydedildi.');
                redirect($path);
            }
            $items = query(
                'SELECT a.*, m.path AS image FROM avatars a JOIN media m ON m.id = a.media_id ORDER BY sort_order, a.id'
            )->fetchAll();
            $item = $id === null ? null : query('SELECT * FROM avatars WHERE id = ?', [$id])->fetch();
            if ($item === false) {
                abort_request(404, 'Avatar bulunamadı.');
            }
            render('admin-avatars', $context + ['title' => 'Avatarlar', 'items' => $items, 'item' => $item, 'media' => admin_media()]);
            return;
        case ADMIN_PATH . '/medya':
            allow_methods('GET', 'POST');
            if (is_post()) {
                rate_limit('media_upload', (string) $actor['id'], 300, 30);
                upload_image($actor);
                flash('Görsel medya kitaplığına eklendi.');
                redirect($path);
            }
            render('admin-media', $context + ['title' => 'Medya kitaplığı', 'media' => admin_media()]);
            return;
        case ADMIN_PATH . '/uyeler':
            allow_methods('GET', 'POST');
            if (is_post()) {
                update_member($actor);
                flash('Üye hesabı güncellendi.');
                redirect($path);
            }
            $page = query_value('sayfa') !== '' ? min(100000, positive_id(query_value('sayfa'))) : 1;
            $items = query(
                'SELECT id, username, display_name, role, enabled, vip, created_at FROM users ORDER BY id DESC LIMIT 31 OFFSET ?',
                [($page - 1) * 30]
            )->fetchAll();
            render('admin-members', $context + ['title' => 'Üyeler', 'items' => array_slice($items, 0, 30), 'page' => $page, 'hasMore' => count($items) > 30]);
            return;
        case ADMIN_PATH . '/islemler':
            allow_methods('GET');
            $items = db()->query(
                'SELECT a.*, u.username FROM audit_log a JOIN users u ON u.id = a.user_id ORDER BY a.id DESC LIMIT 100'
            )->fetchAll();
            render('admin-audit', $context + ['title' => 'İşlem geçmişi', 'items' => $items]);
            return;
        case ADMIN_PATH . '/sohbet':
            allow_methods('GET', 'POST');
            if (is_post()) {
                portal_moderate_message($actor);
                flash('Mesaj görünürlüğü güncellendi.');
                redirect($path);
            }
            render('admin-chat', $context + ['title' => 'Sohbet', 'items' => portal_chat_messages(true)]);
            return;
        case ADMIN_PATH . '/kodlar':
            allow_methods('GET', 'POST');
            if (is_post()) {
                portal_save_promo($actor);
                flash('Kod güncellendi.');
                redirect($path);
            }
            $items = db()->query(
                'SELECT c.id, c.label, c.points, c.max_uses, c.active,
                        (SELECT count(*) FROM promo_claims p WHERE p.code_id = c.id) AS claims
                 FROM promo_codes c ORDER BY c.id DESC LIMIT 100'
            )->fetchAll();
            render('admin-promos', $context + ['title' => 'Yayın kodları', 'items' => $items]);
            return;
        case ADMIN_PATH . '/odul-talepleri':
        case ADMIN_PATH . '/bilet-talepleri':
            allow_methods('GET', 'POST');
            $ticket = $path === ADMIN_PATH . '/bilet-talepleri';
            $table = $ticket ? 'ticket_claims' : 'store_orders';
            if (is_post()) {
                resolve_request($actor, $table);
                flash('Talep güncellendi.');
                redirect($path);
            }
            $items = db()->query(
                "SELECT r.*, u.username, c.title AS content_title FROM $table r
                 JOIN users u ON u.id = r.user_id JOIN content c ON c.id = r.content_id
                 ORDER BY r.status <> 'pending', r.id DESC LIMIT 100"
            )->fetchAll();
            render('admin-requests', $context + ['title' => $ticket ? 'Bilet talepleri' : 'Ödül talepleri', 'ticket' => $ticket, 'items' => $items]);
            return;
    }

    abort_request(404, 'Panel sayfası bulunamadı.');
}

function admin_media(): array
{
    return db()->query('SELECT id, path, label FROM media ORDER BY label, id')->fetchAll();
}

function update_member(array $actor): void
{
    $id = positive_id(form_value('id'));
    $operation = form_value('operation');
    if (!in_array($operation, ['disable', 'enable', 'revoke', 'vip-on', 'vip-off'], true)) {
        abort_request(422, 'İşlem geçersiz.');
    }
    transaction(static function () use ($actor, $id, $operation): void {
        $member = query("SELECT enabled, vip FROM users WHERE id = ? AND role = 'member'", [$id])->fetch();
        if (!$member) {
            abort_request(404, 'Üye hesabı bulunamadı.');
        }
        $enabled = match ($operation) {
            'disable' => 0,
            'enable' => 1,
            default => $member['enabled'],
        };
        $vip = match ($operation) { 'vip-on' => 1, 'vip-off' => 0, default => $member['vip'] };
        query('UPDATE users SET enabled = ?, vip = ?, session_version = session_version + 1 WHERE id = ?', [$enabled, $vip, $id]);
        audit($actor['id'], 'member.' . $operation, (string) $id);
    });
}
