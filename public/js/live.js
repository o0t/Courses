/**
 * Raqeeb live pages: forms and action links work without reloading the page.
 *
 * - A POST form is sent with fetch. The server answers as usual (redirect + flash alert);
 *   the new page is parsed and only the changed parts are swapped in:
 *   the elements named in data-live-target, otherwise the whole .page-body.
 * - If the server sends the user to another page, the browser goes there and the alert is kept.
 * - [data-live-poll="seconds"] regions refresh themselves while the tab is visible.
 * - Add data-no-live to a form or link to keep the normal behaviour.
 */
(function () {
    const PENDING_ALERT_KEY = 'live:pending-alert';
    const parser = new DOMParser();

    function csrfToken() {
        const meta = document.querySelector('meta[name=csrf-token]');
        return meta ? meta.content : '';
    }

    function samePage(url) {
        const target = new URL(url, window.location.href);
        return target.origin === window.location.origin && target.pathname === window.location.pathname;
    }

    function regionsFor(trigger) {
        const explicit = trigger && trigger.closest('[data-live-target]');
        if (explicit) {
            return explicit.dataset.liveTarget.split(',').map(function (selector) { return selector.trim(); });
        }
        return ['.page-body'];
    }

    function runScripts(container) {
        container.querySelectorAll('script:not([type]), script[type="text/javascript"]').forEach(function (old) {
            const script = document.createElement('script');
            Array.from(old.attributes).forEach(function (attribute) { script.setAttribute(attribute.name, attribute.value); });
            script.textContent = old.textContent;
            old.replaceWith(script);
        });
    }

    function swap(newDocument, selectors) {
        selectors.forEach(function (selector) {
            const current = document.querySelector(selector);
            const replacement = newDocument.querySelector(selector);
            if (current && replacement) {
                current.replaceWith(replacement);
                runScripts(replacement);
                document.dispatchEvent(new CustomEvent('live:updated', { detail: { element: replacement } }));
            }
        });
        if (newDocument.title) { document.title = newDocument.title; }

        if (!document.querySelector('.modal.show')) {
            document.querySelectorAll('.modal-backdrop').forEach(function (backdrop) { backdrop.remove(); });
            document.body.classList.remove('modal-open');
            document.body.style.removeProperty('overflow');
            document.body.style.removeProperty('padding-right');
        }
    }

    function flashAlerts(newDocument) {
        return Array.from(newDocument.querySelectorAll('script.flash-alert')).map(function (script) { return script.textContent; });
    }

    function showAlerts(alerts) {
        alerts.forEach(function (json) {
            try {
                const data = JSON.parse(json);
                window.Toast && window.Toast.show(data.message, data.type);
            } catch (error) {}
        });
    }

    function showError(message) {
        if (window.Toast) {
            window.Toast.show(message, 'error');
        } else {
            window.alert(message);
        }
    }

    async function load(url, options, trigger) {
        const busy = trigger ? trigger.querySelectorAll('button[type=submit], button:not([type])') : [];
        busy.forEach(function (button) { button.disabled = true; button.classList.add('btn-loading'); });

        try {
            const response = await fetch(url, Object.assign({ credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-Live': '1' } }, options));
            const type = response.headers.get('content-type') || '';

            if (type.includes('application/json') && response.status !== 419) {
                const body = await response.json();
                if (!response.ok) { throw new Error(body.message || response.statusText); }
                if (body.message && window.Toast) { window.Toast.show(body.message, 'success'); }
                return;
            }

            if (!response.ok && response.status !== 422) {
                throw new Error(response.status === 403 ? (document.documentElement.lang === 'ar' ? 'غير مسموح لك بهذا الإجراء' : 'You are not allowed to do this.')
                    : response.status === 419 ? (document.documentElement.lang === 'ar' ? 'انتهت الجلسة، حدّث الصفحة' : 'Your session expired. Refresh the page.')
                    : response.status === 429 ? (document.documentElement.lang === 'ar' ? 'محاولات كثيرة، انتظر دقيقة ثم حاول مرة أخرى' : 'Too many attempts. Wait a minute and try again.')
                    : (document.documentElement.lang === 'ar' ? 'حدث خطأ، حاول مرة أخرى' : 'Something went wrong. Try again.'));
            }

            const html = await response.text();
            const newDocument = parser.parseFromString(html, 'text/html');
            const alerts = flashAlerts(newDocument);

            if (!samePage(response.url)) {
                window.sessionStorage.setItem(PENDING_ALERT_KEY, JSON.stringify(alerts));
                window.location.assign(response.url);
                return;
            }

            const modal = trigger && trigger.closest('.modal');
            if (modal && window.bootstrap) { window.bootstrap.Modal.getOrCreateInstance(modal).hide(); }

            swap(newDocument, regionsFor(trigger));
            showAlerts(alerts);
            if (trigger && trigger.tagName === 'FORM' && trigger.dataset.liveReset !== undefined) { trigger.reset(); }
        } catch (error) {
            showError(error.message);
        } finally {
            busy.forEach(function (button) { if (button.isConnected) { button.disabled = false; button.classList.remove('btn-loading'); } });
        }
    }

    document.addEventListener('submit', function (event) {
        const form = event.target;
        const method = (form.getAttribute('method') || 'GET').toUpperCase();

        if (event.defaultPrevented || method !== 'POST' || form.hasAttribute('data-no-live') || form.target) { return; }
        if (new URL(form.action, window.location.href).origin !== window.location.origin) { return; }
        if (form.action.includes('/logout')) { return; }

        event.preventDefault();
        if (window.tinymce) { window.tinymce.triggerSave(); }

        load(form.action, { method: 'POST', body: new FormData(form) }, form);
    });

    document.addEventListener('click', function (event) {
        const link = event.target.closest('a[data-live]');
        if (!link || event.defaultPrevented || event.ctrlKey || event.metaKey) { return; }
        event.preventDefault();
        load(link.href, { method: 'GET' }, link);
    });

    function poll(region) {
        const seconds = Math.max(10, Number(region.dataset.livePoll) || 20);

        setInterval(async function () {
            const current = document.getElementById(region.id);
            if (!current || document.hidden) { return; }
            const active = document.activeElement;
            const typing = active && current.contains(active) && /^(TEXTAREA|INPUT|SELECT)$/.test(active.tagName) && active.value;
            const open = current.querySelector('.collapse.show, .dropdown-menu.show');
            if (typing || open) { return; }

            try {
                const response = await fetch(window.location.href, { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-Live': '1' } });
                if (!response.ok || !samePage(response.url)) { return; }
                const newDocument = parser.parseFromString(await response.text(), 'text/html');
                const replacement = newDocument.getElementById(region.id);
                if (replacement && replacement.innerHTML !== current.innerHTML) {
                    current.replaceWith(replacement);
                    document.dispatchEvent(new CustomEvent('live:updated', { detail: { element: replacement } }));
                }
            } catch (error) {}
        }, seconds * 1000);
    }

    document.querySelectorAll('[data-live-poll][id]').forEach(poll);

    const pending = window.sessionStorage.getItem(PENDING_ALERT_KEY);
    if (pending) {
        window.sessionStorage.removeItem(PENDING_ALERT_KEY);
        try { showAlerts(JSON.parse(pending)); } catch (error) {}
    }
})();
