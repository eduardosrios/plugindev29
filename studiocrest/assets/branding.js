/* global scstBranding: false */
/* jshint strict: true, undef: true, unused: true, browser: true */
(function () {
    'use strict';
    function scstStart() {
        var body = document.body;
        var logo = document.querySelector('#adminmenu > .scst-admin-brand');
        var menu = document.getElementById('adminmenu');
        var media;
        var labels = typeof scstBranding === 'object' ? scstBranding : {};
        if (!body || body.getAttribute('data-scst-branding-ready') === 'true') {
            return;
        }
        body.setAttribute('data-scst-branding-ready', 'true');
        if (logo && menu && menu.firstChild !== logo) {
            menu.insertBefore(logo, menu.firstChild);
        }
        function scstSystemMode() {
            var dark = media && media.matches;
            body.classList.toggle('scst-appearance-dark', !!dark);
            body.classList.toggle('scst-appearance-light', !dark);
        }
        if (body.classList.contains('scst-mode-system') && window.matchMedia) {
            media = window.matchMedia('(prefers-color-scheme: dark)');
            scstSystemMode();
            if (media.addEventListener) {
                media.addEventListener('change', scstSystemMode);
            } else if (media.addListener) {
                media.addListener(scstSystemMode);
            }
        }
        if (body.classList.contains('scst-submenu-click') && menu) {
            Array.prototype.forEach.call(menu.children, function (row, index) {
                var submenu = row.querySelector('.wp-submenu');
                var toggle;
                if (!submenu || row.querySelector('.scst-submenu-toggle')) {
                    return;
                }
                if (!submenu.id) {
                    submenu.id = 'scst-brand-submenu-' + index;
                }
                toggle = document.createElement('button');
                toggle.type = 'button';
                toggle.className = 'scst-submenu-toggle';
                toggle.setAttribute('aria-expanded', 'false');
                toggle.setAttribute('aria-controls', submenu.id);
                toggle.setAttribute('aria-label', labels.expand || 'Expand submenu');
                toggle.textContent = '+';
                row.classList.add('scst-has-submenu-toggle');
                row.appendChild(toggle);
                toggle.addEventListener('click', function (event) {
                    var open = toggle.getAttribute('aria-expanded') !== 'true';
                    event.preventDefault();
                    row.classList.toggle('scst-submenu-open', open);
                    toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
                    toggle.setAttribute('aria-label', open ? labels.collapse : labels.expand);
                    toggle.textContent = open ? '\u2212' : '+';
                });
                row.addEventListener('keydown', function (event) {
                    if (event.key === 'Escape' && row.classList.contains('scst-submenu-open')) {
                        row.classList.remove('scst-submenu-open');
                        toggle.setAttribute('aria-expanded', 'false');
                        toggle.setAttribute('aria-label', labels.expand);
                        toggle.textContent = '+';
                        toggle.focus();
                    }
                });
            });
        }
        Array.prototype.forEach.call(document.querySelectorAll('[data-scst-template]'), function (button) {
            button.addEventListener('click', function () {
                var key = button.getAttribute('data-scst-template');
                var templates = labels.templates || {};
                if (!templates[key]) {
                    return;
                }
                document.dispatchEvent(new CustomEvent('scst:apply-values', {
                    detail: {path: 'global.appearance', values: templates[key].appearance}
                }));
                document.dispatchEvent(new CustomEvent('scst:branding-preview'));
            });
        });
        function scstPreviewValue(path, fallback) {
            var input = document.querySelector('[data-scst-path="global.appearance.' + path + '"]');
            if (!input) {
                return fallback;
            }
            return input.type === 'checkbox' ? input.checked : input.value;
        }
        function scstUpdatePreview() {
            var sample = document.querySelector('.scst-branding-preview');
            var mode = scstPreviewValue('mode', 'light');
            var start = scstPreviewValue('schedule_start', '18:00');
            var end = scstPreviewValue('schedule_end', '08:00');
            var now = labels.siteTime || '12:00';
            var font = scstPreviewValue('typography.font', 'system');
            var size = parseInt(scstPreviewValue('typography.size', '14'), 10);
            var weight = scstPreviewValue('typography.weight', '400');
            var width = parseInt(scstPreviewValue('layout.menu_width', '180'), 10);
            var horizontal = scstPreviewValue('layout.orientation', 'vertical') === 'horizontal';
            var compact = scstPreviewValue('template', 'standard') === 'compact';
            var colors = {};
            var menuSample;
            var contentSample;
            var gradientStart;
            var gradientEnd;
            if (!sample) {
                return;
            }
            if (mode === 'system') {
                mode = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
            } else if (mode === 'schedule') {
                mode = (start < end ? now >= start && now < end : now >= start || now < end) ? 'dark' : 'light';
            }
            menuSample = sample.querySelector('.scst-preview-menu');
            contentSample = sample.querySelector('.scst-preview-content');
            ['body', 'surface', 'text', 'menu', 'menu_text', 'button', 'button_text'].forEach(function (name) {
                var value = scstPreviewValue(mode + '.' + name, '');
                if (/^#[0-9a-f]{3}([0-9a-f]{3})?$/i.test(value)) {
                    colors[name] = value;
                }
            });
            if (colors.body) { sample.style.backgroundColor = colors.body; }
            if (colors.text) { sample.style.color = colors.text; }
            if (colors.menu) { menuSample.style.backgroundColor = colors.menu; }
            if (colors.menu_text) { menuSample.style.color = colors.menu_text; }
            if (colors.button) { sample.querySelector('.scst-preview-button').style.backgroundColor = colors.button; }
            if (colors.button_text) { sample.querySelector('.scst-preview-button').style.color = colors.button_text; }
            sample.style.fontFamily = font === 'inter' ? 'Inter, sans-serif' : 'system-ui, "Segoe UI", sans-serif';
            if (size >= 12 && size <= 20) { sample.style.fontSize = size + 'px'; }
            if (['400', '500', '600'].indexOf(weight) !== -1) { sample.style.fontWeight = weight; }
            sample.style.flexDirection = horizontal ? 'column' : '';
            menuSample.style.width = horizontal ? 'auto' : (width >= 160 && width <= 320 ? width + 'px' : '');
            menuSample.style.padding = compact ? '12px' : '';
            contentSample.style.padding = compact ? '16px' : '';
            gradientStart = scstPreviewValue('background.color', '');
            gradientEnd = scstPreviewValue('background.secondary', '');
            sample.style.backgroundImage = '';
            contentSample.style.backgroundColor = '';
            contentSample.style.backgroundClip = '';
            if (scstPreviewValue('background.gradient', false) && /^#[0-9a-f]{3}([0-9a-f]{3})?$/i.test(gradientStart) && /^#[0-9a-f]{3}([0-9a-f]{3})?$/i.test(gradientEnd)) {
                sample.style.backgroundImage = 'linear-gradient(135deg,' + gradientStart + ',' + gradientEnd + ')';
                if (colors.surface) { contentSample.style.backgroundColor = colors.surface; }
                contentSample.style.backgroundClip = 'content-box';
            }
        }
        if (document.querySelector('.scst-branding-preview') && window.matchMedia) {
            media = window.matchMedia('(prefers-color-scheme: dark)');
            if (media.addEventListener) {
                media.addEventListener('change', scstUpdatePreview);
            } else if (media.addListener) {
                media.addListener(scstUpdatePreview);
            }
            scstUpdatePreview();
        }
        document.addEventListener('input', function (event) {
            var path = event.target.getAttribute('data-scst-path') || '';
            if (path.indexOf('global.appearance.') === 0) {
                scstUpdatePreview();
            }
        });
        document.addEventListener('change', scstUpdatePreview);
        document.addEventListener('scst:branding-preview', scstUpdatePreview);
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', scstStart);
    } else {
        scstStart();
    }
}());
