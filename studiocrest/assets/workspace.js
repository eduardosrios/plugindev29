/* global scstWorkspace: false */
/* jshint strict: true, undef: true, unused: true, browser: true */
(function () {
    'use strict';
    var config = typeof scstWorkspace === 'object' ? scstWorkspace : {}, root = document.documentElement;
    if (root.hasAttribute('data-scst-workspace-ready')) { return; }
    root.setAttribute('data-scst-workspace-ready', '1');
    function frameState(frame) {
        var panel = frame.closest('[data-scst-page-frame]'), status = panel ? panel.querySelector('.scst-frame-status') : null, valid = false;
        try { valid = !!(frame.contentDocument && frame.contentDocument.body && frame.contentDocument.body.children.length && frame.contentWindow.location.href !== 'about:blank' && frame.contentWindow.location.origin === window.location.origin); } catch (error) { valid = false; }
        if (panel && panel.closest('[data-scst-display]') && panel.closest('[data-scst-display]').getAttribute('data-scst-display') === 'replace') { document.body.classList.toggle('scst-dashboard-replace-ready', valid); }
        frame.hidden = !valid;
        if (status) { status.textContent = valid ? '' : config.frameFailure; }
    }
    function setupFrames() {
        document.querySelectorAll('[data-scst-page-frame] iframe').forEach(function (frame) {
            frame.addEventListener('load', function () { frameState(frame); });
            frame.addEventListener('error', function () { frameState(frame); });
            try { if (frame.contentDocument && frame.contentDocument.readyState === 'complete') { frameState(frame); } } catch (error) { frameState(frame); }
        });
    }
    function cleanupNotices() {
        var policy = config.visibility || {}, help = document.getElementById('contextual-help-link-wrap');
        if (policy.controls && policy.controls.hide_help && help) { help.hidden = true; }
        if (!policy.notices || !policy.notices.enabled) { return; }
        document.querySelectorAll('.notice.is-dismissible, .updated.is-dismissible').forEach(function (notice) {
            var selected = policy.notices.classes || [];
            if (notice.matches('.error, .notice-error, .notice-warning, .notice-security, .update-nag, .scst-required-notice, .scst-client-guidance, [data-scst-required], [role="alert"]') || notice.querySelector('[data-scst-required], a[href*="update-core.php"], a[href*="plugins.php?action=update"]')) { return; }
            if (selected.some(function (name) { return notice.classList.contains(name); })) { notice.hidden = true; notice.classList.add('scst-cleaned-notice'); }
        });
    }
    function feedback(button, message) {
        var box = button.closest('.postbox') || button.parentNode, status = box.querySelector('.scst-widget-feedback');
        if (!status) { status = document.createElement('p'); status.className = 'scst-widget-feedback'; status.setAttribute('role', 'status'); box.appendChild(status); }
        status.textContent = message;
    }
    document.addEventListener('click', function (event) {
        var load = event.target.closest('[data-scst-youtube-load]'), close = event.target.closest('[data-scst-youtube-close]'), dismiss = event.target.closest('.scst-dismiss-widget'), panel, player, frame, video, request, body;
        if (load) {
            panel = load.closest('.scst-youtube'); video = panel.getAttribute('data-scst-youtube');
            if (!/^[A-Za-z0-9_-]{11}$/.test(video)) { return; }
            player = panel.querySelector('.scst-youtube-player'); frame = document.createElement('iframe');
            frame.src = 'https://www.youtube.com/embed/' + video + '?autoplay=0&rel=0'; frame.title = panel.getAttribute('data-scst-title') || load.textContent; frame.setAttribute('allowfullscreen', ''); frame.setAttribute('allow', 'fullscreen; picture-in-picture');
            player.appendChild(frame); load.setAttribute('aria-expanded', 'true'); load.hidden = true; close = panel.querySelector('[data-scst-youtube-close]'); close.hidden = false; close.focus();
        } else if (close) {
            panel = close.closest('.scst-youtube'); player = panel.querySelector('.scst-youtube-player');
            while (player.firstChild) { player.removeChild(player.firstChild); }
            close.hidden = true; load = panel.querySelector('[data-scst-youtube-load]'); load.hidden = false; load.setAttribute('aria-expanded', 'false'); load.focus();
        } else if (dismiss) {
            dismiss.disabled = true; request = new XMLHttpRequest(); request.open('POST', config.ajaxUrl, true); request.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded; charset=UTF-8');
            request.onreadystatechange = function () {
                var result = null;
                if (request.readyState !== 4) { return; }
                try { result = JSON.parse(request.responseText); } catch (error) { result = null; }
                dismiss.disabled = false;
                if (request.status === 200 && result && result.success) { panel = dismiss.closest('.postbox'); if (panel) { panel.hidden = true; } } else { feedback(dismiss, config.requestFailure); }
            };
            body = 'action=scst_workspace_dismiss&nonce=' + encodeURIComponent(config.nonce) + '&widget=' + encodeURIComponent(dismiss.getAttribute('data-scst-widget')); request.send(body);
        }
    });
    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', function () { setupFrames(); cleanupNotices(); }); } else { setupFrames(); cleanupNotices(); }
}());
