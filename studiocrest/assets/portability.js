/* global scstPortability: false */
/* jshint strict: true, undef: true, unused: true, browser: true */
(function () {
    'use strict';
    function scstStart() {
        Array.prototype.forEach.call(document.querySelectorAll('.scst-role-priority'), function (list) {
            var dragged = null;
            var status = list.parentNode.querySelector('.scst-role-order-status');
            if (list.getAttribute('data-scst-ready') === 'true') { return; }
            list.setAttribute('data-scst-ready', 'true');
            function scstChanged() {
                Array.prototype.forEach.call(list.children, function (row, index) {
                    row.querySelector('[data-scst-role-move="up"]').disabled = index === 0;
                    row.querySelector('[data-scst-role-move="down"]').disabled = index === list.children.length - 1;
                });
                if (status) { status.textContent = typeof scstPortability === 'object' ? scstPortability.moved : 'Role order updated. Save to keep this order.'; }
            }
            list.addEventListener('click', function (event) {
                var button = event.target.closest('[data-scst-role-move]');
                var row;
                var direction;
                var sibling;
                if (!button || !list.contains(button)) { return; }
                row = button.closest('li');
                direction = button.getAttribute('data-scst-role-move');
                sibling = direction === 'up' ? row.previousElementSibling : row.nextElementSibling;
                if (!sibling) { return; }
                list.insertBefore(row, direction === 'up' ? sibling : sibling.nextElementSibling);
                scstChanged();
                if (button.disabled) {
                    row.querySelector('[data-scst-role-move="' + (direction === 'up' ? 'down' : 'up') + '"]').focus();
                } else { button.focus(); }
            });
            list.addEventListener('dragstart', function (event) {
                var row = event.target.closest('li');
                if (!row || !list.contains(row) || event.target.closest('input,button,a,select')) { event.preventDefault(); return; }
                dragged = row;
                row.classList.add('scst-role-dragging');
                if (event.dataTransfer) { event.dataTransfer.effectAllowed = 'move'; event.dataTransfer.setData('text/plain', 'scst-role'); }
            });
            list.addEventListener('dragover', function (event) {
                if (dragged && list.contains(dragged)) { event.preventDefault(); }
            });
            list.addEventListener('drop', function (event) {
                var row = event.target.closest('li');
                var rectangle;
                if (!dragged || !row || row === dragged || !list.contains(row)) { return; }
                event.preventDefault();
                rectangle = row.getBoundingClientRect();
                list.insertBefore(dragged, event.clientY < rectangle.top + rectangle.height / 2 ? row : row.nextElementSibling);
                scstChanged();
            });
            list.addEventListener('dragend', function () {
                if (dragged) { dragged.classList.remove('scst-role-dragging'); }
                dragged = null;
            });
        });
    }
    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', scstStart); } else { scstStart(); }
}());
