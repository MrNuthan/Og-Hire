(function (window, $) {
    'use strict';

    var designationsCache = [];
    var outcomesCache = [];

    function activeFilters() {
        return {
            search: $.trim($('#mst-des-search').val() || ''),
            is_active: $('#mst-des-active-filter').val() || 'all',
            requires_ceo_final: $('#mst-des-ceo-filter').val() || 'all'
        };
    }

    function renderConfigModal(designationId) {
        var fmt = window.OGHire.format;
        var d = designationsCache.find(function (x) { return x.id === designationId; });
        if (!d) return;

        $('#mst-cfg-des-id').val(d.id);
        $('#mst-cfg-des-label').text(d.name + ' (' + d.id + ')');

        var cRows = (d.criteria || []).map(function (c) {
            return '<tr>' +
                '<td><strong>' + fmt.esc(c.criterion) + '</strong>' +
                (c.description ? '<div class="sub">' + fmt.esc(c.description) + '</div>' : '') + '</td>' +
                '<td>' + fmt.esc(String(c.weight)) + '</td>' +
                '<td>' + fmt.esc(String(c.sort_order)) + '</td>' +
                '<td>' + (c.is_active ? '<span class="badge good">Active</span>' : '<span class="badge">Inactive</span>') + '</td>' +
                '<td style="text-align:right;white-space:nowrap;">' +
                '<button type="button" class="btn sm" data-mst-edit-crit="' + c.id + '">Edit</button> ' +
                '<button type="button" class="btn sm" data-mst-toggle-crit="' + c.id + '">' + (c.is_active ? 'Deactivate' : 'Activate') + '</button>' +
                '</td></tr>';
        }).join('');

        $('#mst-criteria-wrap').html(
            '<div class="tablewrap"><table>' +
            '<thead><tr><th>Criterion</th><th>Weight</th><th>Order</th><th>Status</th><th></th></tr></thead>' +
            '<tbody>' + (cRows || '<tr><td colspan="5" class="sub">No criteria configured yet.</td></tr>') + '</tbody>' +
            '</table></div>'
        );

        var rRows = (d.rounds || []).map(function (r) {
            return '<tr>' +
                '<td><strong>' + fmt.esc(r.round_name) + '</strong></td>' +
                '<td>' + fmt.esc(String(r.round_order)) + '</td>' +
                '<td>' + (r.is_deciding ? '<span class="badge info">Deciding</span>' : '<span class="sub">No</span>') + '</td>' +
                '<td>' + (r.is_ceo_final ? '<span class="badge warn">CEO Final</span>' : '<span class="sub">No</span>') + '</td>' +
                '<td>' + (r.is_active ? '<span class="badge good">Active</span>' : '<span class="badge">Inactive</span>') + '</td>' +
                '<td style="text-align:right;white-space:nowrap;">' +
                '<button type="button" class="btn sm" data-mst-edit-round="' + r.id + '">Edit</button> ' +
                '<button type="button" class="btn sm" data-mst-toggle-round="' + r.id + '">' + (r.is_active ? 'Deactivate' : 'Activate') + '</button>' +
                '</td></tr>';
        }).join('');

        $('#mst-rounds-wrap').html(
            '<div class="tablewrap"><table>' +
            '<thead><tr><th>Round</th><th>Order</th><th>Deciding</th><th>CEO Final</th><th>Status</th><th></th></tr></thead>' +
            '<tbody>' + (rRows || '<tr><td colspan="6" class="sub">No interview rounds configured yet.</td></tr>') + '</tbody>' +
            '</table></div>'
        );
    }

    function loadMasters(openConfigForId) {
        if (!window.OGHire.capabilities.can('can_manage_masters')) {
            $('#mst-content').prop('hidden', true);
            $('#mst-denied').prop('hidden', false);
            return;
        }
        $('#mst-denied').prop('hidden', true);
        $('#mst-content').prop('hidden', false);

        window.OGHireServices.masters(activeFilters()).then(function (m) {
            var fmt = window.OGHire.format;
            designationsCache = m.designations || [];
            outcomesCache = m.outcomes || [];

            var dRows = designationsCache.map(function (d) {
                return '<tr>' +
                    '<td><strong>' + fmt.esc(d.name) + '</strong><span class="sub mono">' + fmt.esc(d.id) + ' · ' + fmt.esc(d.slug) + '</span></td>' +
                    '<td>' + (d.requires_ceo_final ? '<span class="badge info">Required</span>' : '<span class="sub">No</span>') + '</td>' +
                    '<td class="opt">' + ((d.criteria || []).length) + ' criteria · ' + ((d.rounds || []).length) + ' rounds</td>' +
                    '<td>' + (d.is_active ? '<span class="badge good">Active</span>' : '<span class="badge">Inactive</span>') + '</td>' +
                    '<td style="text-align:right;white-space:nowrap;">' +
                    '<button type="button" class="btn sm" data-mst-cfg="' + fmt.esc(d.id) + '">Criteria &amp; Rounds</button> ' +
                    '<button type="button" class="btn sm" data-mst-des="' + fmt.esc(d.id) + '">Edit</button> ' +
                    '<button type="button" class="btn sm" data-mst-des-toggle="' + fmt.esc(d.id) + '">' + (d.is_active ? 'Deactivate' : 'Activate') + '</button>' +
                    '</td></tr>';
            }).join('');

            $('#mst-designations-wrap').html(
                '<div class="tablewrap"><table>' +
                '<thead><tr><th>Designation</th><th>CEO Final Round</th><th class="opt">Structure</th><th>Status</th><th></th></tr></thead>' +
                '<tbody>' + (dRows || '<tr><td colspan="5" class="sub">No designations match current filters.</td></tr>') + '</tbody>' +
                '</table></div>'
            );

            var oRows = outcomesCache.map(function (o) {
                return '<tr>' +
                    '<td><code class="ep">' + fmt.esc(o.code) + '</code>' + (o.is_referenced ? ' <span class="badge">In Use</span>' : '') + '</td>' +
                    '<td>' + fmt.esc(o.label) + '</td>' +
                    '<td class="opt">' + (o.connected ? '<span class="badge good">Yes</span>' : '<span class="sub">No</span>') + '</td>' +
                    '<td class="opt">' + (o.followup ? '<span class="badge warn">Required</span>' : '<span class="sub">No</span>') + '</td>' +
                    '<td><span class="badge">' + fmt.esc(o.stage_action) + '</span></td>' +
                    '<td>' + (o.is_active ? '<span class="badge good">Active</span>' : '<span class="badge">Inactive</span>') + '</td>' +
                    '<td style="text-align:right;white-space:nowrap;">' +
                    '<button type="button" class="btn sm" data-mst-out-edit="' + o.id + '">Edit</button> ' +
                    '<button type="button" class="btn sm" data-mst-out-toggle="' + o.id + '">' + (o.is_active ? 'Deactivate' : 'Activate') + '</button>' +
                    '</td></tr>';
            }).join('');

            $('#mst-outcomes-wrap').html(
                '<div class="tablewrap"><table>' +
                '<thead><tr><th>Code</th><th>Label</th><th class="opt">Connected</th><th class="opt">Next-Call Date</th><th>Stage Action</th><th>Status</th><th></th></tr></thead>' +
                '<tbody>' + oRows + '</tbody>' +
                '</table></div>'
            );

            if (openConfigForId) {
                renderConfigModal(openConfigForId);
            }
        }).catch(function (err) {
            window.OGHire.toast(err.message, 'err');
        });
    }

    $(function () {
        loadMasters();

        $('#mst-des-search').on('input', function () { loadMasters(); });
        $('#mst-des-active-filter, #mst-des-ceo-filter').on('change', function () { loadMasters(); });

        $('#btn-mst-new-des').on('click', function () {
            $('#mst-des-form')[0].reset();
            $('#mst-des-id').val('');
            $('#mst-des-modal').prop('hidden', false);
        });

        $(document).on('click', '[data-mst-des]', function () {
            var id = $(this).attr('data-mst-des');
            var d = designationsCache.find(function (x) { return x.id === id; });
            if (!d) return;
            $('#mst-des-id').val(d.id);
            $('#mst-des-name').val(d.name);
            $('#mst-des-slug').val(d.slug || '');
            $('#mst-des-ceo').prop('checked', Boolean(d.requires_ceo_final));
            $('#mst-des-probe').val(d.interview_probe || '');
            $('#mst-des-modal').prop('hidden', false);
        });

        $(document).on('click', '[data-mst-des-toggle]', function () {
            var id = $(this).attr('data-mst-des-toggle');
            window.OGHireServices.toggleDesignationActive(id).then(function (d) {
                window.OGHire.toast((d.is_active ? 'Activated ' : 'Deactivated ') + d.name + '.', 'ok');
                loadMasters();
            }).catch(function (err) {
                window.OGHire.toast(err.message, 'err');
            });
        });

        $('#mst-des-form').on('submit', function (e) {
            e.preventDefault();
            var id = $('#mst-des-id').val();
            window.OGHireServices.saveDesignation(id || null, {
                name: $.trim($('#mst-des-name').val()),
                slug: $.trim($('#mst-des-slug').val()) || null,
                requires_ceo_final: $('#mst-des-ceo').is(':checked'),
                interview_probe: $.trim($('#mst-des-probe').val())
            }).then(function (d) {
                $('#mst-des-modal').prop('hidden', true);
                window.OGHire.toast('Saved ' + d.name + ' master configuration.', 'ok');
                loadMasters();
            }).catch(function (err) {
                window.OGHire.toast(err.message, 'err');
            });
        });

        $(document).on('click', '[data-mst-cfg]', function () {
            var id = $(this).attr('data-mst-cfg');
            $('#mst-crit-form')[0].reset();
            $('#mst-crit-id').val('');
            $('#mst-round-form')[0].reset();
            $('#mst-round-id').val('');
            renderConfigModal(id);
            $('#mst-config-modal').prop('hidden', false);
        });

        $('#btn-mst-crit-reset').on('click', function () {
            $('#mst-crit-form')[0].reset();
            $('#mst-crit-id').val('');
        });

        $('#btn-mst-round-reset').on('click', function () {
            $('#mst-round-form')[0].reset();
            $('#mst-round-id').val('');
        });

        $(document).on('click', '[data-mst-edit-crit]', function () {
            var critId = Number($(this).attr('data-mst-edit-crit'));
            var desId = $('#mst-cfg-des-id').val();
            var d = designationsCache.find(function (x) { return x.id === desId; });
            var c = d && (d.criteria || []).find(function (x) { return x.id === critId; });
            if (!c) return;
            $('#mst-crit-id').val(c.id);
            $('#mst-crit-name').val(c.criterion);
            $('#mst-crit-weight').val(c.weight);
            $('#mst-crit-order').val(c.sort_order);
            $('#mst-crit-desc').val(c.description || '');
        });

        $(document).on('click', '[data-mst-toggle-crit]', function () {
            var critId = Number($(this).attr('data-mst-toggle-crit'));
            var desId = $('#mst-cfg-des-id').val();
            window.OGHireServices.toggleCriterionActive(desId, critId).then(function () {
                window.OGHire.toast('Updated criterion status.', 'ok');
                loadMasters(desId);
            }).catch(function (err) {
                window.OGHire.toast(err.message, 'err');
            });
        });

        $('#mst-crit-form').on('submit', function (e) {
            e.preventDefault();
            var desId = $('#mst-cfg-des-id').val();
            var critId = $('#mst-crit-id').val() || null;
            window.OGHireServices.saveCriterion(desId, critId, {
                criterion: $.trim($('#mst-crit-name').val()),
                weight: Number($('#mst-crit-weight').val()),
                sort_order: Number($('#mst-crit-order').val()),
                description: $.trim($('#mst-crit-desc').val()) || null
            }).then(function () {
                $('#mst-crit-form')[0].reset();
                $('#mst-crit-id').val('');
                window.OGHire.toast('Saved designation criterion.', 'ok');
                loadMasters(desId);
            }).catch(function (err) {
                window.OGHire.toast(err.message, 'err');
            });
        });

        $(document).on('click', '[data-mst-edit-round]', function () {
            var roundId = Number($(this).attr('data-mst-edit-round'));
            var desId = $('#mst-cfg-des-id').val();
            var d = designationsCache.find(function (x) { return x.id === desId; });
            var r = d && (d.rounds || []).find(function (x) { return x.id === roundId; });
            if (!r) return;
            $('#mst-round-id').val(r.id);
            $('#mst-round-name').val(r.round_name);
            $('#mst-round-order').val(r.round_order);
            $('#mst-round-deciding').prop('checked', Boolean(r.is_deciding));
            $('#mst-round-ceo').prop('checked', Boolean(r.is_ceo_final));
        });

        $(document).on('click', '[data-mst-toggle-round]', function () {
            var roundId = Number($(this).attr('data-mst-toggle-round'));
            var desId = $('#mst-cfg-des-id').val();
            window.OGHireServices.toggleRoundActive(desId, roundId).then(function () {
                window.OGHire.toast('Updated interview round status.', 'ok');
                loadMasters(desId);
            }).catch(function (err) {
                window.OGHire.toast(err.message, 'err');
            });
        });

        $('#mst-round-form').on('submit', function (e) {
            e.preventDefault();
            var desId = $('#mst-cfg-des-id').val();
            var roundId = $('#mst-round-id').val() || null;
            window.OGHireServices.saveRound(desId, roundId, {
                round_name: $.trim($('#mst-round-name').val()),
                round_order: Number($('#mst-round-order').val()),
                is_deciding: $('#mst-round-deciding').is(':checked'),
                is_ceo_final: $('#mst-round-ceo').is(':checked')
            }).then(function () {
                $('#mst-round-form')[0].reset();
                $('#mst-round-id').val('');
                window.OGHire.toast('Saved interview round.', 'ok');
                loadMasters(desId);
            }).catch(function (err) {
                window.OGHire.toast(err.message, 'err');
            });
        });

        $('#btn-mst-new-outcome').on('click', function () {
            $('#mst-out-form')[0].reset();
            $('#mst-out-id').val('');
            $('#mst-out-code').prop('readonly', false);
            $('#mst-out-modal').prop('hidden', false);
        });

        $(document).on('click', '[data-mst-out-edit]', function () {
            var outId = Number($(this).attr('data-mst-out-edit'));
            var o = outcomesCache.find(function (x) { return x.id === outId; });
            if (!o) return;
            $('#mst-out-id').val(o.id);
            $('#mst-out-code').val(o.code).prop('readonly', Boolean(o.is_referenced));
            $('#mst-out-label').val(o.label);
            $('#mst-out-action').val(o.stage_action);
            $('#mst-out-connected').prop('checked', Boolean(o.connected));
            $('#mst-out-followup').prop('checked', Boolean(o.followup));
            $('#mst-out-modal').prop('hidden', false);
        });

        $(document).on('click', '[data-mst-out-toggle]', function () {
            var outId = Number($(this).attr('data-mst-out-toggle'));
            window.OGHireServices.toggleOutcomeActive(outId).then(function (o) {
                window.OGHire.toast((o.is_active ? 'Activated ' : 'Deactivated ') + o.code + '.', 'ok');
                loadMasters();
            }).catch(function (err) {
                window.OGHire.toast(err.message, 'err');
            });
        });

        $('#mst-out-form').on('submit', function (e) {
            e.preventDefault();
            var payload = {
                code: $.trim($('#mst-out-code').val()),
                label: $.trim($('#mst-out-label').val()),
                stage_action: $('#mst-out-action').val(),
                connected: $('#mst-out-connected').is(':checked'),
                followup: $('#mst-out-followup').is(':checked')
            };
            var outId = $('#mst-out-id').val();
            if (outId) {
                payload.id = Number(outId);
            }
            window.OGHireServices.saveOutcome(payload).then(function () {
                $('#mst-out-modal').prop('hidden', true);
                window.OGHire.toast('Saved call outcome master.', 'ok');
                loadMasters();
            }).catch(function (err) {
                window.OGHire.toast(err.message, 'err');
            });
        });

        $(document).on('oghire:persona-changed', function () { loadMasters(); });
    });
})(window, jQuery);
