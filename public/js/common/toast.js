(function (window, $) {
    'use strict';

    window.OGHire = window.OGHire || {};
    var toastTimer = null;

    /**
     * Display a centralized toast notification.
     * @param {string} message
     * @param {'info'|'ok'|'err'} [type='info']
     */
    function showToast(message, type) {
        var $el = $('#toast');
        if (!$el.length) return;

        var cls = 'toast';
        if (type === 'err' || type === true) cls += ' err';
        else if (type === 'ok') cls += ' ok';

        $el.attr('class', cls).text(message).prop('hidden', false);

        clearTimeout(toastTimer);
        toastTimer = setTimeout(function () {
            $el.prop('hidden', true);
        }, 4200);
    }

    window.OGHire.toast = showToast;
})(window, jQuery);
