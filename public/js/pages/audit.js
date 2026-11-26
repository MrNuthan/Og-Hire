(function (window, $) {
    'use strict';

    function loadAudit() {
        var caps = window.OGHire.capabilities;
        if (!caps.canAny(['can_manage_users', 'can_view_reports'])) {
            $('#aud-content').prop('hidden', true);
            $('#aud-denied').prop('hidden', false);
            return;
        }
        $('#aud-denied').prop('hidden', true);
        $('#aud-content').prop('hidden', false);

        window.OGHireServices.auditLogs({
            q: $.trim($('#aud-q').val()),
            object_type: $('#aud-type').val()
        }).then(function (res) {
            var fmt = window.OGHire.format;
            var rows = res.results || [];
            $('#aud-count').text(rows.length + ' immutable audit record(s)');

            if (!rows.length) {
                $('#aud-table-wrap').html('<div class="empty">No audit records match this filter.</div>');
                return;
            }

            var html = rows.map(function (a) {
                return '<tr>' +
                    '<td><strong>' + fmt.dateTimeIST(a.at) + '</strong><span class="sub mono">' + fmt.esc(a.id) + '</span></td>' +
                    '<td>' + fmt.esc(a.actor) + '</td>' +
                    '<td><code class="ep">' + fmt.esc(a.action) + '</code></td>' +
                    '<td class="opt">' + fmt.esc(a.object_type) + ' · <span class="mono">' + fmt.esc(a.object_id) + '</span></td>' +
                    '<td class="opt"><span class="sub">Before: ' + fmt.esc(a.before) + '</span><span class="sub">After: ' + fmt.esc(a.after) + '</span></td>' +
                    '</tr>';
            }).join('');

            $('#aud-table-wrap').html(
                '<div class="tablewrap"><table>' +
                '<thead><tr><th>Timestamp (IST)</th><th>Actor</th><th>Action</th><th class="opt">Object</th><th class="opt">Before / After</th></tr></thead>' +
                '<tbody>' + html + '</tbody>' +
                '</table></div>'
            );
        }).catch(function (err) {
            window.OGHire.toast(err.message, 'err');
        });
    }

    $(function () {
        loadAudit();

        $('#btn-aud-filter').on('click', loadAudit);
        $('#btn-aud-reset').on('click', function () {
            $('#aud-q').val('');
            $('#aud-type').val('');
            loadAudit();
        });
        $('#aud-q').on('keydown', function (e) {
            if (e.key === 'Enter') { e.preventDefault(); loadAudit(); }
        });

        $(document).on('oghire:persona-changed', loadAudit);
    });
})(window, jQuery);
