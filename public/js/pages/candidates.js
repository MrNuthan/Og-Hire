(function (window, $) {
    'use strict';

    var urlParams = new URLSearchParams(window.location.search);
    var state = {
        q: urlParams.get('q') || '',
        designation: urlParams.get('designation') || '',
        stage: urlParams.get('stage') || '',
        status: urlParams.get('status') || '',
        missing_mobile: urlParams.get('missing_mobile') === '1',
        ordering: 'name',
        page: 1,
        page_size: 10
    };
    var mastersCache = null;

    function pageNumbers(page, total) {
        if (total <= 7) {
            return Array.from({ length: total }, function (_, i) { return i + 1; });
        }
        var set = new Set([1, total, page, page - 1, page + 1]);
        var nums = Array.from(set).filter(function (n) { return n >= 1 && n <= total; }).sort(function (a, b) { return a - b; });
        var out = [];
        nums.forEach(function (n, idx) {
            if (idx > 0 && n - nums[idx - 1] > 1) out.push('…');
            out.push(n);
        });
        return out;
    }

    function populateFilters(masters) {
        if (mastersCache) return;
        mastersCache = masters;
        var esc = window.OGHire.format.esc;

        var dOpts = '<option value="">All designations</option>' +
            masters.designations.map(function (d) {
                return '<option value="' + esc(d.id) + '">' + esc(d.name) + '</option>';
            }).join('');
        $('#f-designation').html(dOpts).val(state.designation);

        var sOpts = '<option value="">All stages</option>' +
            Object.keys(masters.stages).map(function (k) {
                return '<option value="' + esc(k) + '">' + esc(masters.stages[k]) + '</option>';
            }).join('');
        $('#f-stage').html(sOpts).val(state.stage);
    }

    function thHtml(field, label, extraClass) {
        var dir = state.ordering === field ? 'ascending' : (state.ordering === '-' + field ? 'descending' : null);
        var arrow = state.ordering === '-' + field ? '&#9660;' : '&#9650;';
        return '<th class="s ' + (extraClass || '') + '" data-sort="' + field + '" ' +
            (dir ? 'aria-sort="' + dir + '"' : '') + '>' + label + ' <span class="ar">' + arrow + '</span></th>';
    }

    function loadCandidates() {
        var caps = window.OGHire.capabilities;
        if (!caps.canAny(['can_view_all_candidates', 'can_log_calls', 'can_assign_candidates'])) {
            $('#cnd-content').prop('hidden', true);
            $('#cnd-denied').prop('hidden', false);
            return;
        }
        $('#cnd-denied').prop('hidden', true);
        $('#cnd-content').prop('hidden', false);

        $('#f-q').val(state.q);
        $('#f-status').val(state.status);
        $('#f-missing-mobile').prop('checked', state.missing_mobile);

        Promise.all([
            window.OGHireServices.masters(),
            window.OGHireServices.candidates({
                q: state.q,
                designation: state.designation,
                stage: state.stage,
                status: state.status,
                missing_mobile: state.missing_mobile ? '1' : '',
                ordering: state.ordering,
                page: state.page,
                page_size: state.page_size
            })
        ]).then(function (results) {
            var masters = results[0];
            var res = results[1];
            var fmt = window.OGHire.format;

            populateFilters(masters);
            $('#cnd-count').text(res.count + ' matching');

            if (!res.results.length) {
                $('#cnd-table-wrap').html('<div class="empty">No candidates match the selected filters.</div>');
                return;
            }

            var first = (res.page - 1) * res.page_size + 1;
            var last = Math.min(res.page * res.page_size, res.count);

            var rowsHtml = res.results.map(function (c) {
                var flags = [];
                if (!c.phone) flags.push('<span class="badge bad">No mobile</span>');
                if (!c.is_active) {
                    flags.push('<span class="badge warn">Inactive' + (c.merged_into ? ' → ' + fmt.esc(c.merged_into) : '') + '</span>');
                }
                var stageLabel = masters.stages[c.stage] || c.stage;

                return '<tr>' +
                    '<td>' +
                        '<a href="/candidates/' + encodeURIComponent(c.id) + '" class="nm">' + fmt.esc(c.name) + '</a>' +
                        '<span class="sub">' + fmt.esc(c.id) + ' · ' + fmt.esc(c.designation) + '</span>' +
                        (flags.length ? '<div style="margin-top:4px;display:flex;gap:4px;flex-wrap:wrap;">' + flags.join('') + '</div>' : '') +
                    '</td>' +
                    '<td class="opt">' + fmt.esc(c.designation) + '</td>' +
                    '<td>' + fmt.esc(stageLabel) + '</td>' +
                    '<td class="num opt">' + (c.phone ? fmt.esc(c.phone) : '<span class="sub">—</span>') + '</td>' +
                    '<td class="opt">' + (c.owner ? fmt.esc(c.owner) : '<span class="sub">Unassigned</span>') + '</td>' +
                    '<td class="num opt">' + c.attempts + '</td>' +
                    '</tr>';
            }).join('');

            var pagerBtns = pageNumbers(res.page, res.num_pages).map(function (n) {
                if (n === '…') return '<span style="padding:5px 2px">…</span>';
                return '<button type="button" data-page="' + n + '" aria-current="' + (n === res.page) + '">' + n + '</button>';
            }).join('');

            $('#cnd-table-wrap').html(
                '<div class="tablewrap"><table>' +
                '<thead><tr>' +
                    thHtml('name', 'Candidate') +
                    thHtml('designation', 'Designation', 'opt') +
                    thHtml('stage', 'Stage') +
                    thHtml('phone', 'Mobile', 'opt') +
                    thHtml('owner', 'Assigned To', 'opt') +
                    thHtml('attempts', 'Calls', 'num opt') +
                '</tr></thead>' +
                '<tbody>' + rowsHtml + '</tbody>' +
                '</table></div>' +
                '<div class="pager">' +
                    '<span>Showing ' + first + '–' + last + ' of ' + res.count + '</span>' +
                    '<div class="pages">' +
                        '<button type="button" data-page="' + (res.page - 1) + '" ' + (res.page <= 1 ? 'disabled' : '') + '>Prev</button>' +
                        pagerBtns +
                        '<button type="button" data-page="' + (res.page + 1) + '" ' + (res.page >= res.num_pages ? 'disabled' : '') + '>Next</button>' +
                    '</div>' +
                '</div>'
            );
        }).catch(function (err) {
            $('#cnd-table-wrap').html('<div class="note bad">' + window.OGHire.format.esc(err.message) + '</div>');
        });
    }

    $(function () {
        loadCandidates();

        $('#btn-cnd-filter').on('click', function () {
            state.q = $.trim($('#f-q').val());
            state.designation = $('#f-designation').val();
            state.stage = $('#f-stage').val();
            state.status = $('#f-status').val();
            state.missing_mobile = $('#f-missing-mobile').is(':checked');
            state.page = 1;
            loadCandidates();
        });

        $('#btn-cnd-reset').on('click', function () {
            state.q = '';
            state.designation = '';
            state.stage = '';
            state.status = '';
            state.missing_mobile = false;
            state.page = 1;
            $('#f-designation').val('');
            $('#f-stage').val('');
            loadCandidates();
        });

        $('#f-q').on('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                $('#btn-cnd-filter').trigger('click');
            }
        });

        $(document).on('click', '#cnd-table-wrap [data-sort]', function () {
            var field = $(this).attr('data-sort');
            state.ordering = state.ordering === field ? '-' + field : field;
            state.page = 1;
            loadCandidates();
        });

        $(document).on('click', '#cnd-table-wrap [data-page]', function () {
            var p = Number($(this).attr('data-page'));
            if (p >= 1) {
                state.page = p;
                loadCandidates();
            }
        });

        $('#btn-cnd-export').on('click', function () {
            window.OGHireServices.candidates({
                q: state.q,
                designation: state.designation,
                stage: state.stage,
                status: state.status,
                missing_mobile: state.missing_mobile ? '1' : '',
                ordering: state.ordering,
                page: 1,
                page_size: 500
            }).then(function (res) {
                if (!res.results.length) {
                    window.OGHire.toast('No matching candidates to export.', 'err');
                    return;
                }
                var headers = ['ID', 'Name', 'Designation', 'Stage', 'Mobile', 'Email', 'City', 'Assigned To', 'Attempts', 'Active', 'Inactive Reason', 'Merged Into'];
                var csvCell = function (val) {
                    var s = String(val ?? '').replace(/"/g, '""');
                    return '"' + s + '"';
                };
                var lines = [headers.map(csvCell).join(',')];
                res.results.forEach(function (c) {
                    lines.push([
                        c.id, c.name, c.designation, c.stage, c.phone || '', c.email || '',
                        c.city || '', c.owner || '', c.attempts, c.is_active ? 'Yes' : 'No',
                        c.inactive_reason || '', c.merged_into || ''
                    ].map(csvCell).join(','));
                });
                var blob = new Blob(['\uFEFF' + lines.join('\r\n')], { type: 'text/csv;charset=utf-8;' });
                var url = URL.createObjectURL(blob);
                var a = document.createElement('a');
                a.href = url;
                a.download = 'og-hire-candidates-export.csv';
                document.body.appendChild(a);
                a.click();
                document.body.removeChild(a);
                URL.revokeObjectURL(url);
                window.OGHire.toast('Exported ' + res.results.length + ' filtered candidate(s) to CSV.', 'ok');
            }).catch(function (err) {
                window.OGHire.toast(err.message, 'err');
            });
        });

        $(document).on('oghire:persona-changed', loadCandidates);
    });
})(window, jQuery);
