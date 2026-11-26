(function (window, $) {
    'use strict';

    var state = {
        designation: '',
        selectedIds: new Set(),
        pool: []
    };

    function updateSelectedCount() {
        $('#asg-selected-count').text(state.selectedIds.size + ' selected');
    }

    function loadAssignments() {
        if (!window.OGHire.capabilities.can('can_assign_candidates')) {
            $('#asg-content').prop('hidden', true);
            $('#asg-denied').prop('hidden', false);
            return;
        }
        $('#asg-denied').prop('hidden', true);
        $('#asg-content').prop('hidden', false);

        window.OGHireServices.assignmentOverview({ designation: state.designation })
            .then(function (res) {
                var fmt = window.OGHire.format;
                state.pool = res.pool;
                $('#asg-pool-count').text(res.unassigned_total + ' unassigned in pool');

                // Designation chips
                var chips = ['<button type="button" class="btn sm ' + (!state.designation ? 'pri' : '') + '" data-des-filter="">All (' + res.unassigned_total + ')</button>'];
                res.by_designation.forEach(function (d) {
                    chips.push('<button type="button" class="btn sm ' + (state.designation === d.id ? 'pri' : '') + '" data-des-filter="' + fmt.esc(d.id) + '">' + fmt.esc(d.name) + ' (' + d.count + ')</button>');
                });
                $('#asg-designation-chips').html(chips.join(''));

                // Caller dropdown & round-robin checkboxes (only initialize if empty)
                if (!$('#asg-single-caller option').length) {
                    $('#asg-single-caller').html(res.callers.map(function (c) {
                        return '<option value="' + fmt.esc(c.name) + '">' + fmt.esc(c.name) + ' (' + fmt.esc(c.role) + ')</option>';
                    }).join(''));

                    $('#asg-rr-callers').html(res.callers.map(function (c) {
                        return '<label style="display:flex;align-items:center;gap:8px;font-size:13px;cursor:pointer;">' +
                            '<input type="checkbox" class="rr-caller-cb" value="' + fmt.esc(c.name) + '" checked> ' +
                            '<span>' + fmt.esc(c.name) + '</span>' +
                            '</label>';
                    }).join(''));
                }

                // Workload table
                $('#asg-workload-wrap').html(
                    '<div class="tablewrap"><table><thead><tr><th>Caller</th><th class="num">Open</th><th class="num">Total</th></tr></thead><tbody>' +
                    res.workload.map(function (w) {
                        return '<tr><td><strong>' + fmt.esc(w.name) + '</strong><span class="sub">' + fmt.esc(w.role) + '</span></td>' +
                            '<td class="num">' + w.open_count + '</td>' +
                            '<td class="num">' + w.total_count + '</td></tr>';
                    }).join('') +
                    '</tbody></table></div>'
                );

                // Unassigned pool table
                if (!res.pool.length) {
                    $('#asg-pool-table').html('<div class="empty">No unassigned candidates in this view.</div>');
                } else {
                    var rows = res.pool.map(function (c) {
                        var checked = state.selectedIds.has(c.id) ? 'checked' : '';
                        return '<tr>' +
                            '<td><input type="checkbox" class="pool-cb" value="' + fmt.esc(c.id) + '" ' + checked + ' aria-label="Select ' + fmt.esc(c.name) + '"></td>' +
                            '<td><a href="/candidates/' + encodeURIComponent(c.id) + '" class="nm">' + fmt.esc(c.name) + '</a>' +
                                '<span class="sub">' + fmt.esc(c.id) + ' · ' + fmt.esc(c.designation) + '</span></td>' +
                            '<td class="opt">' + fmt.esc(c.designation) + '</td>' +
                            '<td class="num opt">' + (c.phone ? fmt.esc(c.phone) : '<span class="sub">No mobile</span>') + '</td>' +
                            '</tr>';
                    }).join('');
                    $('#asg-pool-table').html(
                        '<div class="tablewrap"><table><thead><tr><th><input type="checkbox" id="pool-select-all" aria-label="Select all"></th><th>Candidate</th><th class="opt">Designation</th><th class="opt">Mobile</th></tr></thead>' +
                        '<tbody>' + rows + '</tbody></table></div>'
                    );
                }

                // Reassignment history
                $('#asg-history-table').html(
                    '<div class="tablewrap"><table><thead><tr><th>Candidate</th><th>Movement</th><th class="opt">By</th><th class="opt">When (IST)</th></tr></thead><tbody>' +
                    res.reassignments.map(function (r) {
                        return '<tr><td><strong>' + fmt.esc(r.candidate_name) + '</strong></td>' +
                            '<td>' + fmt.esc(r.from_owner) + ' &rarr; <strong>' + fmt.esc(r.to_owner) + '</strong></td>' +
                            '<td class="opt">' + fmt.esc(r.by) + '</td>' +
                            '<td class="opt">' + fmt.dateTimeIST(r.at) + '</td></tr>';
                    }).join('') +
                    '</tbody></table></div>'
                );

                updateSelectedCount();
            })
            .catch(function (err) {
                window.OGHire.toast(err.message, 'err');
            });
    }

    function executeAssignment(mode, callers) {
        var ids = Array.from(state.selectedIds);
        if (!ids.length) {
            window.OGHire.toast('Select at least one candidate first.', 'err');
            return;
        }
        if (!callers.length) {
            window.OGHire.toast('Select at least one caller.', 'err');
            return;
        }
        window.OGHireServices.assignCandidates({
            candidate_ids: ids,
            callers: callers,
            mode: mode
        }).then(function (res) {
            state.selectedIds.clear();
            window.OGHire.toast('Assigned ' + res.assigned + ' candidate(s) across ' + res.callers.length + ' caller(s).', 'ok');
            loadAssignments();
        }).catch(function (err) {
            window.OGHire.toast(err.message, 'err');
        });
    }

    $(function () {
        loadAssignments();

        $(document).on('click', '[data-des-filter]', function () {
            state.designation = $(this).attr('data-des-filter') || '';
            state.selectedIds.clear();
            loadAssignments();
        });

        $(document).on('change', '.pool-cb', function () {
            var id = $(this).val();
            if ($(this).is(':checked')) state.selectedIds.add(id);
            else state.selectedIds.delete(id);
            updateSelectedCount();
        });

        $(document).on('change', '#pool-select-all', function () {
            var checked = $(this).is(':checked');
            $('.pool-cb').each(function () {
                $(this).prop('checked', checked);
                var id = $(this).val();
                if (checked) state.selectedIds.add(id);
                else state.selectedIds.delete(id);
            });
            updateSelectedCount();
        });

        $('#btn-select-50').on('click', function () {
            state.selectedIds.clear();
            state.pool.slice(0, 50).forEach(function (c) { state.selectedIds.add(c.id); });
            $('.pool-cb').each(function () {
                $(this).prop('checked', state.selectedIds.has($(this).val()));
            });
            updateSelectedCount();
        });

        $('#btn-select-clear').on('click', function () {
            state.selectedIds.clear();
            $('.pool-cb, #pool-select-all').prop('checked', false);
            updateSelectedCount();
        });

        $('#btn-assign-bulk').on('click', function () {
            var caller = $('#asg-single-caller').val();
            executeAssignment('bulk', caller ? [caller] : []);
        });

        $('#btn-assign-rr').on('click', function () {
            var callers = [];
            $('.rr-caller-cb:checked').each(function () { callers.push($(this).val()); });
            executeAssignment('round_robin', callers);
        });

        $(document).on('oghire:persona-changed', loadAssignments);
    });
})(window, jQuery);
