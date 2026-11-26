(function (window, $) {
    'use strict';

    var usersCache = [];
    var rolesCache = [];
    var pendingDeactivateId = null;

    function syncRoleCapsPreview() {
        var rName = $('#usr-role').val();
        var r = rolesCache.find(function (x) { return x.name === rName; });
        if (!r) { $('#usr-role-caps').text(''); return; }
        $('#usr-role-caps').html('<strong>Capabilities (' + r.capabilities.length + '):</strong> ' + r.capabilities.map(function (c) {
            return '<code class="ep" style="margin:2px;">' + window.OGHire.format.esc(c) + '</code>';
        }).join(' '));
    }

    function loadUsers() {
        if (!window.OGHire.capabilities.can('can_manage_users')) {
            $('#usr-content').prop('hidden', true);
            $('#usr-denied').prop('hidden', false);
            return;
        }
        $('#usr-denied').prop('hidden', true);
        $('#usr-content').prop('hidden', false);

        window.OGHireServices.users().then(function (res) {
            var fmt = window.OGHire.format;
            usersCache = res.results || [];
            rolesCache = res.roles || [];

            $('#usr-count').text(usersCache.length + ' user(s) · ' + rolesCache.length + ' roles');

            $('#usr-role').html(rolesCache.map(function (r) {
                return '<option value="' + fmt.esc(r.name) + '">' + fmt.esc(r.name) + '</option>';
            }).join(''));
            syncRoleCapsPreview();

            var rowsHtml = usersCache.map(function (u) {
                var statusBadge = u.is_active
                    ? '<span class="badge good">Active</span>'
                    : '<span class="badge bad">Inactive</span>';
                var toggleLabel = u.is_active ? 'Deactivate' : 'Reactivate';

                return '<tr>' +
                    '<td><strong>' + fmt.esc(u.name) + '</strong>' +
                        '<span class="sub mono">' + fmt.esc(u.username) + (u.force_password_change ? ' · Pw reset pending' : '') + '</span></td>' +
                    '<td>' + fmt.esc(u.role) + '<span class="sub">' + u.capabilities.length + ' capabilities</span></td>' +
                    '<td class="num opt">' + u.assigned_count + '</td>' +
                    '<td>' + statusBadge + '</td>' +
                    '<td style="text-align:right">' +
                        '<div style="display:flex;gap:6px;justify-content:flex-end;flex-wrap:wrap;">' +
                            '<button type="button" class="btn sm" data-usr-edit="' + fmt.esc(u.id) + '">Edit</button>' +
                            '<button type="button" class="btn sm" data-usr-reset="' + fmt.esc(u.id) + '">Reset Pw</button>' +
                            '<button type="button" class="btn sm ' + (u.is_active ? 'danger' : '') + '" data-usr-toggle="' + fmt.esc(u.id) + '">' + toggleLabel + '</button>' +
                        '</div>' +
                    '</td>' +
                    '</tr>';
            }).join('');

            $('#usr-table-wrap').html(
                '<div class="tablewrap"><table>' +
                '<thead><tr><th>User</th><th>Role</th><th class="num opt">Assigned</th><th>Status</th><th></th></tr></thead>' +
                '<tbody>' + rowsHtml + '</tbody>' +
                '</table></div>'
            );

            var roleRows = rolesCache.map(function (r) {
                return '<tr>' +
                    '<td><strong>' + fmt.esc(r.name) + '</strong></td>' +
                    '<td>' + r.capabilities.map(function (c) {
                        return '<code class="ep" style="margin:2px;">' + fmt.esc(c) + '</code>';
                    }).join(' ') + '</td>' +
                    '</tr>';
            }).join('');
            $('#usr-roles-wrap').html(
                '<div class="tablewrap"><table><thead><tr><th>Role</th><th>Capability Flags</th></tr></thead><tbody>' + roleRows + '</tbody></table></div>'
            );
        }).catch(function (err) {
            window.OGHire.toast(err.message, 'err');
        });
    }

    $(function () {
        loadUsers();

        $('#usr-role').on('change', syncRoleCapsPreview);

        function resetPasswordInputs() {
            $('#usr-password').val('').attr('type', 'password');
            $('#usr-password-confirm').val('').attr('type', 'password');
            $('#usr-password-fields [data-toggle-pw]')
                .text('Show')
                .attr('aria-pressed', 'false')
                .attr('aria-label', 'Show password');
        }

        $(document).on('click', '#usr-password-fields [data-toggle-pw]', function () {
            var $btn = $(this);
            var $input = $($btn.attr('data-toggle-pw'));
            var isPassword = $input.attr('type') === 'password';
            $input.attr('type', isPassword ? 'text' : 'password');
            $btn.text(isPassword ? 'Hide' : 'Show')
                .attr('aria-pressed', String(isPassword))
                .attr('aria-label', isPassword ? 'Hide password' : 'Show password');
        });

        $('#btn-usr-new').on('click', function () {
            window.OGHire.validation.clearErrors($('#usr-form'));
            $('#usr-id').val('');
            $('#usr-username').val('');
            $('#usr-name').val('');
            $('#usr-role').prop('selectedIndex', 0);
            resetPasswordInputs();
            $('#usr-password-fields').prop('hidden', false);
            $('#usr-form-modal .modal-head h3').text('Create User');
            syncRoleCapsPreview();
            $('#usr-form-modal').prop('hidden', false);
        });

        $(document).on('click', '[data-usr-edit]', function () {
            var id = $(this).attr('data-usr-edit');
            var u = usersCache.find(function (x) { return x.id === id; });
            if (!u) return;
            window.OGHire.validation.clearErrors($('#usr-form'));
            $('#usr-id').val(u.id);
            $('#usr-username').val(u.username);
            $('#usr-name').val(u.name);
            $('#usr-role').val(u.role);
            resetPasswordInputs();
            $('#usr-password-fields').prop('hidden', true);
            $('#usr-form-modal .modal-head h3').text('Edit User');
            syncRoleCapsPreview();
            $('#usr-form-modal').prop('hidden', false);
        });

        $('#usr-form').on('submit', function (e) {
            e.preventDefault();
            var $form = $(this);
            var val = window.OGHire.validation;
            val.clearErrors($form);

            var id = $('#usr-id').val() || null;
            var body = {
                username: $.trim($('#usr-username').val()),
                name: $.trim($('#usr-name').val()),
                role: $('#usr-role').val()
            };

            var ok = true;
            if (!body.username) { val.setFieldError($form, 'username', 'Username is required.'); ok = false; }
            if (!body.name) { val.setFieldError($form, 'name', 'Full name is required.'); ok = false; }

            if (!id) {
                var pw = $('#usr-password').val();
                var pwConfirm = $('#usr-password-confirm').val();
                if (!pw) {
                    val.setFieldError($form, 'password', 'Initial password is required.');
                    ok = false;
                } else if (pw.length < 10) {
                    val.setFieldError($form, 'password', 'Password must be at least 10 characters.');
                    ok = false;
                }
                if (!pwConfirm) {
                    val.setFieldError($form, 'password_confirmation', 'Please confirm the initial password.');
                    ok = false;
                } else if (pw !== pwConfirm) {
                    val.setFieldError($form, 'password_confirmation', 'Passwords do not match.');
                    ok = false;
                }
                body.password = pw;
                body.password_confirmation = pwConfirm;
            }
            if (!ok) return;

            val.lockSubmit($form, function () {
                return window.OGHireServices.saveUser(id, body).then(function (saved) {
                    resetPasswordInputs();
                    $('#usr-form-modal').prop('hidden', true);
                    window.OGHire.toast((id ? 'Updated ' : 'Created ') + saved.name + '.', 'ok');
                    loadUsers();
                }).catch(function (err) {
                    resetPasswordInputs();
                    if (err.payload && err.payload.errors) {
                        Object.keys(err.payload.errors).forEach(function (field) {
                            var msgs = err.payload.errors[field];
                            if (Array.isArray(msgs) && msgs.length) {
                                val.setFieldError($form, field, msgs[0]);
                            }
                        });
                    }
                    window.OGHire.toast(err.message, 'err');
                });
            });
        });

        $(document).on('click', '[data-usr-reset]', function () {
            var id = $(this).attr('data-usr-reset');
            window.OGHireServices.resetUserPassword(id).then(function (u) {
                window.OGHire.toast('Password reset for ' + u.name + '. Forced change on next login (AUTH-5).', 'ok');
                loadUsers();
            }).catch(function (err) {
                window.OGHire.toast(err.message, 'err');
            });
        });

        $(document).on('click', '[data-usr-toggle]', function () {
            var id = $(this).attr('data-usr-toggle');
            var u = usersCache.find(function (x) { return x.id === id; });
            if (!u) return;

            if (!u.is_active) {
                window.OGHireServices.toggleUserActive(id).then(function () {
                    window.OGHire.toast('Reactivated ' + u.name + '.', 'ok');
                    loadUsers();
                });
                return;
            }

            // USR-3: show assigned-candidate warning before deactivation
            pendingDeactivateId = id;
            var fmt = window.OGHire.format;
            var warnHtml = '<p>Deactivating <strong>' + fmt.esc(u.name) + '</strong> (' + fmt.esc(u.role) + ') prevents sign-in without deleting their audit history.</p>';
            if (u.assigned_count > 0) {
                warnHtml += '<div class="note warn" style="margin-top:10px;">' +
                    '<strong>Assigned Candidates Warning (USR-3):</strong> This user currently holds <strong>' + u.assigned_count + '</strong> active candidate(s) (e.g. ' + fmt.esc(u.assigned_sample.join(', ')) + '). Reassign them so they are not orphaned.' +
                    '</div>';
            }
            $('#usr-deactivate-body').html(warnHtml);
            $('#usr-deactivate-modal').prop('hidden', false);
        });

        $('#btn-confirm-deactivate').on('click', function () {
            if (!pendingDeactivateId) return;
            window.OGHireServices.toggleUserActive(pendingDeactivateId).then(function (u) {
                $('#usr-deactivate-modal').prop('hidden', true);
                pendingDeactivateId = null;
                window.OGHire.toast('Deactivated ' + u.name + '.', 'info');
                loadUsers();
            }).catch(function (err) {
                window.OGHire.toast(err.message, 'err');
            });
        });

        $(document).on('oghire:persona-changed', loadUsers);
    });
})(window, jQuery);
