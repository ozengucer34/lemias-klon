<?php
$chatOpen = $settings['chat_enabled'] === '1';
$announcementsOpen = $settings['show_home_announcements'] === '1';
$showAnnouncements = $announcementsOpen && (query_value('panel') === 'duyurular' || !$chatOpen);
$chatRows = $chatOpen ? portal_activity() : [];
?>
<aside class="portal-chat" id="sohbet" aria-label="Topluluk sohbeti" data-chat-enabled="<?= $chatOpen ? '1' : '0' ?>">
    <header class="portal-chat-header">
        <nav class="portal-chat-tabs" aria-label="Sohbet paneli">
            <a href="?panel=sohbet#sohbet" data-panel="chat"<?= !$showAnnouncements ? ' aria-current="true"' : '' ?>>Sohbet</a>
            <?php if ($announcementsOpen): ?><a href="?panel=duyurular#sohbet" data-panel="announcements"<?= $showAnnouncements ? ' aria-current="true"' : '' ?>>Duyurular</a><?php endif ?>
        </nav>
        <button type="button" class="portal-icon-button portal-close" data-close-drawers aria-label="Sohbeti kapat"><?= portal_icon('x') ?></button>
        <?php if ($holiday): ?><img class="portal-chat-garland" src="/assets/portal/noel-dal.webp" alt="" aria-hidden="true"><?php endif ?>
    </header>
    <div class="portal-chat-feed" data-chat-panel="chat"<?= $showAnnouncements ? ' hidden' : '' ?>>
        <p class="portal-chat-empty" data-chat-empty<?= $chatRows ? ' hidden' : '' ?>><?= $chatOpen ? 'Sohbette henüz mesaj yok.' : 'Sohbet şu an kapalı.' ?></p>
        <ul class="portal-chat-list" data-chat-list>
            <?php foreach ($chatRows as $message): ?>
                <?php if ($message['type'] === 'event'): ?>
                    <li class="portal-activity-item">
                        <a href="<?= h($message['url']) ?>" class="portal-activity-card">
                            <span class="portal-activity-image"><?php if ($message['image']): ?><img src="<?= h($message['image']) ?>" alt="" width="72" height="46"><?php else: ?><?= portal_icon('gift') ?><?php endif ?></span>
                            <span class="portal-activity-copy"><small><?= h($message['label']) ?></small><strong><?= h($message['title']) ?></strong></span>
                            <span aria-hidden="true">›</span>
                        </a>
                    </li>
                    <?php continue ?>
                <?php endif ?>
                <li class="portal-message">
                    <span class="portal-message-avatar<?= avatar_class($message['avatar']) ?> avatar">
                        <?php if ($message['avatar']): ?><img src="<?= h($message['avatar']) ?>" alt="" width="30" height="30"><?php else: ?><?= h(mb_substr($message['name'], 0, 1)) ?><?php endif ?>
                    </span>
                    <div class="portal-message-copy">
                        <strong class="portal-message-name tone-<?= h($message['tone']) ?><?= $message['role'] === 'admin' ? ' moderator' : '' ?>"><?= h($message['name']) ?></strong>
                        <p><?= h($message['message']) ?></p>
                    </div>
                </li>
            <?php endforeach ?>
        </ul>
    </div>
    <?php if ($announcementsOpen): ?>
        <div class="portal-chat-feed portal-announcement-feed" data-chat-panel="announcements"<?= !$showAnnouncements ? ' hidden' : '' ?>>
            <?php $news = array_slice(enabled_content('announcement'), 0, 8) ?>
            <?php foreach ($news as $item): ?>
                <article><h3><?= h($item['title']) ?></h3><p><?= h($item['body']) ?></p></article>
            <?php endforeach ?>
            <?php if (!$news): ?><p class="portal-chat-empty">Henüz duyuru yok.</p><?php endif ?>
            <a class="portal-link" href="/duyurular">Tüm duyurular</a>
        </div>
    <?php endif ?>
    <div class="portal-chat-code">
        <p>Yayında veya duyurularda paylaşılan kodu girerek puan kazan.</p>
        <?php require ROOT . '/views/portal-code.php' ?>
    </div>
    <div class="portal-chat-compose">
        <?php if ($user && $chatOpen): ?>
            <form action="/sohbet" method="post">
                <?= csrf_input() ?>
                <input name="message" maxlength="280" placeholder="Mesaj yaz…" aria-label="Sohbet mesajı" required data-chat-input>
                <button type="submit" class="portal-button portal-button-gold portal-code-submit" aria-label="Mesaj gönder"><?= portal_icon('send') ?></button>
            </form>
        <?php elseif ($chatOpen): ?>
            <a class="portal-chat-login" href="/giris"><span>Sohbete katılmak için giriş yap…</span><span class="portal-button portal-button-gold portal-code-submit"><?= portal_icon('send') ?></span></a>
        <?php endif ?>
    </div>
</aside>
