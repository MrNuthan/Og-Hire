(function (window, $) {
    'use strict';

    window.OGHire = window.OGHire || {};

    function clearErrors($form) {
        $form.find('.field-error').remove();
        $form.find('.input-error').removeClass('input-error');
    }

    function setFieldError($form, fieldName, message) {
        var $field = $form.find('[name="' + fieldName + '"]').first();
        if (!$field.length) return;
        $field.addClass('input-error');
        var $anchor = $field.closest('.pw-wrap, .auth-pw-wrap');
        $('<div class="field-error"></div>').text(message).insertAfter($anchor.length ? $anchor : $field);
    }

    function isValidIndianMobile(value) {
        return /^[6-9]\d{9}$/.test(String(value || '').trim());
    }

    /**
     * Prevent double submissions on async form submits.
     */
    function lockSubmit($form, promiseFn) {
        var $btn = $form.find('button[type="submit"]').first();
        $btn.prop('disabled', true);
        return Promise.resolve()
            .then(promiseFn)
            .finally(function () {
                $btn.prop('disabled', false);
            });
    }

    window.OGHire.validation = {
        clearErrors: clearErrors,
        setFieldError: setFieldError,
        isValidIndianMobile: isValidIndianMobile,
        lockSubmit: lockSubmit
    };
})(window, jQuery);
