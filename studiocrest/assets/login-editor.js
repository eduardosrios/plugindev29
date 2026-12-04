/* global scstLoginEditor: false */
/* jshint strict: true, undef: true, unused: true, browser: true */
(function () {
    'use strict';
    var form = document.getElementById('scst-login-preview-form');
    var apply = document.getElementById('scst-login-apply-template');
    var prefix = 'scst_values[global][login]';
    var appearancePrefix = prefix + '[appearance]';
    if (!form || form.getAttribute('data-scst-ready') === 'true') {
        return;
    }
    form.setAttribute('data-scst-ready', 'true');
    form.addEventListener('submit', function () {
        var previous = form.querySelectorAll('[data-scst-preview-copy]');
        var source = document.querySelectorAll('[name^="' + prefix + '"]');
        var field;
        var copy;
        var position;
        for (position = 0; position < previous.length; position += 1) {
            previous[position].parentNode.removeChild(previous[position]);
        }
        for (position = 0; position < source.length; position += 1) {
            field = source[position];
            if (field.name.indexOf(prefix + '[routing]') === 0 || form.contains(field) || field.disabled || ((field.type === 'checkbox' || field.type === 'radio') && !field.checked)) {
                continue;
            }
            copy = document.createElement('input');
            copy.type = 'hidden';
            copy.name = field.name;
            copy.value = field.value;
            copy.setAttribute('data-scst-preview-copy', 'true');
            form.appendChild(copy);
        }
    });
    if (apply && typeof scstLoginEditor === 'object') {
        apply.addEventListener('click', function () {
            var selector = document.querySelector('[name="' + appearancePrefix + '[template]"]');
            var values = selector ? scstLoginEditor.templates[selector.value] : null;
            var event;
            if (!values) {
                return;
            }
            event = document.createEvent('CustomEvent');
            event.initCustomEvent('scst:apply-values', true, false, {
                path: 'global.login.appearance',
                values: values
            });
            document.dispatchEvent(event);
            apply.textContent = scstLoginEditor.applied;
        });
    }
}());
