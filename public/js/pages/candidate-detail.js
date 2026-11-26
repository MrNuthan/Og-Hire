(function (window, $) {
    'use strict';

    var outcomesCache = [];
    var candidateId = null;

    function syncOutcomeRequirements() {
        var code = $('#call-outcome').val();
        var o = outcomesCache.find(function (x) { return x.code === code; });
        var needsDate = Boolean(o && o.followup);
        $('#next-date-req').prop('hidden', !needsDate);
    }

    function loadDetail() {
        Promise.all([
            window.OGHireServices.masters(),
            window.OGHireServices.candidate(candidateId)
        ]).then(function (results) {
            var masters = results[0];
            var c = results[1];
            var fmt = window.OGHire.format;

            outcomesCache = masters.outcomes;
            if (!$('#call-outcome option').length) {
                var opts = masters.outcomes.map(function (o) {
                    return '<option value="' + fmt.esc(o.code) + '">' + fmt.esc(o.label) + '</option>';
                }).join('');
                $('#call-outcome').html(opts);
            }
            syncOutcomeRequirements();

            $('#cnd-name').text(c.name);
            $('#cnd-designation-sub').text(c.id + ' · ' + c.designation);

            var alerts = [];
            if (!c.is_active) {
                alerts.push(
                    '<div class="note warn" style="margin-bottom:12px;">' +
                    '<strong>Inactive Record:</strong> ' + fmt.esc(c.inactive_reason || 'Marked inactive') +
                    (c.merged_into ? ' · Merged into <a href="/candidates/' + encodeURIComponent(c.merged_into) + '" style="color:var(--accent)">' + fmt.esc(c.merged_into) + '</a>' : '') +
                    '</div>'
                );
            }
            if (!c.phone) {
                alerts.push('<div class="note bad" style="margin-bottom:12px;"><strong>Missing Mobile Number:</strong> This candidate cannot enter the call queue until a valid mobile number is added.</div>');
            }
            $('#cnd-alerts').html(alerts.join(''));

            var stageLabel = masters.stages[c.stage] || c.stage;
            var factsHtml = '<dl class="facts">' +
                '<dt>Mobile</dt><dd style="font-size:18px;font-weight:700;">' + (c.phone ? fmt.esc(c.phone) : '<em style="font-size:13px;font-weight:400;">No number on file</em>') + '</dd>' +
                '<dt>Stage</dt><dd><span class="badge info">' + fmt.esc(stageLabel) + '</span></dd>' +
                '<dt>Assigned To</dt><dd>' + (c.owner ? fmt.esc(c.owner) : '<span class="sub">Unassigned</span>') + '</dd>' +
                '<dt>Call Attempts</dt><dd class="num">' + c.attempts + '</dd>' +
                '<dt>Next Follow-up</dt><dd>' + (c.followup ? fmt.date(c.followup) : '—') + '</dd>' +
                '<dt>Email</dt><dd>' + (c.email ? fmt.esc(c.email) : '—') + '</dd>' +
                '<dt>City</dt><dd>' + (c.city ? fmt.esc(c.city) : '—') + '</dd>' +
                '<dt>CEO Final Round</dt><dd>' + (c.requires_ceo_final ? '<span class="badge warn">Required</span>' : 'Not required') + '</dd>' +
                '</dl>';

            if (c.interview_probe) {
                factsHtml += '<div class="note"><strong>Designation Probe:</strong> ' + fmt.esc(c.interview_probe) + '</div>';
            }
            if (c.screening_summary) {
                factsHtml += '<div class="note">' + fmt.esc(c.screening_summary) + '</div>';
            }
            $('#cnd-facts-wrap').html(factsHtml);

            if (c.calls && c.calls.length) {
                var callsHtml = '<ul class="timeline">' + c.calls.map(function (x) {
                    return '<li>' +
                        '<strong>Attempt ' + x.n + ' · ' + fmt.esc(x.outcome_label) + '</strong> ' +
                        '<span class="when">' + fmt.dateTimeIST(x.at) + ' · ' + fmt.esc(x.by) + '</span>' +
                        (x.notes ? '<div style="margin-top:4px;">' + fmt.esc(x.notes) + '</div>' : '') +
                        (x.next_call_date ? '<div class="when">Next call: ' + fmt.date(x.next_call_date) + '</div>' : '') +
                        '</li>';
                }).join('') + '</ul>';
                $('#cnd-call-history').html(callsHtml);
            } else {
                $('#cnd-call-history').html('<div class="empty" style="padding:18px 0;">No calls logged yet.</div>');
            }

            if (c.interviews && c.interviews.length) {
                var itvHtml = '<ul class="timeline">' + c.interviews.map(function (i) {
                    return '<li>' +
                        '<strong>' + fmt.esc(i.round) + '</strong> · <span class="badge">' + fmt.esc(i.status) + '</span>' +
                        '<div class="when">' + fmt.dateTimeIST(i.scheduled_at) + ' · ' + fmt.esc(i.mode) + ' · Panel: ' + fmt.esc(i.panel.join(', ')) + '</div>' +
                        '</li>';
                }).join('') + '</ul>';
                $('#cnd-interview-history').html(itvHtml);
            } else {
                $('#cnd-interview-history').html('<div class="empty" style="padding:18px 0;">No interviews scheduled yet.</div>');
            }

            window.OGHire.capabilities.applyVisibility('#cnd-detail-root');
        }).catch(function (err) {
            $('#cnd-facts-wrap').html('<div class="note bad">' + window.OGHire.format.esc(err.message) + '</div>');
        });
    }

    $(function () {
        candidateId = $('#cnd-detail-root').attr('data-candidate-id');
        loadDetail();

        $('#call-outcome').on('change', syncOutcomeRequirements);

        $('#call-log-form').on('submit', function (e) {
            e.preventDefault();
            var $form = $(this);
            var val = window.OGHire.validation;
            val.clearErrors($form);

            var body = {
                outcome: $('#call-outcome').val(),
                notes: $.trim($('#call-notes').val()),
                next_call_date: $('#call-next-date').val(),
                current_ctc: $('#call-curr-ctc').val(),
                expected_ctc: $('#call-exp-ctc').val(),
                notice_period_days: $('#call-notice').val(),
                current_city: $.trim($('#call-city').val())
            };

            var o = outcomesCache.find(function (x) { return x.code === body.outcome; });
            if (o && o.followup && !body.next_call_date) {
                val.setFieldError($form, 'next_call_date', 'Next-call date is required for a callback outcome.');
                window.OGHire.toast('Next-call date is required.', 'err');
                return;
            }

            val.lockSubmit($form, function () {
                return window.OGHireServices.logCall(candidateId, body)
                    .then(function (res) {
                        window.OGHire.toast('Call #' + res.attempt_no + ' logged. Stage: ' + res.stage_label + '.', 'ok');
                        $form[0].reset();
                        loadDetail();
                    })
                    .catch(function (err) {
                        window.OGHire.toast(err.message, 'err');
                    });
            });
        });

        $(document).on('oghire:persona-changed', loadDetail);
    });
})(window, jQuery);
