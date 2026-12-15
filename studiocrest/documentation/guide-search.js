/* jshint strict: true, undef: true, unused: true, browser: true */
(function () {
    'use strict';

    var root = document.querySelector('[data-scst-docs]');
    var form, input, clear, results, list, status, toggle, navigation, entries;

    function normalize(value) {
        return value.replace(/\s+/g, ' ').replace(/^\s+|\s+$/g, '');
    }

    function closeContents() {
        toggle.setAttribute('aria-expanded', 'false');
        navigation.setAttribute('data-open', 'false');
    }

    function enhanceContents() {
        var stylesheet = document.getElementById('guide-scrollbar-css');
        var original = Array.prototype.slice.call(navigation.childNodes);
        var originalClass = navigation.getAttribute('class');
        var originalStyle = navigation.getAttribute('style');
        var scrollbar, probe, styled;
        navigation.setAttribute('data-scst-docs-scrollbar', 'native');
        if (typeof window.SimpleBar !== 'function' || !stylesheet || !stylesheet.sheet) { return; }
        // A failed local stylesheet may still expose an unreadable sheet object.
        probe = document.createElement('div');
        probe.className = 'simplebar-wrapper';
        probe.setAttribute('aria-hidden', 'true');
        navigation.appendChild(probe);
        styled = window.getComputedStyle(probe).overflow === 'hidden';
        navigation.removeChild(probe);
        if (!styled) { return; }
        try {
            scrollbar = new window.SimpleBar(navigation, { ariaLabel: 'Guide contents', tabIndex: 0, autoHide: true });
            navigation.setAttribute('data-scst-docs-scrollbar', 'simplebar');
            navigation.removeAttribute('tabindex');
        } catch (error) {
            scrollbar = scrollbar || (window.SimpleBar.instances && window.SimpleBar.instances.get(navigation));
            if (scrollbar && typeof scrollbar.unMount === 'function') {
                try {
                    scrollbar.unMount();
                } catch (cleanupError) {
                    window.console.warn('StudioCrest guide: scrollbar cleanup needs review.', cleanupError);
                }
            }
            while (navigation.firstChild) { navigation.removeChild(navigation.firstChild); }
            original.forEach(function (node) { navigation.appendChild(node); });
            navigation.removeAttribute('data-simplebar');
            if (originalClass === null) { navigation.removeAttribute('class'); } else { navigation.setAttribute('class', originalClass); }
            if (originalStyle === null) { navigation.removeAttribute('style'); } else { navigation.setAttribute('style', originalStyle); }
            navigation.setAttribute('tabindex', '0');
            navigation.setAttribute('data-scst-docs-scrollbar', 'native');
            window.console.warn('StudioCrest guide: custom scrollbar unavailable; native scrolling is active.', error);
        }
    }

    function updateCurrent() {
        var links = root.querySelectorAll('nav a[href^="#"]');
        var hash = window.location.hash;
        var i;
        for (i = 0; i < links.length; i += 1) {
            if (hash && links[i].getAttribute('href') === hash) {
                links[i].setAttribute('aria-current', 'location');
            } else {
                links[i].removeAttribute('aria-current');
            }
        }
    }

    function excerpt(body, words) {
        var lower = body.toLowerCase();
        var first = body.length;
        var i, hit, start, end;
        for (i = 0; i < words.length; i += 1) {
            hit = lower.indexOf(words[i]);
            if (hit >= 0 && hit < first) { first = hit; }
        }
        start = first < body.length ? Math.max(0, first - 48) : 0;
        end = Math.min(body.length, start + 180);
        return (start ? '…' : '') + body.slice(start, end) + (end < body.length ? '…' : '');
    }

    function search() {
        var query = normalize(input.value).toLowerCase();
        var words = query ? query.split(' ') : [];
        var matches = [];
        var i, j, entry, text, found, score, item, link, summary;
        while (list.firstChild) { list.removeChild(list.firstChild); }
        if (!query) {
            results.hidden = true;
            status.textContent = 'Enter words to search the guide.';
            return;
        }
        for (i = 0; i < entries.length; i += 1) {
            entry = entries[i];
            text = (entry.title + ' ' + entry.body).toLowerCase();
            found = true;
            score = 0;
            for (j = 0; j < words.length; j += 1) {
                if (text.indexOf(words[j]) < 0) { found = false; break; }
                if (entry.title.toLowerCase().indexOf(words[j]) >= 0) { score += 1; }
            }
            if (found) { matches.push({ entry: entry, score: score, order: i }); }
        }
        matches.sort(function (a, b) { return b.score - a.score || a.order - b.order; });
        for (i = 0; i < matches.length; i += 1) {
            entry = matches[i].entry;
            item = document.createElement('li');
            link = document.createElement('a');
            link.setAttribute('href', '#' + encodeURIComponent(entry.id));
            link.textContent = entry.title;
            summary = document.createElement('p');
            summary.textContent = excerpt(entry.body, words);
            item.appendChild(link);
            item.appendChild(summary);
            list.appendChild(item);
        }
        results.hidden = false;
        status.textContent = matches.length ? matches.length + (matches.length === 1 ? ' matching section.' : ' matching sections.') : 'No results. Try fewer words or use the guide contents. The complete guide remains below.';
    }

    function clearSearch() {
        input.value = '';
        search();
        input.focus();
    }

    function anchorClick(event) {
        var target = event.target;
        var href, heading;
        while (target && target !== root && target.tagName !== 'A') { target = target.parentNode; }
        if (!target || target === root) { return; }
        href = target.getAttribute('href');
        if (!href || href.charAt(0) !== '#') { return; }
        heading = document.getElementById(decodeURIComponent(href.slice(1)));
        if (heading) {
            if (!heading.hasAttribute('tabindex')) { heading.setAttribute('tabindex', '-1'); }
            heading.focus();
            closeContents();
        }
    }

    if (!root || root.getAttribute('data-scst-docs-initialized') === 'true') { return; }
    form = root.querySelector('[data-scst-docs-search]');
    input = root.querySelector('#guide-query');
    clear = root.querySelector('[data-scst-docs-clear]');
    results = root.querySelector('[data-scst-docs-results]');
    list = root.querySelector('[data-scst-docs-result-list]');
    status = root.querySelector('#guide-search-status');
    toggle = root.querySelector('[data-scst-docs-toggle]');
    navigation = root.querySelector('[data-scst-docs-navigation]');
    if (!form || !input || !clear || !results || !list || !status || !toggle || !navigation) { return; }
    entries = [];
    Array.prototype.forEach.call(root.querySelectorAll('[data-scst-docs-section]'), function (section) {
        var heading = section.querySelector('[data-scst-docs-heading]');
        var body = section.querySelector('[data-scst-docs-body]');
        if (heading && body && heading.id && document.getElementById(heading.id) === heading) {
            entries.push({ id: heading.id, title: normalize(heading.textContent), body: normalize(body.textContent) });
        }
    });
    root.setAttribute('data-scst-docs-initialized', 'true');
    document.body.classList.add('scst-docs-ready');
    form.hidden = false;
    toggle.hidden = false;
    closeContents();
    updateCurrent();
    form.addEventListener('submit', function (event) {
        var first;
        event.preventDefault();
        search();
        first = list.querySelector('a');
        if (first) { first.focus(); }
    });
    input.addEventListener('input', search);
    input.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') { event.preventDefault(); clearSearch(); }
    });
    clear.addEventListener('click', clearSearch);
    toggle.addEventListener('click', function () {
        var open = toggle.getAttribute('aria-expanded') !== 'true';
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        navigation.setAttribute('data-open', open ? 'true' : 'false');
    });
    navigation.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            event.preventDefault();
            closeContents();
            toggle.focus();
        }
    });
    root.addEventListener('click', anchorClick);
    window.addEventListener('hashchange', updateCurrent);
    enhanceContents();
}());
