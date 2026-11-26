(function (window, $) {
    'use strict';

    var TODAY = '2026-11-26';
    var urlParams = new URLSearchParams(window.location.search);
    var state = {
        mine: urlParams.get('mine') === '1',
        filter: urlParams.get('filter') || ''
    };

    function loadQueue() {
        var caps = window.OGHire.capabilities;
        if (!caps.canAny(['can_log_calls', 'can_view_all_candidates'])) {
            $('#queue-content').prop('hidden', true);
            $('#queue-denied').prop('hidden', false);
            return;
        }
        $('#queue-denied').prop('hidden', true);
        $('#queue-content').prop('hidden', false);

        var canAll = caps.can('can_view_all_candidates');
        var effectiveMine = canAll ? state.mine : true;
        $('#btn-toggle-mine').text(effectiveMine ? 'Show everyone' : 'Only mine');

        window.OGHireServices.queue({ mine: effectiveMine, filter: state.filter })
            .then(function (res) {
                var fmt = window.OGHire.format;
                $('#queue-count').text(res.count + ' in queue (CAL-6 priority)');

                if (res.excluded_missing_mobile > 0) {
                    $('#queue-missing-note')
                        .html(res.excluded_missing_mobile + ' active candidate(s) have no mobile number and are excluded from the call queue. <a href="/candidates?missing_mobile=1" style="color:var(--accent)">View missing-mobile list</a>')
                        .prop('hidden', false);
                } else {
                    $('#queue-missing-note').prop('hidden', true);
                }

                if (!res.results.length) {
                    $('#queue-table-wrap').html('<div class="empty">No candidates currently waiting in this queue.</div>');
                    return;
                }

                var rowsHtml = res.results.map(function (c) {
                    var followupHtml = '<span class="sub">Never called</span>';
                    if (c.followup) {
                        followupHtml = c.followup <= TODAY
                            ? '<span class="badge due">' + fmt.date(c.followup) + '</span>'
                            : fmt.date(c.followup);
                    } else if (c.last_called_at) {
                        followupHtml = '<span class="sub">Last: ' + fmt.dateTimeIST(c.last_called_at) + '</span>';
                    }

                    return '<tr>' +
                        '<td>' +
                            '<a href="/candidates/' + encodeURIComponent(c.id) + '" class="nm">' + fmt.esc(c.name) + '</a>' +
                            '<span class="sub">' + fmt.esc(c.designation) + ' · ' + fmt.esc(c.screening_summary) + '</span>' +
                        '</td>' +
                        '<td class="opt">' + fmt.esc(c.designation) + '</td>' +
                        '<td class="num">' + fmt.esc(c.phone) + '</td>' +
                        '<td class="num opt">' + c.attempts + '</td>' +
                        '<td class="opt">' + followupHtml + '</td>' +
                        '<td class="opt">' + (c.owner ? fmt.esc(c.owner) : '<span class="sub">Unassigned</span>') + '</td>' +
                        '<td style="text-align:right">' +
                            '<a href="/candidates/' + encodeURIComponent(c.id) + '" class="btn pri sm">Call</a>' +
                        '</td>' +
                        '</tr>';
                }).join('');

                $('#queue-table-wrap').html(
                    '<div class="tablewrap"><table>' +
                    '<thead><tr>' +
                        '<th>Candidate</th>' +
                        '<th class="opt">Designation</th>' +
                        '<th>Mobile</th>' +
                        '<th class="num opt">Attempts</th>' +
                        '<th class="opt">Follow-up / Last Call</th>' +
                        '<th class="opt">Assigned To</th>' +
                        '<th></th>' +
                    '</tr></thead>' +
                    '<tbody>' + rowsHtml + '</tbody>' +
                    '</table></div>'
                );
            })
            .catch(function (err) {
                $('#queue-table-wrap').html('<div class="note bad">' + window.OGHire.format.esc(err.message) + '</div>');
            });
    }

    $(function () {
        loadQueue();

        $('#btn-toggle-mine').on('click', function () {
            state.mine = !state.mine;
            loadQueue();
        });

        $(document).on('oghire:persona-changed', loadQueue);
    });
})(window, jQuery);
