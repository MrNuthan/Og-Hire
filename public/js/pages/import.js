(function (window, $) {
    'use strict';

    var SAMPLE_ROWS = [
        { name: 'ಕಾವ್ಯ ಶೆಟ್ಟಿ', phone: '9845011111', designation: 'BDE RealEstate Sales', email: 'kavya.s@example.com', city: 'Bengaluru' },
        { name: 'Ramesh Iyer', phone: '9845012345', designation: 'group cfo', email: 'ramesh.iyer@example.com', city: 'Bengaluru' },
        { name: 'Ramesh Duplicate Row', phone: '9845012345', designation: 'GroupCFO', email: 'ramesh.dup@example.com', city: 'Bengaluru' },
        { name: 'Meenakshi Sundaram', phone: '', designation: 'ui ux designer', email: 'meenakshi@example.com', city: 'Chennai' },
        { name: 'Invalid Designation Row', phone: '9845099999', designation: 'UnknownRoleXYZ', email: 'unknown@example.com', city: 'Pune' }
    ];

    var parsedRows = [];
    var previewRows = [];
    var currentBatchId = null;
    var currentFileName = 'import.csv';

    function parseCsvText(text) {
        var lines = text.split(/\r?\n/).map(function (l) { return l.trim(); }).filter(Boolean);
        if (lines.length < 2) return [];
        var headers = lines[0].split(',').map(function (h) { return h.trim().toLowerCase(); });
        return lines.slice(1).map(function (line) {
            var cols = line.split(',').map(function (c) { return c.trim().replace(/^"|"$/g, ''); });
            var row = {};
            headers.forEach(function (h, idx) { row[h] = cols[idx] || ''; });
            return {
                name: row.name || row.full_name || '',
                phone: row.phone || row.mobile || '',
                designation: row.designation || row.role || '',
                email: row.email || '',
                city: row.city || ''
            };
        });
    }

    function runDryRun(rows) {
        if (!rows.length) {
            window.OGHire.toast('No rows found to preview.', 'err');
            return;
        }
        window.OGHireServices.importDryRun(rows, currentFileName, $('#imp-country-code').val() || null).then(function (res) {
            var fmt = window.OGHire.format;
            previewRows = res.rows;
            currentBatchId = res.batch_id || null;
            var s = res.summary;

            $('#imp-summary-kpis').html(
                '<div class="kpi"><div class="l">Create</div><div class="v">' + s.create + '</div></div>' +
                '<div class="kpi"><div class="l">Update</div><div class="v">' + s.update + '</div></div>' +
                '<div class="kpi"><div class="l">Duplicates (Inactive)</div><div class="v">' + s.duplicate_inactive + '</div></div>' +
                '<div class="kpi"><div class="l">Skipped</div><div class="v">' + s.skipped + '</div></div>' +
                '<div class="kpi"><div class="l">Missing Mobile</div><div class="v">' + s.missing_mobile + '</div></div>'
            );

            var rowsHtml = previewRows.map(function (r) {
                var badgeClass = r.action === 'CREATE' ? 'good' : (r.action === 'UPDATE' ? 'info' : (r.action === 'DUPLICATE_INACTIVE' ? 'warn' : 'bad'));
                return '<tr>' +
                    '<td class="num">' + r.row_no + '</td>' +
                    '<td><strong>' + fmt.esc(r.name) + '</strong><span class="sub">' + fmt.esc(r.phone || 'No mobile') + '</span></td>' +
                    '<td class="opt">' + fmt.esc(r.designation_raw) + ' &rarr; ' + (r.matched_designation ? '<strong>' + fmt.esc(r.matched_designation) + '</strong>' : '<span class="sub">No match</span>') + '</td>' +
                    '<td><span class="badge ' + badgeClass + '">' + fmt.esc(r.action) + '</span></td>' +
                    '<td class="opt">' + fmt.esc(r.reason) + '</td>' +
                    '</tr>';
            }).join('');

            $('#imp-preview-table').html(
                '<div class="tablewrap"><table>' +
                '<thead><tr><th>#</th><th>Candidate</th><th class="opt">Designation Match</th><th>Action</th><th class="opt">Details</th></tr></thead>' +
                '<tbody>' + rowsHtml + '</tbody></table></div>'
            );
            $('#imp-result-card').prop('hidden', true);
            $('#imp-preview-card').prop('hidden', false);
        }).catch(function (err) {
            window.OGHire.toast(err.message, 'err');
        });
    }

    function syncAccess() {
        var allowed = window.OGHire.capabilities.can('can_import_candidates');
        $('#imp-content').prop('hidden', !allowed);
        $('#imp-denied').prop('hidden', allowed);
    }

    $(function () {
        syncAccess();

        $('#imp-file').on('change', function () {
            var file = this.files && this.files[0];
            if (!file) { parsedRows = []; return; }

            var ext = file.name.split('.').pop().toLowerCase();
            if (ext === 'csv') {
                var reader = new FileReader();
                reader.onload = function (ev) {
                    parsedRows = parseCsvText(ev.target.result);
                    window.OGHire.toast('Parsed ' + parsedRows.length + ' CSV row(s). Click Run Dry-Run Preview.', 'info');
                };
                reader.readAsText(file, 'UTF-8');
            } else {
                // Excel binary parsing requires server-side PhpSpreadsheet/backend; provide mock Excel rows for frontend demo
                parsedRows = SAMPLE_ROWS.slice();
                window.OGHire.toast('Excel file selected (' + file.name + '). Loaded mock Excel rows for dry-run preview.', 'info');
            }
        });

        $('#btn-load-sample-import').on('click', function () {
            parsedRows = SAMPLE_ROWS.slice();
            runDryRun(parsedRows);
        });

        $('#btn-run-dry').on('click', function () {
            if (!parsedRows.length) {
                window.OGHire.toast('Select a CSV/Excel file or load the sample batch first.', 'err');
                return;
            }
            runDryRun(parsedRows);
        });

        $('#btn-confirm-import').on('click', function () {
            if (!previewRows.length) return;
            window.OGHireServices.confirmImport(previewRows, currentBatchId, $('#imp-country-code').val() || null).then(function (res) {
                currentBatchId = null;
                $('#imp-preview-card').prop('hidden', true);
                $('#imp-result-body').html(
                    '<dl class="facts">' +
                        '<dt>Created</dt><dd class="num">' + res.created + '</dd>' +
                        '<dt>Updated</dt><dd class="num">' + res.updated + '</dd>' +
                        '<dt>Marked Inactive</dt><dd class="num">' + res.inactivated + ' (duplicates preserved)</dd>' +
                        '<dt>Skipped</dt><dd class="num">' + res.skipped + '</dd>' +
                    '</dl>'
                );
                $('#imp-result-card').prop('hidden', false);
                window.OGHire.toast('Import batch ' + (res.batch_id || '') + ' committed.', 'ok');
            }).catch(function (err) {
                window.OGHire.toast(err.message, 'err');
            });
        });

        $('#btn-cancel-import').on('click', function () {
            previewRows = [];
            $('#imp-preview-card').prop('hidden', true);
        });

        $(document).on('oghire:persona-changed', syncAccess);
    });
})(window, jQuery);
