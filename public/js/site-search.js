/**
 * Suggestions for every [data-site-search] form.
 * Type to see matches, use the arrow keys and Enter to open one, or Enter alone for the results page.
 * "/" moves to the search box from anywhere on the page.
 */
(function () {
    const MIN_LENGTH = 2;
    const DELAY = 220;
    let instances = 0;

    function element(tag, className, text) {
        const node = document.createElement(tag);
        if (className) { node.className = className; }
        if (text) { node.textContent = text; }
        return node;
    }

    function highlighted(text, query) {
        const node = element('div', 'text-truncate fw-medium');
        const words = query.split(/\s+/).filter(Boolean).map(function (word) { return word.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'); });

        text.split(new RegExp('(' + words.join('|') + ')', 'gi')).forEach(function (part, index) {
            node.append(index % 2 ? element('mark', 'p-0', part) : document.createTextNode(part));
        });
        return node;
    }

    function setUp(form) {
        const input = form.querySelector('input[type=search]');
        const menu = form.querySelector('.site-search-menu');
        const id = 'site-search-' + (++instances);
        let timer = null;
        let request = null;
        let active = -1;

        menu.id = id;
        input.setAttribute('aria-controls', id);

        function options() { return Array.from(menu.querySelectorAll('[role=option]')); }

        function close() {
            menu.classList.remove('show');
            input.setAttribute('aria-expanded', 'false');
            input.removeAttribute('aria-activedescendant');
            active = -1;
        }

        function open() {
            menu.classList.add('show');
            input.setAttribute('aria-expanded', 'true');
        }

        function cancel() {
            clearTimeout(timer);
            if (request) { request.abort(); request = null; }
        }

        function activate(index) {
            const items = options();
            if (!items.length) { return; }
            active = (index + items.length) % items.length;
            items.forEach(function (item, position) {
                item.classList.toggle('active', position === active);
                item.setAttribute('aria-selected', String(position === active));
            });
            input.setAttribute('aria-activedescendant', items[active].id);
            items[active].scrollIntoView({ block: 'nearest' });
        }

        function option(url) {
            const link = element('a', 'dropdown-item');
            link.href = url;
            link.id = id + '-' + options().length;
            link.setAttribute('role', 'option');
            link.setAttribute('aria-selected', 'false');
            link.tabIndex = -1;
            menu.append(link);
            return link;
        }

        function render(groups, query) {
            menu.replaceChildren();
            active = -1;

            groups.forEach(function (group) {
                menu.append(element('h6', 'dropdown-header', group.label));
                group.items.forEach(function (item) {
                    const link = option(item.url);
                    const picture = element('span', 'avatar avatar-sm me-2 flex-shrink-0');
                    const text = element('div', 'text-truncate');

                    if (item.image) {
                        const image = element('img');
                        image.src = item.image;
                        image.alt = '';
                        image.style.cssText = 'width:100%;height:100%;object-fit:contain';
                        picture.append(image);
                    } else {
                        picture.append(element('i', 'bx ' + item.icon));
                    }

                    text.append(highlighted(item.title, query), element('div', 'small text-secondary text-truncate', item.subtitle));
                    link.append(picture, text);
                });
            });

            if (groups.length) {
                menu.append(element('div', 'dropdown-divider'));
                option(form.action + '?q=' + encodeURIComponent(query)).append(element('i', 'bx bx-search me-2'), element('span', 'text-truncate', form.dataset.labelAll + ' “' + query + '”'));
            } else {
                menu.append(element('span', 'dropdown-item-text text-secondary', form.dataset.labelEmpty));
            }
            open();
        }

        async function suggest(query) {
            const current = request = new AbortController();

            try {
                const response = await fetch(form.dataset.url + '?q=' + encodeURIComponent(query), { signal: current.signal, headers: { Accept: 'application/json' } });
                if (!response.ok) { throw new Error(response.statusText); }
                render(await response.json(), query);
            } catch (error) {
                if (error.name === 'AbortError') { return; }
                menu.replaceChildren(element('span', 'dropdown-item-text text-danger', form.dataset.labelError));
                open();
            }
        }

        input.addEventListener('input', function () {
            const query = input.value.trim();
            cancel();
            if (query.length < MIN_LENGTH) { close(); return; }
            timer = setTimeout(function () { suggest(query); }, DELAY);
        });

        input.addEventListener('focus', function () {
            if (menu.childElementCount && input.value.trim().length >= MIN_LENGTH) { open(); }
        });

        input.addEventListener('keydown', function (event) {
            const isOpen = menu.classList.contains('show');
            if (event.key === 'Escape') { close(); return; }
            if (!isOpen) { return; }
            if (event.key === 'ArrowDown') { event.preventDefault(); activate(active + 1); }
            if (event.key === 'ArrowUp') { event.preventDefault(); activate(active < 0 ? -1 : active - 1); }
            if (event.key === 'Enter' && active >= 0) { event.preventDefault(); options()[active].click(); }
        });

        form.addEventListener('submit', function (event) {
            cancel();
            if (!input.value.trim()) { event.preventDefault(); input.focus(); }
        });

        document.addEventListener('click', function (event) {
            if (!form.contains(event.target)) { close(); }
        });
    }

    document.querySelectorAll('[data-site-search]').forEach(setUp);

    document.addEventListener('keydown', function (event) {
        if (event.key !== '/' || event.ctrlKey || event.metaKey || event.altKey || event.target.closest('input, textarea, select, [contenteditable]')) { return; }
        const input = Array.from(document.querySelectorAll('[data-site-search] input[type=search]')).find(function (field) { return field.offsetParent !== null; });
        if (input) { event.preventDefault(); input.focus(); }
    });
})();
