(function (window, $) {
    'use strict';

    var urlParams = new URLSearchParams(window.location.search);
    var state = {
        mine: false,
        unsent: urlParams.get('unsent') === '1'
    };

    function loadInterviews() {
        var caps = window.OGHire.capabilities;
        if (!caps.canAny(['can_schedule_interviews', 'can_submit_feedback', 'can_view_all_candidates'])) {
            $('#itv-content').prop('hidden', true);
            $('#itv-denied').prop('hidden', false);
            return;
        }
        $('#itv-denied').prop('hidden', true);
        $('#itv-content').prop('hidden', false);

        var canAll = caps.can('can_view_all_candidates');
        var effectiveMine = canAll ? state.mine : true;
        $('#btn-itv-toggle').text(effectiveMine ? 'All interviews' : 'Only mine');

        window.OGHireServices.interviews({ mine: effectiveMine, unsent: state.unsent })
            .then(function (res) {
                var fmt = window.OGHire.format;
                var upcoming = res.results.filter(function (i) { return i.status === 'Scheduled'; });
                var completed = res.results.filter(function (i) { return i.status !== 'Scheduled'; });

                $('#itv-count').text(upcoming.length + ' upcoming · ' + completed.length + ' completed');

                if (upcoming.length) {
                    var upRows = upcoming.map(function (i) {
                        var badges = [];
                        if (i.is_deciding) badges.push('<span class="badge warn">Deciding</span>');
                        if (i.is_ceo_final) badges.push('<span class="badge info">CEO Final</span>');
                        return '<tr>' +
                            '<td><a href="/interviews/' + encodeURIComponent(i.id) + '" class="nm">' + fmt.dateTimeIST(i.scheduled_at) + '</a>' +
                                '<span class="sub">' + fmt.esc(i.id) + ' · ' + fmt.esc(i.mode) + '</span></td>' +
                            '<td><a href="/candidates/' + encodeURIComponent(i.cid) + '" class="nm">' + fmt.esc(i.candidate_name) + '</a>' +
                                '<span class="sub">' + fmt.esc(i.designation) + '</span></td>' +
                            '<td class="opt">' + fmt.esc(i.round) + (badges.length ? ' ' + badges.join(' ') : '') + '</td>' +
                            '<td class="opt">' + fmt.esc(i.mode) + '</td>' +
                            '<td class="opt">' + fmt.esc(i.panel.join(', ')) + '</td>' +
                            '<td>' + (i.invite_sent ? '<span class="badge good">Sent</span>' : '<span class="badge bad">Not sent*</span>') + '</td>' +
                            '<td style="text-align:right"><a href="/interviews/' + encodeURIComponent(i.id) + '" class="btn sm">Open</a></td>' +
                            '</tr>';
                    }).join('');
                    $('#itv-upcoming-wrap').html(
                        '<div class="tablewrap"><table>' +
                        '<thead><tr><th>When (IST)</th><th>Candidate</th><th class="opt">Round</th><th class="opt">Mode</th><th class="opt">Panel</th><th>Invite (Manual)</th><th></th></tr></thead>' +
                        '<tbody>' + upRows + '</tbody>' +
                        '</table></div>'
                    );
                } else {
                    $('#itv-upcoming-wrap').html('<div class="empty">No upcoming interviews scheduled.</div>');
                }

                if (completed.length) {
                    var compRows = completed.map(function (i) {
                        var statusBadge = i.status === 'Rescheduled' ? 'warn' : 'good';
                        return '<tr>' +
                            '<td><a href="/interviews/' + encodeURIComponent(i.id) + '" class="nm">' + fmt.dateTimeIST(i.scheduled_at) + '</a></td>' +
                            '<td><a href="/candidates/' + encodeURIComponent(i.cid) + '" class="nm">' + fmt.esc(i.candidate_name) + '</a></td>' +
                            '<td class="opt">' + fmt.esc(i.round) + '</td>' +
                            '<td><span class="badge ' + statusBadge + '">' + fmt.esc(i.status) + '</span></td>' +
                            '<td class="num">' + (i.feedback_count ? i.feedback_count + ' submitted' : '<span class="badge warn">Pending</span>') + '</td>' +
                            '<td style="text-align:right"><a href="/interviews/' + encodeURIComponent(i.id) + '" class="btn sm">View</a></td>' +
                            '</tr>';
                    }).join('');
                    $('#itv-completed-wrap').html(
                        '<div class="tablewrap"><table>' +
                        '<thead><tr><th>When (IST)</th><th>Candidate</th><th class="opt">Round</th><th>Status</th><th>Feedback</th><th></th></tr></thead>' +
                        '<tbody>' + compRows + '</tbody>' +
                        '</table></div>'
                    );
                } else {
                    $('#itv-completed-wrap').html('<div class="empty">No completed interviews yet.</div>');
                }
            })
            .catch(function (err) {
                $('#itv-upcoming-wrap').html('<div class="note bad">' + window.OGHire.format.esc(err.message) + '</div>');
            });
    }

    $(function () {
        loadInterviews();

        $('#btn-itv-toggle').on('click', function () {
            state.mine = !state.mine;
            loadInterviews();
        });

        $(document).on('oghire:persona-changed', loadInterviews);
    });
})(window, jQuery);
