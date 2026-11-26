(function (window, $) {
    'use strict';

    $(function () {
        var $root = $('#cnd-form-root');
        var candidateId = $root.attr('data-candidate-id') || null;

        function initForm() {
            if (!window.OGHire.capabilities.can('can_view_all_candidates')) {
                $root.prop('hidden', true);
                $('#cnd-form-denied').prop('hidden', false);
                return;
            }
            $('#cnd-form-denied').prop('hidden', true);
            $root.prop('hidden', false);

            var tasks = [window.OGHireServices.masters()];
            if (candidateId) tasks.push(window.OGHireServices.candidate(candidateId));

            Promise.all(tasks).then(function (results) {
                var masters = results[0];
                var cand = results[1] || null;
                var esc = window.OGHire.format.esc;

                $('#cf-designation').html(
                    '<option value="">Select designation…</option>' +
                    masters.designations.map(function (d) {
                        return '<option value="' + esc(d.id) + '">' + esc(d.name) + '</option>';
                    }).join('')
                );

                $('#cf-stage').html(
                    Object.keys(masters.stages).map(function (k) {
                        return '<option value="' + esc(k) + '">' + esc(masters.stages[k]) + '</option>';
                    }).join('')
                ).val('SCREENED');

                if (cand) {
                    $('#cf-name').val(cand.name);
                    $('#cf-phone').val(cand.phone || '');
                    $('#cf-designation').val(cand.d);
                    $('#cf-stage').val(cand.stage);
                    $('#cf-email').val(cand.email || '');
                    $('#cf-city').val(cand.city || '');
                    $('#cf-summary').val(cand.screening_summary || '');
                }
            }).catch(function (err) {
                window.OGHire.toast(err.message, 'err');
            });
        }

        initForm();

        $('#candidate-edit-form').on('submit', function (e) {
            e.preventDefault();
            var $form = $(this);
            var val = window.OGHire.validation;
            val.clearErrors($form);

            var body = {
                name: $.trim($('#cf-name').val()),
                phone: $.trim($('#cf-phone').val()),
                country_code: $('#cf-country-code').val() || null,
                d: $('#cf-designation').val(),
                stage: $('#cf-stage').val(),
                email: $.trim($('#cf-email').val()),
                city: $.trim($('#cf-city').val()),
                screening_summary: $.trim($('#cf-summary').val())
            };

            var ok = true;
            if (!body.name) {
                val.setFieldError($form, 'name', 'Candidate name is required.');
                ok = false;
            }
            if (!body.d) {
                val.setFieldError($form, 'd', 'Designation is required.');
                ok = false;
            }
            if (body.phone && !/^(\+|00)/.test(body.phone) && !body.country_code) {
                val.setFieldError($form, 'phone', 'Select a country code or enter an international + prefix.');
                ok = false;
            }
            if (!ok) return;

            val.lockSubmit($form, function () {
                return window.OGHireServices.saveCandidate(candidateId, body)
                    .then(function (saved) {
                        window.OGHire.toast((candidateId ? 'Updated ' : 'Created ') + saved.name + '.', 'ok');
                        window.location.href = '/candidates/' + encodeURIComponent(saved.id);
                    })
                    .catch(function (err) {
                        if (err.message.indexOf('Mobile') !== -1) {
                            val.setFieldError($form, 'phone', err.message);
                        }
                        window.OGHire.toast(err.message, 'err');
                    });
            });
        });

        $(document).on('oghire:persona-changed', initForm);
    });
})(window, jQuery);
