(function (window, $) {
    'use strict';

    var roundsCache = [];

    function selectedPanel() {
        var panel = [];
        $('.sch-panel-cb:checked').each(function () { panel.push($(this).val()); });
        return panel;
    }

    function checkClash() {
        var panel = selectedPanel();
        var dt = $('#sch-datetime').val();
        if (!panel.length || !dt) {
            $('#sch-clash-warning').prop('hidden', true).text('');
            return;
        }
        var isoIst = dt.length === 16 ? dt + ':00+05:30' : dt;
        window.OGHireServices.checkPanelClash(panel, isoIst, null).then(function (res) {
            if (!res.clashes || !res.clashes.length) {
                $('#sch-clash-warning').prop('hidden', true).text('');
                return;
            }
            var fmt = window.OGHire.format;
            var msgs = res.clashes.map(function (c) {
                return fmt.esc(c.panel_members.join(', ')) + ' already scheduled with ' + fmt.esc(c.candidate_name) + ' (' + fmt.esc(c.interview_id) + ' at ' + fmt.dateTimeIST(c.scheduled_at) + ')';
            });
            $('#sch-clash-warning')
                .html('<strong>Panel Clash Warning (Non-blocking):</strong> ' + msgs.join('; '))
                .prop('hidden', false);
        });
    }

    function loadCandidateRounds() {
        var cid = $('#sch-candidate').val();
        if (!cid) return;

        window.OGHireServices.roundsForCandidate(cid).then(function (res) {
            var fmt = window.OGHire.format;
            roundsCache = res.rounds || [];

            if (!res.eligible) {
                $('#sch-round').html('<option value="">No eligible rounds</option>');
                $('#sch-ineligible-note').text(res.ineligible_reason).prop('hidden', false);
                $('#btn-sch-submit').prop('disabled', true);
                return;
            }
            $('#sch-ineligible-note').prop('hidden', true);
            $('#btn-sch-submit').prop('disabled', false);

            $('#sch-round').html(roundsCache.map(function (r) {
                var tags = [];
                if (r.is_deciding) tags.push('Deciding');
                if (r.is_ceo_final) tags.push('CEO Final');
                return '<option value="' + fmt.esc(r.code) + '">' + fmt.esc(r.name) + (tags.length ? ' [' + tags.join(', ') + ']' : '') + '</option>';
            }).join(''));
        }).catch(function (err) {
            window.OGHire.toast(err.message, 'err');
        });
    }

    function initSchedule() {
        if (!window.OGHire.capabilities.can('can_schedule_interviews')) {
            $('#sch-content').prop('hidden', true);
            $('#sch-denied').prop('hidden', false);
            return;
        }
        $('#sch-denied').prop('hidden', true);
        $('#sch-content').prop('hidden', false);

        var urlCid = new URLSearchParams(window.location.search).get('candidate_id') || '';

        Promise.all([
            window.OGHireServices.candidates({ status: 'active', page: 1, page_size: 100 }),
            window.OGHireServices.interviewMeta()
        ]).then(function (results) {
            var cands = results[0].results || [];
            var meta = results[1];
            var esc = window.OGHire.format.esc;

            $('#sch-candidate').html(cands.map(function (c) {
                return '<option value="' + esc(c.id) + '">' + esc(c.name) + ' — ' + esc(c.designation) + ' (' + esc(c.stage) + ')</option>';
            }).join(''));

            if (urlCid) $('#sch-candidate').val(urlCid);
            else if (cands.some(function (c) { return c.id === 'CND_05'; })) $('#sch-candidate').val('CND_05');

            $('#sch-panel-list').html((meta.panel_members || []).map(function (p) {
                return '<label style="display:flex;align-items:center;gap:7px;font-size:13px;cursor:pointer;">' +
                    '<input type="checkbox" class="sch-panel-cb" value="' + esc(p) + '"> ' +
                    '<span>' + esc(p) + '</span>' +
                    '</label>';
            }).join(''));

            loadCandidateRounds();
        }).catch(function (err) {
            window.OGHire.toast(err.message, 'err');
        });
    }

    $(function () {
        initSchedule();

        $('#sch-candidate').on('change', loadCandidateRounds);

        $('#sch-round').on('change', function () {
            var code = $(this).val();
            var r = roundsCache.find(function (x) { return x.code === code; });
            if (r && r.is_ceo_final) {
                $('.sch-panel-cb[value="CEO (Oraiyan Groups)"]').prop('checked', true);
                checkClash();
            }
        });

        $(document).on('change', '.sch-panel-cb, #sch-datetime', checkClash);

        $('#schedule-interview-form').on('submit', function (e) {
            e.preventDefault();
            var $form = $(this);
            var val = window.OGHire.validation;
            val.clearErrors($form);

            var roundCode = $('#sch-round').val();
            var roundObj = roundsCache.find(function (x) { return x.code === roundCode; });
            var dt = $('#sch-datetime').val();
            var panel = selectedPanel();

            if (!roundObj) {
                window.OGHire.toast('Select a valid interview round.', 'err');
                return;
            }
            if (!dt) {
                val.setFieldError($form, 'scheduled_at', 'Date and time are required.');
                return;
            }
            if (!panel.length) {
                window.OGHire.toast('Select at least one panel member.', 'err');
                return;
            }

            var body = {
                candidate_id: $('#sch-candidate').val(),
                round_code: roundObj.code,
                round_name: roundObj.name,
                is_deciding: roundObj.is_deciding,
                is_ceo_final: roundObj.is_ceo_final,
                scheduled_at: dt.length === 16 ? dt + ':00+05:30' : dt,
                mode: $('#sch-mode').val(),
                panel: panel
            };

            val.lockSubmit($form, function () {
                return window.OGHireServices.scheduleInterview(body)
                    .then(function (created) {
                        window.OGHire.toast('Interview ' + created.id + ' scheduled.', 'ok');
                        window.location.href = '/interviews/' + encodeURIComponent(created.id);
                    })
                    .catch(function (err) {
                        window.OGHire.toast(err.message, 'err');
                    });
            });
        });

        $(document).on('oghire:persona-changed', initSchedule);
    });
})(window, jQuery);
