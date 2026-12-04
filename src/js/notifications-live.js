// Both audiences use the same authenticated fragment and current session.
(() => {
    const toggle = document.querySelector('[data-notification-toggle], [data-admin-notification-toggle]');
    const popover = document.querySelector('[data-notification-panel], [data-admin-notification-panel]');
    const center = document.querySelector('[data-notification-center-panel]');
    const panels = [popover, center].filter((el) => el && el.dataset.refreshUrl);
    if (!panels.length) return;

    let refreshing = false;
    let acting = false;
    let expired = false;
    let refreshSeq = 0;

    const showStatus = (targetPanel, message) => {
        if (!targetPanel) return;
        let node = targetPanel.querySelector('[data-refresh-status]');
        if (!node) {
            node = document.createElement('p');
            node.dataset.refreshStatus = '';
            node.className = 'notification-refresh-status';
            node.setAttribute('role', 'status');
            targetPanel.prepend(node);
        }
        node.textContent = message;
    };

    const syncUnreadBadge = (unread) => {
        if (!toggle || typeof unread !== 'number' || Number.isNaN(unread)) return;
        let badge = toggle.querySelector('[data-notification-count], .admin-unread-count');
        if (!badge && toggle.hasAttribute('data-admin-notification-toggle')) {
            badge = document.createElement('span');
            badge.className = 'admin-unread-count';
            badge.setAttribute('aria-hidden', 'true');
            toggle.append(badge);
        }
        if (badge) {
            badge.textContent = unread > 99 ? '99+' : String(unread);
            badge.hidden = unread === 0;
        }
        toggle.classList.toggle('has-unread', unread > 0);
        if (toggle.hasAttribute('data-admin-notification-toggle')) {
            toggle.setAttribute('aria-label', `Notifications, ${unread} unread`);
        } else {
            toggle.setAttribute('aria-description', `${unread} unread updates`);
        }
    };

    // Sync initial customer badge from server-rendered unread total so it appears immediately.
    const initialHeading = (popover || center)?.querySelector('[data-unread-total]');
    if (initialHeading) {
        const initialUnread = Number.parseInt(initialHeading.dataset.unreadTotal || '', 10);
        if (!Number.isNaN(initialUnread)) syncUnreadBadge(initialUnread);
    }

    async function refreshPanel(targetPanel, explicit = false, forceReplace = false, seq = refreshSeq) {
        const response = await fetch(targetPanel.dataset.refreshUrl, {
            credentials: 'same-origin',
            cache: 'no-store',
            headers: { Accept: 'application/json' },
            signal: AbortSignal.timeout(12000),
        });
        const data = await response.json();
        if (response.status === 401) expired = true;
        if (!response.ok || !data.success) throw Error(data.message || 'Updates could not refresh.');

        // Drop stale background GET results if a user action started more recently.
        if (seq !== refreshSeq) return;

        // Preserve scroll position when refreshing in-place.
        const prevList = targetPanel.querySelector('.notification-panel__list');
        const prevScrollTop = prevList ? prevList.scrollTop : 0;

        // Avoid interrupting someone tabbing through an open notification unless explicitly triggered.
        if (explicit || forceReplace || !targetPanel.contains(document.activeElement)) {
            targetPanel.innerHTML = data.html;
            const nextList = targetPanel.querySelector('.notification-panel__list');
            if (nextList && prevScrollTop > 0) nextList.scrollTop = prevScrollTop;
        }
        if (typeof data.unread === 'number') syncUnreadBadge(data.unread);
    }

    async function refresh(explicit = false) {
        if (refreshing || acting || expired || document.hidden) return;
        refreshing = true;
        const seq = ++refreshSeq;
        panels.forEach((p) => p.setAttribute('aria-busy', 'true'));
        if (explicit && popover && !popover.hidden) showStatus(popover, 'Checking for updates…');
        try {
            await Promise.all(panels.map((p) => refreshPanel(p, explicit, false, seq)));
        } catch {
            if (seq === refreshSeq) {
                const msg = expired
                    ? 'Your session expired. Sign in again to see new updates.'
                    : 'Couldn’t refresh updates. Close and reopen Notifications to retry. Previously loaded updates are shown below.';
                panels.forEach((p) => {
                    if (!p.hidden) showStatus(p, msg);
                });
            }
        } finally {
            refreshing = false;
            if (!acting) panels.forEach((p) => p.removeAttribute('aria-busy'));
        }
    }

    // Handle Mark read / Mark unread / Mark all read / Mark all unread / Delete in-place.
    document.addEventListener('submit', async (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.matches('[data-notification-action-form]')) return;
        const hostPanel = form.closest('.notification-panel[data-refresh-url]');
        if (!hostPanel) return;

        event.preventDefault();
        if (acting || expired) return;

        acting = true;
        const seq = ++refreshSeq;
        const submitter = event.submitter instanceof HTMLButtonElement ? event.submitter : form.querySelector('button[type="submit"]');
        const formData = new FormData(form);
        if (submitter && submitter.name) formData.set(submitter.name, submitter.value);

        const panelButtons = [...hostPanel.querySelectorAll('button')];
        panelButtons.forEach((btn) => { btn.disabled = true; });
        hostPanel.setAttribute('aria-busy', 'true');

        try {
            const actionUrl = form.getAttribute('action');
            if (!actionUrl) throw Error('Notification action endpoint missing.');
            const response = await fetch(actionUrl, {
                method: 'POST',
                body: formData,
                credentials: 'same-origin',
                headers: { Accept: 'application/json' },
                signal: AbortSignal.timeout(12000),
            });
            const data = await response.json().catch(() => ({ success: false }));
            if (response.status === 401) expired = true;
            if (!response.ok || !data.success) {
                throw Error(data.message || 'Could not update notifications. Please try again.');
            }
            await Promise.all(panels.map((p) => refreshPanel(p, false, true, seq)));
        } catch (error) {
            panelButtons.forEach((btn) => { btn.disabled = false; });
            showStatus(
                hostPanel,
                expired
                    ? 'Your session expired. Sign in again to continue.'
                    : (error instanceof Error && error.message ? error.message : 'Could not update notifications. Please try again.')
            );
        } finally {
            acting = false;
            panels.forEach((p) => p.removeAttribute('aria-busy'));
        }
    }, true);

    if (toggle && popover) {
        toggle.addEventListener('click', () => {
            if (!popover.hidden) refresh(true);
        });
    }
    window.addEventListener('focus', () => refresh());
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) refresh();
    });
    setInterval(() => refresh(), 30000);
})();
