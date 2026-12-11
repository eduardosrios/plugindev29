/* global wp: false, scstAdmin: false */
(function () {
    'use strict';
    var root = document.querySelector('.scst-admin'), sequence = 0, dialog, pending = null, returnFocus = null, confirmedForm = null, pendingSave = null, saveChoice = null, discardForm = null, closing = false;
    if (!root || root.getAttribute('data-scst-initialized')) { return; }
    root.setAttribute('data-scst-initialized', '1');
    dialog = root.querySelector('.scst-modal');
    function text(message) { return wp.i18n.__(message, 'studiocrest'); }
    function each(nodes, callback) { Array.prototype.forEach.call(nodes, callback); }
    function direct(container, selector) {
        var found = null;
        each(container.children, function (child) { if (child.matches(selector)) { found = child; } });
        return found;
    }
    function uuid() {
        if (window.crypto && window.crypto.randomUUID) { return window.crypto.randomUUID(); }
        return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function (letter) {
            var value = Math.floor(Math.random() * 16);
            return (letter === 'x' ? value : value % 4 + 8).toString(16);
        });
    }
    function exact(container, attribute, path) {
        return Array.prototype.filter.call(container.querySelectorAll('[' + attribute + ']'), function (control) { return control.getAttribute(attribute) === path; });
    }
    function active(control) {
        var branch = control.closest('[data-scst-variant]');
        while (branch) {
            if (branch.hidden) { return false; }
            branch = branch.parentElement && branch.parentElement.closest('[data-scst-variant]');
        }
        return true;
    }
    function paths(container, path) { return exact(container, 'data-scst-path', path).filter(active); }
    function variants(container) {
        each(container.querySelectorAll('[data-scst-object-path]'), function (group) {
            var key = group.getAttribute('data-scst-discriminator'), control, selected;
            if (key) {
                control = paths(group, group.getAttribute('data-scst-object-path') + '.' + key).filter(function (item) { return item.type !== 'radio' || item.checked; })[0];
                selected = control ? control.value : '';
                each(group.children, function (child) {
                    if (!child.hasAttribute('data-scst-variant')) { return; }
                    child.hidden = child.getAttribute('data-scst-variant') !== selected;
                    child.disabled = child.hidden;
                });
            }
            if (group.hasAttribute('data-scst-icon')) {
                control = paths(group, group.getAttribute('data-scst-object-path') + '.type')[0];
                each(group.children, function (child) {
                    var path = child.getAttribute('data-scst-value-path');
                    if (path === group.getAttribute('data-scst-object-path') + '.name') { child.hidden = control && control.value === 'media'; }
                    if (path === group.getAttribute('data-scst-object-path') + '.media') { child.hidden = !control || control.value !== 'media'; }
                });
            }
        });
    }
    function editor(control) { return window.tinymce && window.tinymce.get(control.id); }
    function mediaPreview(group) {
        var image = group.querySelector('.scst-media-preview'), url = group.querySelector('[data-scst-media-key="url"]'), mime = group.querySelector('[data-scst-media-key="mime"]');
        if (image) { image.remove(); }
        if (url && mime && url.value && mime.value.indexOf('image/') === 0) {
            image = document.createElement('img'); image.className = 'scst-media-preview'; image.alt = ''; image.src = url.value;
            group.insertBefore(image, group.firstChild);
        }
    }
    function updateRows(collection) {
        var rows = direct(collection, '.scst-repeater-rows');
        if (!rows) { return; }
        each(rows.children, function (row, index) {
            var actions = direct(row, '.scst-row-actions');
            if (!actions) { return; }
            actions.querySelector('[data-scst-move="up"]').disabled = index === 0;
            actions.querySelector('[data-scst-move="down"]').disabled = index === rows.children.length - 1;
        });
    }
    function addRow(collection) {
        var template = direct(collection, '.scst-repeater-template'), rows = direct(collection, '.scst-repeater-rows'), holder, row, key;
        if (!template || !rows) { return null; }
        sequence += 1;
        key = 'r' + new Date().getTime() + sequence;
        holder = document.createElement('div');
        holder.innerHTML = template.innerHTML.split(collection.getAttribute('data-scst-token')).join(key);
        row = holder.firstElementChild;
        rows.appendChild(row);
        each(row.querySelectorAll('[data-scst-uuid]'), function (input) { input.value = uuid(); });
        variants(row); updateRows(collection);
        return row;
    }
    function markOverride(container, path) {
        exact(container, 'data-scst-inherit-for', path).filter(active).forEach(function (control) {
            control.checked = false; syncInherit(control, false);
        });
    }
    function applyValue(container, path, value, inherited, identities) {
        var collection = exact(container, 'data-scst-collection-path', path).filter(active)[0], controls, group, discriminator;
        identities = identities || Object.create(null);
        if (!inherited) { markOverride(container, path); }
        if (collection && value && typeof value === 'object') {
            direct(collection, '.scst-repeater-rows').textContent = '';
            Object.keys(value).forEach(function (key) {
                var row = addRow(collection), keyInput;
                if (!row) { return; }
                keyInput = direct(row, 'input[data-scst-map-key]');
                if (keyInput) { keyInput.value = key; }
                applyValue(row, path + '.' + row.getAttribute('data-scst-row-key'), value[key], inherited, identities);
            });
            updateRows(collection);
            return;
        }
        controls = paths(container, path);
        if (controls.length && (value === null || typeof value !== 'object' || Array.isArray(value))) {
            controls.forEach(function (control) {
                var rich = editor(control), scale = Number(control.getAttribute('data-scst-scale')) || 1, incoming = value;
                if (control.hasAttribute('data-scst-uuid')) {
                    if (typeof incoming !== 'string' || !/^[a-f0-9]{8}-[a-f0-9]{4}-4[a-f0-9]{3}-[89ab][a-f0-9]{3}-[a-f0-9]{12}$/i.test(incoming) || identities[incoming]) { incoming = uuid(); }
                    identities[incoming] = true;
                }
                if (control.type === 'checkbox') { control.checked = incoming === true || incoming === 1 || incoming === '1'; }
                else if (control.type === 'radio') { control.checked = control.value === String(incoming); }
                else if (control.multiple && Array.isArray(incoming)) { each(control.options, function (option) { option.selected = incoming.map(String).indexOf(option.value) !== -1; }); }
                else if (control.type === 'number' && incoming !== '') { control.value = Number(incoming) / scale; }
                else if (control.type === 'datetime-local' && typeof incoming === 'number') {
                    if (!incoming) { control.value = ''; }
                    else if (wp.date && wp.date.date) { control.value = wp.date.date('Y-m-d\\TH:i', incoming); }
                } else { control.value = incoming === null ? '' : String(incoming); }
                if (rich) { rich.setContent(control.value); }
            });
            variants(container);
            each(container.querySelectorAll('.scst-media'), mediaPreview);
            return;
        }
        if (value && typeof value === 'object') {
            group = exact(container, 'data-scst-object-path', path).filter(active)[0];
            discriminator = group && group.getAttribute('data-scst-discriminator');
            if (discriminator && Object.prototype.hasOwnProperty.call(value, discriminator)) {
                applyValue(container, path + '.' + discriminator, value[discriminator], inherited, identities);
                variants(container);
            }
            Object.keys(value).forEach(function (key) { if (key !== discriminator) { applyValue(container, path + '.' + key, value[key], inherited, identities); } });
        }
    }
    function readValue(container, path) {
        var collection = exact(container, 'data-scst-collection-path', path).filter(active)[0], result, controls, control, keys, prefix = path + '.';
        if (collection) {
            result = collection.getAttribute('data-scst-repeater') === 'map' ? Object.create(null) : [];
            each(direct(collection, '.scst-repeater-rows').children, function (row) {
                var key = direct(row, 'input[data-scst-map-key]'), value = readValue(row, prefix + row.getAttribute('data-scst-row-key'));
                if (key) { result[key.value] = value; } else { result.push(value); }
            });
            return result;
        }
        controls = paths(container, path);
        control = controls.filter(function (item) { return item.type !== 'radio' || item.checked; })[0];
        if (control) {
            if (control.type === 'checkbox') { return control.checked; }
            if (control.multiple) { return Array.prototype.filter.call(control.options, function (option) { return option.selected; }).map(function (option) { return control.getAttribute('data-scst-native-type') === 'users' ? Number(option.value) : option.value; }); }
            if (control.type === 'number') { return control.value === '' ? '' : Number(control.value) * (Number(control.getAttribute('data-scst-scale')) || 1); }
            if (control.type === 'datetime-local') { return control.value; }
            return editor(control) ? editor(control).getContent() : control.value;
        }
        keys = Object.create(null); result = Object.create(null);
        each(container.querySelectorAll('[data-scst-path]'), function (item) {
            var current = item.getAttribute('data-scst-path');
            if (active(item) && current.indexOf(prefix) === 0) { keys[current.slice(prefix.length).split('.')[0]] = true; }
        });
        Object.keys(keys).forEach(function (key) { result[key] = readValue(container, prefix + key); });
        return result;
    }
    function syncInherit(control, changed) {
        var field = control.closest('.scst-field'), values = direct(field, '.scst-leaf-values'), path = control.getAttribute('data-scst-inherit-for'), fallback;
        if (!values) { return; }
        if (changed && control.checked) {
            field.scstDraft = readValue(values, path);
            try { fallback = JSON.parse(values.getAttribute('data-scst-fallback')); applyValue(values, path, fallback, true); } catch (error) { return; }
        } else if (changed && field.scstDraft !== undefined) { applyValue(values, path, field.scstDraft, true); }
        values.disabled = control.checked;
        field.classList.toggle('scst-is-inherited', control.checked);
        each(values.querySelectorAll('textarea'), function (textarea) {
            var rich = editor(textarea);
            if (rich && rich.mode && rich.mode.set) { rich.mode.set(control.checked ? 'readonly' : 'design'); }
        });
    }
    function selectCategory(category, focus) {
        var tabs = root.querySelectorAll('[data-scst-category]');
        if (!Array.prototype.some.call(tabs, function (tab) { return tab.getAttribute('data-scst-category') === category; })) { return; }
        each(tabs, function (tab) {
            var selected = tab.getAttribute('data-scst-category') === category, panel = document.getElementById(tab.getAttribute('aria-controls'));
            tab.setAttribute('aria-selected', selected ? 'true' : 'false'); tab.tabIndex = selected ? 0 : -1;
            if (panel) { panel.hidden = !selected; }
            if (selected && focus) { tab.focus(); }
        });
        each(root.querySelectorAll('[data-scst-category-section]'), function (section) { section.hidden = section.getAttribute('data-scst-category-section') !== category; });
    }
    function reveal(control) {
        var panel = control.closest('.scst-category[role="tabpanel"]'), section = control.closest('[data-scst-category-section]');
        if (panel) { selectCategory(panel.id.slice('scst-category-'.length), false); }
        else if (section) { selectCategory(section.getAttribute('data-scst-category-section'), false); }
    }
    function scope() {
        var control = root.querySelector('#scst-edit-scope'), subject = root.querySelector('#scst-scope-subject');
        if (!control || !subject) { return; }
        each(subject.options, function (option) {
            var kind = option.getAttribute('data-scst-scope');
            option.hidden = !!kind && kind !== control.value; option.disabled = option.hidden;
            if (option.disabled && option.selected) { subject.value = ''; }
        });
        subject.disabled = control.value === 'global'; subject.required = !subject.disabled;
    }
    function restoreTransport(form) {
        each(form.querySelectorAll('[data-scst-packed-control]'), function (control) {
            control.disabled = false; control.removeAttribute('data-scst-packed-control');
        });
        each(form.querySelectorAll('[data-scst-packed-payload]'), function (control) { control.remove(); });
        form.removeAttribute('data-scst-submitting'); form.removeAttribute('aria-busy');
    }
    function packSettings(form) {
        var pairs = [], payload, input;
        if (window.tinymce && typeof window.tinymce.triggerSave === 'function') { window.tinymce.triggerSave(); }
        if (!form.reportValidity()) { return false; }
        new FormData(form).forEach(function (value, name) {
            if (/^scst_(values|inherit|empty|remove|map_keys)\[/.test(name)) {
                if (typeof value !== 'string') { throw new Error('Unsupported settings value.'); }
                pairs.push([name, value.replace(/\r\n|\r|\n/g, '\r\n')]);
            }
        });
        payload = JSON.stringify(pairs);
        if (pairs.length > 10000 || new Blob([payload]).size > 2097152) { throw new Error('Settings transport limit exceeded.'); }
        input = document.createElement('input'); input.type = 'hidden'; input.name = 'scst_payload'; input.value = payload;
        input.setAttribute('data-scst-packed-payload', '1'); form.appendChild(input);
        each(form.elements, function (control) {
            if (/^scst_(values|inherit|empty|remove|map_keys)\[/.test(control.name) && !control.matches(':disabled')) {
                control.setAttribute('data-scst-packed-control', '1'); control.disabled = true;
            }
        });
        return true;
    }
    window.addEventListener('pageshow', function () {
        each(root.querySelectorAll('.scst-settings-form'), restoreTransport);
    });
    function snapshot(form) {
        var values = [];
        new FormData(form).forEach(function (value, key) {
            if (key === 'scst_revision' || key === 'scst_next_scope' || key === 'scst_next_subject') { return; }
            values.push([key, typeof value === 'string' ? value : [value.name, value.size, value.lastModified]]);
        });
        return JSON.stringify(values);
    }
    function dirty(form) {
        var rich = false;
        if (window.tinymce && window.tinymce.editors) {
            each(window.tinymce.editors, function (instance) {
                if (instance.getElement && form.contains(instance.getElement()) && instance.isDirty && instance.isDirty()) { rich = true; }
            });
        }
        return form.getAttribute('data-scst-proposal') === '1' || rich || snapshot(form) !== form.scstInitialSnapshot;
    }
    function nextScope(form, scopeForm) {
        each(form.querySelectorAll('[name="scst_next_scope"],[name="scst_next_subject"]'), function (input) { input.remove(); });
        [['scst_next_scope', 'scst_scope'], ['scst_next_subject', 'scst_subject']].forEach(function (mapping) {
            var input = document.createElement('input'), selected = scopeForm.elements.namedItem(mapping[1]);
            input.type = 'hidden'; input.name = mapping[0]; input.value = selected && !selected.disabled ? selected.value : '';
            form.appendChild(input);
        });
    }
    function confirmScope(scopeForm, form, trigger) {
        confirmAction(wp.i18n.__('You have unsaved changes. Save them before changing the editing scope, discard them, or stay here.', 'studiocrest'), function () {
            discardForm = scopeForm;
            if (trigger) { scopeForm.requestSubmit(trigger); } else { scopeForm.requestSubmit(); }
        }, trigger);
        if (!pending || !saveChoice) { return; }
        pendingSave = function () {
            nextScope(form, scopeForm);
            if (window.tinymce && window.tinymce.triggerSave) { window.tinymce.triggerSave(); }
            form.requestSubmit();
        };
        saveChoice.hidden = false;
        dialog.querySelector('[data-scst-modal-confirm]').textContent = wp.i18n.__('Discard', 'studiocrest');
        dialog.querySelector('footer [data-scst-modal-cancel]').textContent = wp.i18n.__('Stay', 'studiocrest');
    }
    function closeDialog(accept, save) {
        var action, style, duration, timer = null, finished = false;
        if (!dialog || !dialog.open || closing) { return; }
        action = save ? pendingSave : pending;
        pending = null; pendingSave = null; closing = true;
        function finishClose() {
            if (finished) { return; }
            finished = true; dialog.removeEventListener('transitionend', onCloseTransition);
            if (timer !== null) { window.clearTimeout(timer); }
            dialog.close(); closing = false;
            if (returnFocus && document.contains(returnFocus)) { returnFocus.focus(); }
            if (accept && action) { action(); }
        }
        function onCloseTransition(event) {
            if (event.target === dialog && (event.propertyName === 'opacity' || event.propertyName === 'transform')) { finishClose(); }
        }
        style = window.getComputedStyle(dialog);
        duration = style.transitionDuration.split(',').reduce(function (longest, value) {
            var amount = parseFloat(value) || 0;
            return Math.max(longest, value.indexOf('ms') !== -1 ? amount : amount * 1000);
        }, 0);
        dialog.addEventListener('transitionend', onCloseTransition);
        dialog.classList.remove('scst-open');
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches || !duration) { finishClose(); }
        else { timer = window.setTimeout(finishClose, duration + 50); }
    }
    function confirmAction(message, action, trigger) {
        if (!dialog || typeof dialog.showModal !== 'function' || pending || closing) { return; }
        returnFocus = trigger || document.activeElement; pending = action;
        if (saveChoice) { saveChoice.hidden = true; }
        dialog.querySelector('[data-scst-modal-confirm]').textContent = wp.i18n.__('Confirm', 'studiocrest');
        dialog.querySelector('footer [data-scst-modal-cancel]').textContent = wp.i18n.__('Cancel', 'studiocrest');
        dialog.querySelector('[data-scst-modal-message]').textContent = message;
        dialog.showModal();
        window.requestAnimationFrame(function () {
            if (!dialog.open || closing || !pending) { return; }
            dialog.classList.add('scst-open'); dialog.querySelector('[data-scst-modal-cancel]').focus();
        });
    }
    function media(button) {
        var group = button.closest('.scst-media'), frame, types;
        function update(value) {
            each(group.querySelectorAll('[data-scst-media-key]'), function (input) { input.value = value[input.getAttribute('data-scst-media-key')]; });
            mediaPreview(group);
        }
        if (button.getAttribute('data-scst-media') === 'clear') { update({ id: 0, url: '', mime: '', file: '' }); return; }
        if (!wp.media) { return; }
        try { types = JSON.parse(group.getAttribute('data-scst-media-types') || '[]'); } catch (error) { types = []; }
        frame = wp.media({ title: text('Choose media'), multiple: false, library: types.length ? { type: types } : {} });
        frame.on('select', function () {
            var item = frame.state().get('selection').first().toJSON();
            if (types.length && !types.some(function (allowed) { return allowed === item.mime || item.mime.indexOf(allowed + '/') === 0; })) { return; }
            update({ id: item.id, url: item.url, mime: item.mime || '', file: '' });
        });
        frame.open();
    }
    function toggleModule(control) {
        var old = !control.checked, feedback = root.querySelector('.scst-module-feedback'), request = new XMLHttpRequest(), data = new FormData(), group = control.closest('.scst-modules');
        each(root.querySelectorAll('[data-scst-module]'), function (item) { item.disabled = true; });
        group.setAttribute('aria-busy', 'true'); feedback.classList.remove('scst-error'); feedback.textContent = text('Saving…');
        data.append('action', 'scst_module_toggle'); data.append('nonce', scstAdmin.nonce);
        data.append('module', control.getAttribute('data-scst-module')); data.append('enabled', control.checked ? '1' : '0'); data.append('revision', control.getAttribute('data-scst-revision'));
        function fail(message) { control.checked = old; feedback.classList.add('scst-error'); feedback.textContent = message; }
        request.open('POST', scstAdmin.ajaxUrl, true); request.timeout = 30000;
        request.onload = function () {
            var result;
            try { result = JSON.parse(request.responseText); } catch (error) { fail(text('The change could not be saved. Reload and try again.')); return; }
            if (request.status < 200 || request.status >= 300 || !result.success || !result.data || typeof result.data.enabled !== 'boolean' || typeof result.data.revision !== 'number') { fail(result.data && result.data.message ? result.data.message : text('The change could not be saved.')); return; }
            control.checked = result.data.enabled;
            control.parentNode.querySelector('.scst-module-state').textContent = result.data.enabled ? text('On') : text('Off');
            each(root.querySelectorAll('[data-scst-module]'), function (item) { item.setAttribute('data-scst-revision', result.data.revision); });
            each(root.querySelectorAll('.scst-settings-form[data-scst-layer="global"] input[name="scst_revision"]'), function (input) { input.value = result.data.revision; });
            feedback.textContent = result.data.message || text('Saved.');
        };
        request.onerror = request.ontimeout = function () { fail(text('The change could not be saved. Check your connection and try again.')); };
        request.onloadend = function () {
            group.setAttribute('aria-busy', 'false');
            each(root.querySelectorAll('[data-scst-module]'), function (item) { item.disabled = false; });
        };
        request.send(data);
    }
    root.addEventListener('click', function (event) {
        var button = event.target.closest('button'), row, sibling, collection, rows, inherit;
        if (!button) { return; }
        if (button.hasAttribute('data-scst-category')) { selectCategory(button.getAttribute('data-scst-category'), false); }
        if (button.hasAttribute('data-scst-media')) { media(button); }
        if (button.hasAttribute('data-scst-add') && button.closest('.scst-repeater')) {
            row = addRow(button.closest('.scst-repeater'));
            if (row) { row.querySelector('input:not([type="hidden"]),select,textarea,button').focus(); }
        }
        if (button.hasAttribute('data-scst-remove')) {
            row = button.closest('.scst-repeater-row'); collection = row.parentNode.parentNode; row.remove();
            rows = direct(collection, '.scst-repeater-rows'); updateRows(collection);
            if (!rows.children.length && collection.getAttribute('data-scst-repeater') === 'map' && collection.getAttribute('data-scst-layer') !== 'global') {
                inherit = exact(root, 'data-scst-inherit-for', collection.getAttribute('data-scst-collection-path'))[0];
                if (inherit) { inherit.checked = true; syncInherit(inherit, true); }
            }
            if (inherit && inherit.checked) { inherit.focus(); } else { direct(collection, '[data-scst-add]').focus(); }
        }
        if (button.hasAttribute('data-scst-move') && button.closest('.scst-repeater-row')) {
            row = button.closest('.scst-repeater-row'); sibling = button.getAttribute('data-scst-move') === 'up' ? row.previousElementSibling : row.nextElementSibling;
            if (sibling) {
                if (button.getAttribute('data-scst-move') === 'up') { row.parentNode.insertBefore(row, sibling); } else { row.parentNode.insertBefore(sibling, row); }
                updateRows(row.parentNode.parentNode); button.focus();
            }
        }
        if (button.hasAttribute('data-scst-modal-cancel')) { closeDialog(false); }
        if (button.hasAttribute('data-scst-modal-confirm')) { closeDialog(true); }
        if (button.hasAttribute('data-scst-scope-save')) { closeDialog(true, true); }
    });
    root.addEventListener('change', function (event) {
        if (event.target.hasAttribute('data-scst-inherit-for')) { syncInherit(event.target, true); }
        if (event.target.hasAttribute('data-scst-module')) { toggleModule(event.target); }
        if (event.target.closest('[data-scst-object-path]')) { variants(root); }
        if (event.target.id === 'scst-edit-scope') { scope(); }
    });
    root.addEventListener('keydown', function (event) {
        var tabs, index;
        if (!event.target.hasAttribute('data-scst-category') || ['ArrowLeft', 'ArrowRight', 'Home', 'End'].indexOf(event.key) === -1) { return; }
        tabs = Array.prototype.slice.call(root.querySelectorAll('[data-scst-category]')); index = tabs.indexOf(event.target);
        if (event.key === 'Home') { index = 0; } else if (event.key === 'End') { index = tabs.length - 1; } else { index = (index + (event.key === 'ArrowRight' ? 1 : -1) + tabs.length) % tabs.length; }
        event.preventDefault(); selectCategory(tabs[index].getAttribute('data-scst-category'), true);
    });
    root.addEventListener('invalid', function (event) { reveal(event.target); }, true);
    root.addEventListener('submit', function (event) {
        var form = event.target, trigger = event.submitter, message = (trigger && trigger.getAttribute('data-scst-confirm')) || form.getAttribute('data-scst-confirm'), status;
        if (form.matches('.scst-scope')) {
            if (discardForm === form) { discardForm = null; return; }
            status = root.querySelector('.scst-settings-form');
            if (status && dirty(status)) { event.preventDefault(); confirmScope(form, status, trigger); }
            return;
        }
        if (form.getAttribute('data-scst-submitting')) { event.preventDefault(); return; }
        if (message && confirmedForm !== form) {
            event.preventDefault(); confirmAction(message, function () { confirmedForm = form; if (trigger) { form.requestSubmit(trigger); } else { form.requestSubmit(); } }, trigger); return;
        }
        confirmedForm = null;
        if (form.matches('.scst-settings-form')) {
            try {
                if (!packSettings(form)) { event.preventDefault(); return; }
            } catch (error) {
                event.preventDefault(); restoreTransport(form);
                status = form.querySelector('.scst-save-status');
                if (status) { status.textContent = wp.i18n.__('Nothing was saved. Reload the page and try again. Reduce large custom content if needed.', 'studiocrest'); }
                return;
            }
            form.setAttribute('data-scst-submitting', '1'); form.setAttribute('aria-busy', 'true');
            status = form.querySelector('.scst-save-status'); if (status) { status.textContent = text('Saving…'); }
            window.setTimeout(function () { if (event.defaultPrevented) { restoreTransport(form); } }, 0);
        }
    });
    if (dialog) {
        saveChoice = document.createElement('button'); saveChoice.type = 'button'; saveChoice.textContent = wp.i18n.__('Save', 'studiocrest'); saveChoice.hidden = true; saveChoice.setAttribute('data-scst-scope-save', '1');
        dialog.querySelector('footer').insertBefore(saveChoice, dialog.querySelector('[data-scst-modal-confirm]'));
        dialog.addEventListener('cancel', function (event) { event.preventDefault(); closeDialog(false); });
    }
    document.addEventListener('scst:apply-values', function (event) {
        if (!event.detail || typeof event.detail.path !== 'string') { return; }
        applyValue(root, event.detail.path, event.detail.values, false); variants(root);
        root.dispatchEvent(new CustomEvent('scst:values-applied', { bubbles: true, detail: { path: event.detail.path } }));
    });
    variants(root); scope();
    each(root.querySelectorAll('[data-scst-inherit-for]'), function (control) { syncInherit(control, false); });
    each(root.querySelectorAll('.scst-repeater'), updateRows);
    (function () {
        var tabs = root.querySelectorAll('[data-scst-category]'), category = new URLSearchParams(window.location.search).get('tab'), form = root.querySelector('[data-scst-error-path]'), invalid;
        if (tabs.length) {
            if (!Array.prototype.some.call(tabs, function (tab) { return tab.getAttribute('data-scst-category') === category; })) { category = tabs[0].getAttribute('data-scst-category'); }
            selectCategory(category, false);
        }
        if (form && form.getAttribute('data-scst-error-path')) {
            invalid = paths(form, form.getAttribute('data-scst-error-path'))[0] || exact(form, 'name', 'scst_values[' + form.getAttribute('data-scst-error-path').split('.').join('][') + ']').filter(function (control) { return control.type !== 'hidden'; })[0] || exact(form, 'data-scst-value-path', form.getAttribute('data-scst-error-path'))[0];
            if (invalid) { reveal(invalid); if (invalid.focus) { invalid.focus(); } }
        }
    }());
    each(root.querySelectorAll('.scst-settings-form'), function (form) { form.scstInitialSnapshot = snapshot(form); });
    each(root.querySelectorAll('[data-scst-scroll]'), function (region) {
        if (window.SimpleBar && !region.getAttribute('data-scst-scroll-ready')) {
            region.scstScrollbar = new window.SimpleBar(region, { ariaLabel: region.getAttribute('aria-label') || wp.i18n.__('Navigation items', 'studiocrest') });
            region.removeAttribute('tabindex'); region.removeAttribute('role'); region.removeAttribute('aria-label');
            region.setAttribute('data-scst-scroll-ready', '1');
        }
    });
}());
