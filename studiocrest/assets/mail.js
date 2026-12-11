/* global wp: false */
/* jshint strict: true, undef: true, unused: true, browser: true */
(function () {
    'use strict';
    var root = document.querySelector('.scst-admin'), picker, select, button, status, textarea;
    if (!root) { return; }
    picker = root.querySelector('.scst-mail-tag-picker');
    textarea = root.querySelector('textarea[data-scst-path="global.mail.wrapper.html"]');
    if (!picker || picker.getAttribute('data-scst-initialized')) { return; }
    picker.setAttribute('data-scst-initialized', '1');
    select = picker.querySelector('select');
    button = picker.querySelector('.scst-mail-insert-tag');
    status = picker.querySelector('.scst-mail-tag-status');
    if (!textarea || textarea.disabled || textarea.readOnly) {
        status.textContent = wp.i18n.__('Switch to Global settings to edit the custom wrapper.', 'studiocrest');
        return;
    }
    button.disabled = false;
    select.addEventListener('change', function () { status.textContent = ''; });
    button.addEventListener('click', function () {
        var token = select.value, start = textarea.selectionStart, end = textarea.selectionEnd;
        if (textarea.disabled || textarea.readOnly) { return; }
        if (['{{message}}', '{{site_name}}', '{{site_url}}', '{{sender_name}}', '{{sender_email}}', '{{date}}'].indexOf(token) === -1) { return; }
        if (textarea.maxLength >= 0 && textarea.value.length - (end - start) + token.length > textarea.maxLength) {
            status.textContent = wp.i18n.__('The custom wrapper is at its length limit. Remove some text before inserting a tag.', 'studiocrest');
            return;
        }
        textarea.setRangeText(token, start, end, 'end');
        textarea.dispatchEvent(new Event('input', { bubbles: true }));
        textarea.focus();
        status.textContent = wp.i18n.__('Tag inserted into Custom wrapper. Save Changes to keep it.', 'studiocrest');
    });
}());
