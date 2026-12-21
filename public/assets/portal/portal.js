(() => {
    'use strict';
    const body = document.body;
    const navButton = document.querySelector('[data-open-nav]');
    const chatButton = document.querySelector('[data-open-chat]');
    const search = document.querySelector('#portal-search-input');

    function drawer(name = '') {
        body.dataset.drawer = name;
        navButton?.setAttribute('aria-expanded', String(name === 'nav'));
        chatButton?.setAttribute('aria-expanded', String(name === 'chat'));
    }

    navButton?.addEventListener('click', () => drawer('nav'));
    chatButton?.addEventListener('click', () => drawer('chat'));
    document.querySelectorAll('[data-close-drawers]').forEach(button => button.addEventListener('click', () => drawer()));
    document.querySelector('[data-collapse-nav]')?.addEventListener('click', event => {
        const collapsed = body.toggleAttribute('data-mini-nav');
        event.currentTarget.setAttribute('aria-pressed', String(collapsed));
        event.currentTarget.setAttribute('aria-label', collapsed ? 'Menüyü genişlet' : 'Menüyü daralt');
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && body.dataset.drawer) {
            const trigger = body.dataset.drawer === 'chat' ? chatButton : navButton;
            drawer();
            trigger?.focus();
        }
        if (event.key === '/' && !event.altKey && !event.ctrlKey && !event.metaKey
            && !event.target.matches('input, textarea, select, [contenteditable]') && search) {
            event.preventDefault();
            search.focus();
        }
    });

    const dialog = document.querySelector('[data-auth-dialog]');
    if (dialog) {
        const close = dialog.querySelector('[data-auth-close]');
        (dialog.querySelector('input[name="username"]') || close).focus();
        dialog.addEventListener('keydown', event => {
            if (event.key === 'Escape') window.location.assign(close.href);
            if (event.key !== 'Tab') return;
            const focusable = [...dialog.querySelectorAll('a[href], button, input, select')]
                .filter(control => !control.disabled && control.getClientRects().length);
            const first = focusable[0];
            const last = focusable.at(-1);
            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        });
    }
    document.querySelectorAll('[data-password-toggle]').forEach(button => button.addEventListener('click', () => {
        const input = document.getElementById(button.getAttribute('aria-controls'));
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        button.setAttribute('aria-pressed', String(show));
        button.setAttribute('aria-label', show ? 'Şifreyi gizle' : 'Şifreyi göster');
    }));
    document.querySelectorAll('form[data-confirm]').forEach(form => form.addEventListener('submit', event => {
        if (!window.confirm(form.dataset.confirm)) event.preventDefault();
    }));

    const replayStake = document.querySelector('[data-replay-stake]');
    if (replayStake) {
        const amount = document.querySelector('[data-replay-amount]');
        const output = document.querySelector('[data-replay-multiplier]');
        const multiplier = new Intl.NumberFormat('tr-TR', {maximumFractionDigits: 2});
        const display = () => {
            output.textContent = replayStake.valueAsNumber > 0 && amount.valueAsNumber > 0
                ? multiplier.format(amount.valueAsNumber / replayStake.valueAsNumber) + 'x' : '-';
        };
        replayStake.addEventListener('input', display);
        amount.addEventListener('input', display);
    }

    document.querySelectorAll('[data-telegram-form]').forEach(form => {
        const start = form.querySelector('button');
        const normal = form.closest('[data-telegram-default]');
        const waiting = normal.parentElement.querySelector('[data-telegram-wait]');
        const error = form.querySelector('[data-telegram-error]');
        const link = waiting.querySelector('[data-telegram-link]');
        let run = 0;
        const leave = (message = '') => {
            run++;
            waiting.hidden = true;
            normal.hidden = false;
            start.disabled = false;
            error.textContent = message;
            error.hidden = !message;
            start.focus();
        };
        waiting.querySelector('[data-telegram-back]').addEventListener('click', () => leave());
        form.addEventListener('submit', async event => {
            event.preventDefault();
            const data = new FormData(form);
            if (data.get('purpose') === 'register') {
                if (!document.querySelector('[data-auth-adult]')?.checked) {
                    leave('Kayıt için yaş koşulunu onayla.');
                    return;
                }
                data.set('adult', '1');
            }
            start.disabled = true;
            error.hidden = true;
            const active = ++run;
            try {
                const response = await fetch(form.action, {method: 'POST', body: new URLSearchParams(data)});
                if (!response.ok) {
                    leave(response.status === 503 ? 'Telegram girişi henüz hazır değil.' : 'Telegram isteği başlatılamadı.');
                    return;
                }
                const challenge = await response.json();
                if (!/^https:\/\/t\.me\/[A-Za-z0-9_]+\?start=[a-f0-9]{48}$/.test(challenge.url)) {
                    leave('Telegram bağlantısı geçersiz.');
                    return;
                }
                link.href = challenge.url;
                waiting.querySelector('[data-telegram-code]').textContent = challenge.code;
                normal.hidden = true;
                waiting.hidden = false;
                link.focus();
                const until = Date.now() + challenge.seconds * 1000;
                const poll = async () => {
                    if (run !== active) return;
                    if (Date.now() >= until) return leave('Telegram isteğinin süresi doldu.');
                    try {
                        if (!document.hidden) {
                            const reply = await fetch('/telegram/durum', {
                                method: 'POST', body: new URLSearchParams({csrf: data.get('csrf')}),
                            });
                            if (reply.ok) {
                                const result = await reply.json();
                                if (run !== active) return;
                                if (result.status === 'approved' && ['/profil', '/profil#parola'].includes(result.url)) {
                                    window.location.assign(result.url);
                                    return;
                                }
                                if (result.status === 'choose_account' && result.url === '/telegram/hesap') {
                                    window.location.assign('/telegram/hesap');
                                    return;
                                }
                                if (result.status !== 'waiting') {
                                    const message = result.status === 'unlinked'
                                        ? 'Telegram hesabı bağlanamadı. Bu hesapla kayıt olabilir veya profilinden bağlayabilirsin.'
                                        : 'Telegram isteği sona erdi.';
                                    leave(message);
                                    return;
                                }
                            }
                        }
                    } catch {
                        // Retry within the original challenge lifetime.
                    }
                    window.setTimeout(poll, 2200);
                };
                window.setTimeout(poll, 1500);
            } catch {
                leave('Telegram bağlantısı kurulamadı.');
            }
        });
    });

    const carousel = document.querySelector('[data-slideshow]');
    if (carousel) {
        const slides = [...carousel.querySelectorAll('[data-slide]')];
        const tabs = [...carousel.querySelectorAll('[data-slide-link]')];
        let current = Math.max(0, slides.findIndex(slide => !slide.hidden));
        let advanced = false;
        const show = index => {
            current = index;
            slides.forEach((slide, i) => { slide.hidden = i !== index; });
            tabs.forEach((tab, i) => {
                if (i === index) tab.setAttribute('aria-current', 'true');
                else tab.removeAttribute('aria-current');
            });
        };
        tabs.forEach((tab, index) => tab.addEventListener('click', event => {
            event.preventDefault();
            advanced = true;
            show(index);
        }));
        if (slides.length > 1 && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            window.setInterval(() => {
                if (!advanced && !document.hidden && !carousel.matches(':hover, :focus-within')) {
                    show((current + 1) % slides.length);
                }
            }, 9000);
        }
    }

    const chat = document.querySelector('.portal-chat');
    if (!chat) return;
    const panelButtons = [...chat.querySelectorAll('[data-panel]')];
    const panels = [...chat.querySelectorAll('[data-chat-panel]')];
    panelButtons.forEach(button => button.addEventListener('click', event => {
        event.preventDefault();
        panelButtons.forEach(link => {
            if (link === button) link.setAttribute('aria-current', 'true');
            else link.removeAttribute('aria-current');
        });
        panels.forEach(panel => { panel.hidden = panel.dataset.chatPanel !== button.dataset.panel; });
    }));

    if (chat.dataset.chatEnabled !== '1') return;
    const feed = chat.querySelector('[data-chat-panel="chat"]');
    const list = chat.querySelector('[data-chat-list]');
    const empty = chat.querySelector('[data-chat-empty]');
    let previous = '';
    let fetching = false;
    const makeEvent = data => {
        const row = document.createElement('li');
        row.className = 'portal-activity-item';
        const card = document.createElement('a');
        card.className = 'portal-activity-card';
        if (/^\/etkinlik\/(raffle|ticket|duel|tournament)\/[a-z0-9-]+$/.test(data.url)) card.href = data.url;
        const art = document.createElement('span');
        art.className = 'portal-activity-image';
        if (/^\/(?:assets\/(?:[a-z0-9-]+\/)*[a-z0-9-]+|medya\/u-[a-f0-9]{32})\.webp$/.test(data.image || '')) {
            const img = document.createElement('img');
            img.src = data.image;
            img.alt = '';
            art.append(img);
        }
        const copy = document.createElement('span');
        copy.className = 'portal-activity-copy';
        const label = document.createElement('small');
        label.textContent = data.label;
        const title = document.createElement('strong');
        title.textContent = data.title;
        copy.append(label, title);
        const arrow = document.createElement('span');
        arrow.setAttribute('aria-hidden', 'true');
        arrow.textContent = '›';
        card.append(art, copy, arrow);
        row.append(card);
        return row;
    };
    const makeMessage = data => {
        if (data.type === 'event') return makeEvent(data);
        const row = document.createElement('li');
        row.className = 'portal-message';
        const portrait = document.createElement('span');
        portrait.className = 'portal-message-avatar avatar';
        const source = data.avatar || '';
        const stock = source.match(/^\/assets\/avatars\/([0-9]{2})\.webp$/);
        if (stock || /^\/medya\/u-[a-f0-9]{32}\.webp$/.test(source)) {
            if (stock) portrait.classList.add('avatar-' + stock[1]);
            const img = document.createElement('img');
            img.src = source;
            img.alt = '';
            img.width = 30;
            img.height = 30;
            portrait.append(img);
        } else {
            portrait.textContent = String(data.name || '').slice(0, 1);
        }
        const text = document.createElement('div');
        text.className = 'portal-message-copy';
        const author = document.createElement('strong');
        author.className = 'portal-message-name tone-' + (Number(data.tone) % 5);
        if (data.role === 'admin') author.classList.add('moderator');
        author.textContent = data.name;
        const message = document.createElement('p');
        message.textContent = data.message;
        text.append(author, message);
        row.append(portrait, text);
        return row;
    };
    const refresh = async () => {
        if (fetching || document.hidden || feed.hidden || chat.offsetWidth === 0) return;
        fetching = true;
        try {
            const response = await fetch('/sohbet/mesajlar', {credentials: 'same-origin'});
            if (!response.ok) return;
            const messages = await response.json();
            if (!Array.isArray(messages)) return;
            const revision = JSON.stringify(messages);
            if (previous === revision) return;
            previous = revision;
            const atEnd = feed.scrollHeight - feed.scrollTop - feed.clientHeight < 28;
            list.replaceChildren(...messages.map(makeMessage));
            empty.hidden = messages.length > 0;
            if (atEnd) feed.scrollTop = feed.scrollHeight;
        } catch {
            // Keep the last complete feed until connection is available again.
        } finally {
            fetching = false;
        }
    };
    if (feed) feed.scrollTop = feed.scrollHeight;
    window.setInterval(refresh, 15000);
})();
