(function () {
    'use strict';
    Array.prototype.forEach.call(document.querySelectorAll('#toplevel_page_studiocrest a'), function (link) {
        if (link.href === 'https://codecanyon.net/user/webdesigntrade') {
            link.target = '_blank';
            link.rel = 'noopener noreferrer';
        }
    });
}());
