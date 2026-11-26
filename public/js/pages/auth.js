(function (window, $) {
    'use strict';

    $(function () {
        var params = new URLSearchParams(window.location.search);
        if (params.get('expired') === '1') {
            $('#auth-session-expired').prop('hidden', false);
        }

        $(document).on('click', '[data-toggle-pw]', function () {
            var $btn = $(this);
            var $input = $($btn.attr('data-toggle-pw'));
            var isPassword = $input.attr('type') === 'password';
            $input.attr('type', isPassword ? 'text' : 'password');
            $btn.text(isPassword ? 'Hide' : 'Show')
                .attr('aria-pressed', String(isPassword))
                .attr('aria-label', isPassword ? 'Hide password' : 'Show password');
        });

        $('#login-form').on('submit', function (e) {
            e.preventDefault();
            var $form = $(this);
            var val = window.OGHire.validation;
            val.clearErrors($form);
            $('#auth-feedback').prop('hidden', true).text('');

            var username = $.trim($('#login-username').val());
            var password = $('#login-password').val();
            var valid = true;

            if (!username) {
                val.setFieldError($form, 'username', 'Username is required.');
                valid = false;
            }
            if (!password) {
                val.setFieldError($form, 'password', 'Password is required.');
                valid = false;
            }
            if (!valid) return;

            val.lockSubmit($form, function () {
                return window.OGHireServices.login(username, password)
                    .then(function (res) {
                        if (window.OGHireConfig && res && res.username) {
                            window.OGHireConfig.user = res;
                            if (window.OGHire && typeof window.OGHire.syncAuthUI === 'function') {
                                window.OGHire.syncAuthUI(res);
                            }
                        }
                        if (res && res.force_password_change) {
                            window.OGHire.toast('Password change required before continuing.', 'info');
                            window.location.href = '/password/change';
                            return;
                        }
                        window.OGHire.toast('Signed in successfully.', 'ok');
                        window.location.href = '/work';
                    })
                    .catch(function (err) {
                        $('#auth-feedback').text(err.message).prop('hidden', false);
                        window.OGHire.toast(err.message, 'err');
                    });
            });
        });

        $('#password-change-form').on('submit', function (e) {
            e.preventDefault();
            var $form = $(this);
            var val = window.OGHire.validation;
            val.clearErrors($form);
            $('#pw-feedback').prop('hidden', true).text('');

            var curr = $('#pw-current').val();
            var next = $('#pw-new').val();
            var conf = $('#pw-confirm').val();
            var ok = true;

            if (!curr) {
                val.setFieldError($form, 'current_password', 'Current password is required.');
                ok = false;
            }
            if (!next || next.length < 10) {
                val.setFieldError($form, 'new_password', 'New password must be at least 10 characters.');
                ok = false;
            }
            if (next !== conf) {
                val.setFieldError($form, 'new_password_confirmation', 'Passwords do not match.');
                ok = false;
            }
            if (!ok) return;

            val.lockSubmit($form, function () {
                return window.OGHireServices.changePassword({
                    current_password: curr,
                    new_password: next,
                    new_password_confirmation: conf
                }).then(function () {
                    window.OGHire.toast('Password updated successfully.', 'ok');
                    window.location.href = '/work';
                }).catch(function (err) {
                    $('#pw-feedback').text(err.message).prop('hidden', false);
                    window.OGHire.toast(err.message, 'err');
                });
            });
        });

        $('#btn-confirm-logout').on('click', function () {
            window.OGHireServices.logout().then(function () {
                window.OGHire.toast('Signed out.', 'info');
                window.location.href = '/login';
            }).catch(function () {
                window.location.href = '/login';
            });
        });
    });
})(window, jQuery);
