/* global scstLogin: false */
/* jshint strict: true, undef: true, unused: true, browser: true */
(function () {
    'use strict';
    var config = typeof scstLogin === 'object' ? scstLogin : null;
    var body = document.body;
    var initialized = body.getAttribute('data-scst-login-ready');
    var text;
    var remember;
    var nav;
    var links;
    var index;
    var anchor;
    var href;
    var submit;
    var images;
    var imageIndex = 0;
    var timer = null;
    var paused = false;
    var control = null;
    var motion = window.matchMedia('(prefers-reduced-motion: reduce)');
    if (!config || initialized === 'true') {
        return;
    }
    body.setAttribute('data-scst-login-ready', 'true');
    text = config.text || {};
    remember = document.getElementById('rememberme');
    if (remember) {
        if (text.hide_remember) {
            remember.checked = false;
            remember.disabled = true;
            if (remember.parentNode) {
                remember.parentNode.hidden = true;
            }
        } else if (text.remember_default && config.allowRememberDefault) {
            remember.checked = true;
        }
    }
    nav = document.getElementById('nav');
    links = nav ? nav.getElementsByTagName('a') : [];
    for (index = 0; index < links.length; index += 1) {
        anchor = links[index];
        href = anchor.getAttribute('href') || '';
        if (href.indexOf('action=register') !== -1 || (config.registrationUrl && anchor.href === config.registrationUrl)) {
            anchor.hidden = Boolean(text.hide_register);
            if (text.register) {
                anchor.textContent = text.register;
            }
        }
        if (href.indexOf('action=lostpassword') !== -1 && text.lost) {
            anchor.textContent = text.lost;
        }
    }
    anchor = document.querySelector('#backtoblog a');
    if (anchor) {
        anchor.parentNode.hidden = Boolean(text.hide_back);
        if (text.back) {
            anchor.textContent = text.back;
        }
    }
    anchor = document.querySelector('.privacy-policy-link');
    if (anchor && text.privacy) {
        anchor.textContent = text.privacy;
    }
    submit = document.querySelector('#registerform #wp-submit');
    if (submit && text.register_button) {
        submit.value = text.register_button;
    }
    images = Array.isArray(config.images) ? config.images : [];
    function showImage() {
        if (images.length > 0) {
            body.style.backgroundImage = 'url(' + JSON.stringify(images[imageIndex]) + ')';
        }
    }
    function stop() {
        if (timer !== null) {
            window.clearInterval(timer);
            timer = null;
        }
    }
    function start() {
        stop();
        if (config.mode === 'slideshow' && images.length > 1 && !motion.matches && !paused && !document.hidden) {
            timer = window.setInterval(function () {
                imageIndex = (imageIndex + 1) % images.length;
                showImage();
            }, Math.max(5000, Number(config.interval) || 8000));
        }
        if (control) {
            control.hidden = motion.matches;
            control.textContent = paused ? config.resume : config.pause;
            control.setAttribute('aria-pressed', paused ? 'true' : 'false');
        }
    }
    if (config.mode === 'random' && images.length > 1) {
        imageIndex = Math.floor(Math.random() * images.length);
    }
    showImage();
    if (config.mode === 'slideshow' && images.length > 1) {
        control = document.createElement('button');
        control.type = 'button';
        control.className = 'scst-login-slideshow-control';
        control.addEventListener('click', function () {
            paused = !paused;
            start();
        });
        body.appendChild(control);
        document.addEventListener('visibilitychange', start);
        if (motion.addEventListener) {
            motion.addEventListener('change', start);
        } else {
            motion.addListener(start);
        }
        window.addEventListener('pagehide', stop);
        start();
    }
}());
