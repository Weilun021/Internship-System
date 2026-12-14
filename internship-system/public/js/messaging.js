/* Module owner: Leow Wei Lun. Module: M3 Applications and Placements. */
(() => {
    const panel = document.querySelector('[data-messaging]');
    if (!panel) return;
    const find = selector => panel.querySelector(selector);
    const toggle = find('.messaging-toggle');
    const content = find('.messaging-content');
    const listView = find('.messaging-list-view');
    const threadView = find('.messaging-thread');
    const conversations = find('[data-conversations]');
    const compose = find('.messaging-compose');
    const feedback = find('.messaging-feedback');
    const more = find('[data-more-conversations]');
    const older = find('[data-older-messages]');
    const log = find('[data-thread-messages]');
    const drafts = new Map();
    let current = null;
    let firstMessage = null;
    let page = 1;
    let listVersion = 0;
    let threadVersion = 0;

    const updateUnread = value => {
        if (!Number.isSafeInteger(value) || value < 0) return;
        document.dispatchEvent(new CustomEvent('portal:unread', { detail: { unreadMessages: value } }));
    };
    const acknowledge = async data => {
        if (!data.readThrough || !data.readUrl || content.hidden || document.hidden || current?.id !== data.id) return;
        const body = new FormData();
        body.set('_token', compose.elements._token.value);
        body.set('through', String(data.readThrough));
        try {
            const result = await request(data.readUrl, { method: 'POST', body });
            updateUnread(result.unreadMessages);
        } catch {
            // Leave unread markers intact if acknowledgement could not be confirmed.
        }
    };

    const report = (message, error = false) => {
        feedback.textContent = message;
        feedback.hidden = !message;
        feedback.classList.toggle('is-error', error);
    };
    const failure = (error, fallback) => ['TypeError', 'AbortError'].includes(error.name) ? fallback : error.message || fallback;
    const request = async (url, options = {}) => {
        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 10000);
        try {
            const response = await fetch(url, {
                ...options, credentials: 'same-origin', signal: controller.signal,
                headers: { Accept: 'application/json', ...options.headers },
            });
            let data;
            try { data = await response.json(); }
            catch { throw new Error('Your session may have expired. Reload this page and sign in again.'); }
            if (!response.ok) {
                const errors = Object.values(data.errors || {}).flat();
                throw new Error(errors.join(' ') || (response.status === 403
                    ? 'You do not have access to this conversation.' : 'Messaging is unavailable. Please try again.'));
            }
            return data;
        } finally { clearTimeout(timeout); }
    };
    const avatar = person => {
        const element = document.createElement('span');
        element.className = 'chat-avatar';
        element.setAttribute('aria-hidden', 'true');
        element.textContent = person.initial;
        if (person.photo) {
            const photo = document.createElement('img');
            photo.alt = '';
            photo.src = person.photo;
            photo.loading = 'lazy';
            photo.addEventListener('error', () => photo.remove(), { once: true });
            element.append(photo);
        }
        return element;
    };
    const date = value => new Intl.DateTimeFormat('en-GB', {
        timeZone: 'Asia/Kuala_Lumpur', day: '2-digit', month: 'short', year: 'numeric',
        hour: 'numeric', minute: '2-digit',
    }).format(new Date(value));
    const conversationDate = value => {
        const stamp = new Date(value);
        if (!value || Number.isNaN(stamp.getTime())) return '';
        return new Intl.DateTimeFormat('en-GB', {
            timeZone: 'Asia/Kuala_Lumpur', month: 'short', day: '2-digit', year: 'numeric',
        }).format(stamp);
    };
    const messageElement = message => {
        const row = document.createElement('article');
        row.className = `messaging-message${message.mine ? ' is-mine' : ''}`;
        row.append(avatar(message.sender));
        const bubble = document.createElement('div');
        const name = document.createElement('strong');
        name.textContent = message.sender.name;
        const body = document.createElement('p');
        body.textContent = message.body;
        const time = document.createElement('time');
        time.dateTime = message.sentAt;
        time.textContent = date(message.sentAt);
        bubble.append(name, body, time);
        row.append(bubble);
        return row;
    };
    const renderMessages = (data, prepend = false) => {
        const fragment = document.createDocumentFragment();
        data.messages.forEach(message => fragment.append(messageElement(message)));
        if (prepend) log.prepend(fragment);
        else log.replaceChildren(fragment);
        if (data.messages.length) firstMessage = data.messages[0].id;
        older.hidden = !data.hasOlder;
        compose.hidden = !data.canSend;
        if (!data.canSend) report('This conversation is read-only because the application or cohort is closed.');
        if (!prepend) find('.messaging-log').scrollTop = find('.messaging-log').scrollHeight;
    };
    const loadThread = async (thread, before = null, focus = false) => {
        const version = ++threadVersion;
        report('Loading messages…');
        try {
            const url = new URL(thread.endpoint, location.origin);
            if (before) url.searchParams.set('before', before);
            const data = await request(url);
            if (version !== threadVersion || current?.id !== thread.id) return;
            report('');
            renderMessages(data, before !== null);
            compose.action = data.sendUrl;
            if (focus && data.canSend) compose.elements.body.focus();
            if (before === null) await acknowledge(data);
        } catch (error) {
            if (version === threadVersion) report(failure(error, 'Messages could not be loaded. Check your connection, then close and reopen messaging.'), true);
        }
    };
    const openThread = thread => {
        listVersion += 1;
        if (current) drafts.set(current.id, compose.elements.body.value);
        current = thread;
        firstMessage = null;
        listView.hidden = true;
        threadView.hidden = false;
        compose.hidden = true;
        log.replaceChildren();
        older.hidden = true;
        compose.elements.body.value = drafts.get(thread.id) || '';
        find('[data-thread-title]').textContent = thread.label;
        find('[data-thread-position]').textContent = thread.position;
        find('[data-thread-application]').href = thread.url;
        loadThread(thread, null, true);
    };
    const loadList = async (append = false) => {
        const version = ++listVersion;
        report('Loading conversations…');
        more.disabled = true;
        try {
            const url = new URL(panel.dataset.listUrl, location.origin);
            url.searchParams.set('q', find('.messaging-search').elements.q.value);
            url.searchParams.set('page', page);
            const data = await request(url);
            if (version !== listVersion) return;
            updateUnread(data.unreadCount);
            if (!append) conversations.replaceChildren();
            for (const thread of data.conversations) {
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'messaging-conversation';
                button.classList.toggle('is-unread', thread.unreadCount > 0);
                button.append(avatar(thread));
                const text = document.createElement('span');
                text.className = 'messaging-conversation-summary';
                const heading = document.createElement('span');
                heading.className = 'messaging-conversation-heading';
                const name = document.createElement('strong');
                name.textContent = thread.label;
                const time = document.createElement('time');
                const stamp = thread.updatedAt || thread.createdAt;
                time.textContent = conversationDate(stamp);
                if (stamp) {
                    time.dateTime = stamp;
                    time.title = `${thread.updatedAt ? 'Last message' : 'Application submitted'}: ${date(stamp)} (Malaysia)`;
                }
                heading.append(name, time);
                if (thread.unreadCount > 0) {
                    const unread = document.createElement('span');
                    unread.className = 'notification-count';
                    unread.textContent = String(thread.unreadCount);
                    unread.setAttribute('aria-label', `${thread.unreadCount} unread messages`);
                    heading.append(unread);
                }
                const preview = document.createElement('small');
                preview.textContent = `${thread.position} · ${thread.lastFromMe ? 'You: ' : ''}${thread.preview}`;
                preview.title = preview.textContent;
                text.append(heading, preview);
                button.append(text);
                button.addEventListener('click', () => openThread(thread));
                conversations.append(button);
            }
            more.hidden = !data.hasMore;
            const searching = find('.messaging-search').elements.q.value.trim();
            report(conversations.children.length ? '' : searching ? 'No conversations match your search.' : 'No conversations yet. Open an application to start a message.');
        } catch (error) {
            if (version === listVersion) {
                if (append) page = Math.max(1, page - 1);
                report(failure(error, 'Conversations could not be loaded. Check your connection and search again to retry.'), true);
            }
        } finally { if (version === listVersion) more.disabled = false; }
    };
    const setExpanded = expanded => {
        if (!expanded) {
            threadVersion += 1;
            listVersion += 1;
        }
        content.hidden = !expanded;
        toggle.setAttribute('aria-expanded', String(expanded));
        panel.classList.toggle('is-expanded', expanded);
        const collapse = find('[data-message-collapse]');
        collapse.setAttribute('aria-expanded', String(expanded));
        collapse.setAttribute('aria-label', expanded ? 'Collapse messaging' : 'Expand messaging');
        find('[data-messaging-chevron]').textContent = expanded ? '⌄' : '⌃';
        panel.closest('.dashboard-main').classList.toggle('has-messaging-open', expanded);
    };
    toggle.addEventListener('click', () => {
        setExpanded(content.hidden);
        if (!content.hidden) {
            if (current) loadThread(current);
            else { page = 1; loadList(); }
        }
    });
    find('[data-message-collapse]').addEventListener('click', () => toggle.click());
    document.addEventListener('click', event => {
        if (!content.hidden && !panel.contains(event.target) && !event.target.closest?.('[data-open-conversation]')) {
            setExpanded(false);
        }
    });
    document.querySelectorAll('[data-open-conversation]').forEach(link => {
        link.addEventListener('click', event => {
            event.preventDefault();
            setExpanded(true);
            openThread({ id: Number(link.dataset.messageId), endpoint: link.dataset.messageEndpoint,
                label: link.dataset.messageLabel, position: link.dataset.messagePosition, url: link.dataset.messageUrl });
        });
    });
    panel.addEventListener('keydown', event => {
        if (event.key === 'Escape' && !content.hidden) { toggle.click(); toggle.focus(); }
    });
    find('.messaging-search').addEventListener('submit', event => { event.preventDefault(); page = 1; loadList(); });
    more.addEventListener('click', () => { page += 1; loadList(true); });
    older.addEventListener('click', () => { if (current && firstMessage) loadThread(current, firstMessage); });
    find('[data-message-back]').addEventListener('click', () => {
        if (current) drafts.set(current.id, compose.elements.body.value);
        current = null;
        threadVersion += 1;
        threadView.hidden = true;
        listView.hidden = false;
        page = 1;
        loadList();
        find('#messaging-search').focus();
    });
    compose.elements.body.addEventListener('keydown', event => {
        if (event.key === 'Enter' && !event.shiftKey && !event.ctrlKey && !event.altKey
            && !event.metaKey && !event.isComposing && event.keyCode !== 229) {
            event.preventDefault();
            compose.requestSubmit();
        }
    });
    compose.addEventListener('submit', async event => {
        event.preventDefault();
        const send = compose.querySelector('button[type="submit"], button:not([type])');
        if (!current || send.disabled || !compose.reportValidity()) return;
        const thread = current;
        threadVersion += 1;
        send.disabled = true;
        try {
            const data = await request(compose.action, { method: 'POST', body: new FormData(compose) });
            drafts.delete(thread.id);
            if (current?.id === thread.id) {
                compose.elements.body.value = '';
                renderMessages(data);
                report('');
                await acknowledge(data);
            }
        } catch (error) {
            report(error.name === 'AbortError'
                ? 'Sending timed out. Close and reopen messaging to check whether your message arrived before trying again.'
                : failure(error, 'Sending failed. Check your connection, then close and reopen messaging before trying again.'), true);
        } finally { send.disabled = false; }
    });
    panel.hidden = false;
})();
