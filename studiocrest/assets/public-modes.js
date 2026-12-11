/* global scstPublicMode: false, wp: false */
/* jshint strict: true, undef: true, unused: true, browser: true */
(function () {
    'use strict';
    var forms = document.querySelectorAll('.scst-public-preview-form');
    var index;
    var timerElement = document.querySelector('.scst-public-countdown');
    var config = typeof scstPublicMode === 'object' ? scstPublicMode : null;
    var timer = null;
    var reloaded = false;
    var __;
    var _n;
    function copyPreview(event) {
        var form = event.currentTarget;
        var kind = form.querySelector('[name="scst_public_kind"]').value;
        var prefix = 'scst_values[global][' + kind + '][';
        var old = form.querySelectorAll('[data-scst-public-copy]');
        var source = document.querySelector('.scst-settings-form');
        var position;
        for (position = 0; position < old.length; position += 1) {
            old[position].parentNode.removeChild(old[position]);
        }
        if (!source) {
            return;
        }
        if (window.tinymce && typeof window.tinymce.triggerSave === 'function') {
            window.tinymce.triggerSave();
        }
        new FormData(source).forEach(function (value, name) {
            var copy;
            if (name.indexOf(prefix) !== 0 || typeof value !== 'string') {
                return;
            }
            copy = document.createElement('input');
            copy.type = 'hidden';
            copy.name = name;
            copy.value = value;
            copy.setAttribute('data-scst-public-copy', 'true');
            form.appendChild(copy);
        });
    }
    for (index = 0; index < forms.length; index += 1) {
        if (forms[index].getAttribute('data-scst-public-ready') !== 'true') {
            forms[index].setAttribute('data-scst-public-ready', 'true');
            forms[index].addEventListener('submit', copyPreview);
        }
    }
    if (!timerElement || !config || typeof config.expires !== 'number' || !isFinite(config.expires) || typeof wp !== 'object' || !wp.i18n || timerElement.getAttribute('data-scst-public-ready') === 'true') {
        return;
    }
    timerElement.setAttribute('data-scst-public-ready', 'true');
    __ = wp.i18n.__;
    _n = wp.i18n._n;
    function stop() {
        if (timer !== null) {
            window.clearInterval(timer);
            timer = null;
        }
    }
    function update() {
        var remaining = Math.max(0, Math.ceil((config.expires - Date.now()) / 1000));
        var days = Math.floor(remaining / 86400);
        var hours = Math.floor((remaining % 86400) / 3600);
        var minutes = Math.floor((remaining % 3600) / 60);
        var seconds = remaining % 60;
        if (remaining === 0) {
            stop();
            timerElement.textContent = __('The scheduled end has been reached.', 'studiocrest');
            if (!config.preview && !reloaded) {
                reloaded = true;
                window.location.reload();
            }
            return;
        }
        timerElement.textContent = days + ' ' + _n('day', 'days', days, 'studiocrest') + ', ' + hours + ' ' + _n('hour', 'hours', hours, 'studiocrest') + ', ' + minutes + ' ' + _n('minute', 'minutes', minutes, 'studiocrest') + ', ' + seconds + ' ' + _n('second', 'seconds', seconds, 'studiocrest');
    }
    function start() {
        stop();
        update();
        if (!document.hidden && config.expires > Date.now()) {
            timer = window.setInterval(update, 1000);
        }
    }
    document.addEventListener('visibilitychange', start);
    window.addEventListener('pagehide', stop);
    window.addEventListener('pageshow', start);
    start();
}());
