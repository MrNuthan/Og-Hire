(function (window, $) {
    'use strict';

    var interviewId = null;
    var currentInterview = null;

    function loadInterview() {
        window.OGHireServices.interview(interviewId).then(function (itv) {
            currentInterview = itv;
            var fmt = window.OGHire.format;
            var user = window.OGHire.capabilities.getCurrentUser();

            $('#itv-title').text(itv.candidate_name + ' — ' + itv.round);
            $('#itv-sub').text(itv.id + ' · ' + itv.designation);

            // Lineage note (INT-7)
            var lineage = [];
            if (itv.rescheduled_from) {
                lineage.push('Rescheduled from <a href="/interviews/' + encodeURIComponent(itv.rescheduled_from) + '" style="color:var(--accent)">' + fmt.esc(itv.rescheduled_from) + '</a>');
            }
            if (itv.rescheduled_to) {
                lineage.push('Rescheduled to <a href="/interviews/' + encodeURIComponent(itv.rescheduled_to) + '" style="color:var(--accent)">' + fmt.esc(itv.rescheduled_to) + '</a>');
            }
            if (lineage.length) {
                $('#itv-lineage-note').html('<strong>Reschedule Lineage:</strong> ' + lineage.join(' · ')).prop('hidden', false);
            } else {
                $('#itv-lineage-note').prop('hidden', true);
            }

            var roundBadges = [];
            if (itv.is_deciding) roundBadges.push('<span class="badge warn">Deciding Round</span>');
            if (itv.is_ceo_final) roundBadges.push('<span class="badge info">CEO Final Round</span>');

            var factsHtml = '<dl class="facts">' +
                '<dt>Candidate</dt><dd><a href="/candidates/' + encodeURIComponent(itv.cid) + '" class="nm">' + fmt.esc(itv.candidate_name) + '</a></dd>' +
                '<dt>Designation</dt><dd>' + fmt.esc(itv.designation) + '</dd>' +
                '<dt>Round</dt><dd>' + fmt.esc(itv.round) + (roundBadges.length ? ' ' + roundBadges.join(' ') : '') + '</dd>' +
                '<dt>When (IST)</dt><dd><strong>' + fmt.dateTimeIST(itv.scheduled_at) + '</strong></dd>' +
                '<dt>Mode</dt><dd>' + fmt.esc(itv.mode) + '</dd>' +
                '<dt>Panel</dt><dd>' + fmt.esc(itv.panel.join(', ')) + '</dd>' +
                '<dt>Status</dt><dd><span class="badge ' + (itv.status === 'Completed' ? 'good' : (itv.status === 'Rescheduled' ? 'warn' : 'info')) + '">' + fmt.esc(itv.status) + '</span></dd>' +
                '</dl>';

            if (itv.interview_probe) {
                factsHtml += '<div class="note"><strong>Designation Probe:</strong> ' + fmt.esc(itv.interview_probe) + '</div>';
            }
            $('#itv-facts-wrap').html(factsHtml);

            // Disable reschedule if already rescheduled or completed
            $('#btn-open-reschedule').prop('disabled', itv.status === 'Rescheduled');

            // Render submitted feedbacks
            if (itv.feedbacks && itv.feedbacks.length) {
                $('#itv-feedback-list').html('<ul class="timeline">' + itv.feedbacks.map(function (fb) {
                    var scoreText = (fb.scores || []).map(function (s) {
                        return fmt.esc(s.criterion) + ': <strong>' + s.score + '/5</strong>';
                    }).join(' · ');
                    return '<li>' +
                        '<strong>' + fmt.esc(fb.panel_member) + '</strong> · <span class="badge ' + ((fb.verdict === 'PASS' || fb.verdict === 'Cleared') ? 'good' : ((fb.verdict === 'REJECT' || fb.verdict === 'Rejected') ? 'bad' : 'warn')) + '">' + fmt.esc(fb.verdict) + '</span> ' +
                        '<span class="when">' + fmt.dateTimeIST(fb.submitted_at) + '</span>' +
                        (scoreText ? '<div style="margin-top:4px;font-size:12.5px;color:var(--ink-2);">' + scoreText + '</div>' : '') +
                        (fb.notes ? '<div style="margin-top:4px;">' + fmt.esc(fb.notes) + '</div>' : '') +
                        '</li>';
                }).join('') + '</ul>');
            } else {
                $('#itv-feedback-list').html('<div class="empty" style="padding:18px 0;">No feedback submitted yet.</div>');
            }

            // Scorecard criteria & INT-4 / INT-6 locks
            var criteriaHtml = (itv.criteria || []).map(function (cr, idx) {
                return '<div>' +
                    '<label for="crit-' + idx + '">' + fmt.esc(cr.criterion) + ' (' + cr.weight + '%)</label>' +
                    '<select id="crit-' + idx + '" class="fb-criterion-score" data-criterion="' + fmt.esc(cr.criterion) + '">' +
                        '<option value="5">5 — Strong Hire / Exceeds</option>' +
                        '<option value="4" selected>4 — Good / Meets Bar</option>' +
                        '<option value="3">3 — Borderline</option>' +
                        '<option value="2">2 — Below Bar</option>' +
                        '<option value="1">1 — Do Not Proceed</option>' +
                    '</select>' +
                    '</div>';
            }).join('');
            $('#itv-criteria-inputs').html(criteriaHtml);

            var alreadySubmitted = (itv.feedbacks || []).some(function (f) { return f.panel_member === user.name; });
            var ceoBlocked = itv.is_ceo_final && user.role !== 'CEO';

            $('#itv-ceo-note').prop('hidden', !itv.is_ceo_final);

            if (alreadySubmitted) {
                $('#itv-locked-note').text('You (' + user.name + ') have already submitted feedback for this interview. Resubmission is blocked (INT-6).').prop('hidden', false);
                $('#itv-feedback-form').prop('hidden', true);
            } else if (ceoBlocked) {
                $('#itv-locked-note').prop('hidden', true);
                $('#itv-feedback-form').prop('hidden', true);
            } else {
                $('#itv-locked-note').prop('hidden', true);
                $('#itv-feedback-form').prop('hidden', itv.status === 'Rescheduled');
            }

            window.OGHire.capabilities.applyVisibility('#itv-detail-root');
        }).catch(function (err) {
            $('#itv-facts-wrap').html('<div class="note bad">' + window.OGHire.format.esc(err.message) + '</div>');
        });
    }

    function checkRescheduleClash() {
        if (!currentInterview) return;
        var dt = $('#rs-datetime').val();
        if (!dt) return;
        var isoIst = dt.length === 16 ? dt + ':00+05:30' : dt;
        window.OGHireServices.checkPanelClash(currentInterview.panel, isoIst, currentInterview.id).then(function (res) {
            if (res.clashes && res.clashes.length) {
                $('#rs-clash-warning').html('<strong>Panel Clash Warning:</strong> ' + window.OGHire.format.esc(res.clashes[0].panel_members.join(', ')) + ' has an overlapping interview.').prop('hidden', false);
            } else {
                $('#rs-clash-warning').prop('hidden', true);
            }
        });
    }

    $(function () {
        interviewId = $('#itv-detail-root').attr('data-interview-id');
        loadInterview();

        $('#btn-open-reschedule').on('click', function () {
            if (currentInterview) $('#rs-mode').val(currentInterview.mode);
            $('#reschedule-modal').prop('hidden', false);
            checkRescheduleClash();
        });

        $('#rs-datetime').on('change', checkRescheduleClash);

        $('#reschedule-form').on('submit', function (e) {
            e.preventDefault();
            var $form = $(this);
            var dt = $('#rs-datetime').val();
            if (!dt) {
                window.OGHire.toast('Select a new date and time.', 'err');
                return;
            }
            window.OGHire.validation.lockSubmit($form, function () {
                return window.OGHireServices.rescheduleInterview(interviewId, {
                    scheduled_at: dt.length === 16 ? dt + ':00+05:30' : dt,
                    mode: $('#rs-mode').val()
                }).then(function (newItv) {
                    $('#reschedule-modal').prop('hidden', true);
                    window.OGHire.toast('Rescheduled to ' + newItv.id + '. Original preserved.', 'ok');
                    window.location.href = '/interviews/' + encodeURIComponent(newItv.id);
                }).catch(function (err) {
                    window.OGHire.toast(err.message, 'err');
                });
            });
        });

        $('#itv-feedback-form').on('submit', function (e) {
            e.preventDefault();
            var $form = $(this);
            var val = window.OGHire.validation;
            val.clearErrors($form);

            var verdict = $('#fb-verdict').val();
            if (!verdict) {
                val.setFieldError($form, 'verdict', 'Overall verdict is required.');
                return;
            }

            var scores = [];
            $('.fb-criterion-score').each(function () {
                scores.push({
                    criterion: $(this).attr('data-criterion'),
                    score: Number($(this).val())
                });
            });

            val.lockSubmit($form, function () {
                return window.OGHireServices.submitFeedback(interviewId, {
                    verdict: verdict,
                    notes: $.trim($('#fb-notes').val()),
                    scores: scores
                }).then(function () {
                    window.OGHire.toast('Scorecard submitted.', 'ok');
                    loadInterview();
                }).catch(function (err) {
                    window.OGHire.toast(err.message, 'err');
                });
            });
        });

        $(document).on('oghire:persona-changed', loadInterview);
    });
})(window, jQuery);
