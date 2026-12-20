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
    const makeMessage = data => {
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
