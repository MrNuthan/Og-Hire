(function (window, $) {
    'use strict';

    function checkCandidateEligibility() {
        var cid = $('#ofr-candidate').val();
        if (!cid) return;

        window.OGHireServices.offerEligibility(cid).then(function (res) {
            var fmt = window.OGHire.format;
            if (res.eligible) {
                $('#ofr-blocking-box').prop('hidden', true).text('');
                $('#ofr-eligible-box').prop('hidden', false);
                $('#btn-ofr-propose').prop('disabled', false);
            } else {
                $('#ofr-eligible-box').prop('hidden', true);
                $('#ofr-blocking-box')
                    .html('<strong>Offer Blocked (OFR-3):</strong> ' + res.blocking_reasons.map(fmt.esc).join(' '))
                    .prop('hidden', false);
                $('#btn-ofr-propose').prop('disabled', true);
            }
        }).catch(function (err) {
            window.OGHire.toast(err.message, 'err');
        });
    }

    function loadOffers() {
        var caps = window.OGHire.capabilities;
        if (!caps.canAny(['can_propose_offer', 'can_approve_offer', 'can_view_all_candidates'])) {
            $('#ofr-content').prop('hidden', true);
            $('#ofr-denied').prop('hidden', false);
            return;
        }
        $('#ofr-denied').prop('hidden', true);
        $('#ofr-content').prop('hidden', false);

        var canApprove = caps.can('can_approve_offer');

        Promise.all([
            window.OGHireServices.offers(),
            window.OGHireServices.candidates({ status: 'active', page: 1, page_size: 100 })
        ]).then(function (results) {
            var offers = results[0].results || [];
            var cands = results[1].results || [];
            var fmt = window.OGHire.format;

            $('#ofr-count').text(offers.length + ' offer record(s)');

            if (!$('#ofr-candidate option').length) {
                $('#ofr-candidate').html(cands.map(function (c) {
                    return '<option value="' + fmt.esc(c.id) + '">' + fmt.esc(c.name) + ' — ' + fmt.esc(c.designation) + '</option>';
                }).join(''));
                if (cands.some(function (c) { return c.id === 'CND_05'; })) $('#ofr-candidate').val('CND_05');
            }
            checkCandidateEligibility();

            if (!offers.length) {
                $('#ofr-table-wrap').html('<div class="empty">No offers proposed yet.</div>');
            } else {
                var rowsHtml = offers.map(function (o) {
                    var badgeCls = o.status === 'Approved' ? 'good' : (o.status === 'Rejected' ? 'bad' : 'warn');
                    var decisionInfo = o.approved_by
                        ? fmt.esc(o.approved_by) + '<span class="sub">' + fmt.dateTimeIST(o.decided_at) + '</span>'
                        : '<span class="sub">Awaiting MD</span>';

                    var actionsHtml = '';
                    if (o.status === 'Pending MD Approval' && canApprove) {
                        actionsHtml = '<div style="display:flex;gap:6px;justify-content:flex-end;">' +
                            '<button type="button" class="btn pri sm" data-ofr-decide="' + fmt.esc(o.id) + '" data-decision="Approved">Approve</button>' +
                            '<button type="button" class="btn danger sm" data-ofr-decide="' + fmt.esc(o.id) + '" data-decision="Rejected">Reject</button>' +
                            '</div>';
                    } else {
                        actionsHtml = '<span class="sub">' + (o.status === 'Pending MD Approval' ? 'MD only' : 'Locked') + '</span>';
                    }

                    return '<tr>' +
                        '<td><a href="/candidates/' + encodeURIComponent(o.cid) + '" class="nm">' + fmt.esc(o.candidate_name) + '</a>' +
                            '<span class="sub">' + fmt.esc(o.id) + ' · ' + fmt.esc(o.designation) + '</span></td>' +
                        '<td class="num"><strong>' + fmt.inr(o.proposed_ctc) + '</strong></td>' +
                        '<td><span class="badge ' + badgeCls + '">' + fmt.esc(o.status) + '</span></td>' +
                        '<td class="opt">' + fmt.esc(o.proposed_by) + '<span class="sub">' + fmt.dateTimeIST(o.proposed_at) + '</span></td>' +
                        '<td class="opt">' + decisionInfo + '</td>' +
                        '<td style="text-align:right">' + actionsHtml + '</td>' +
                        '</tr>';
                }).join('');

                $('#ofr-table-wrap').html(
                    '<div class="tablewrap"><table>' +
                    '<thead><tr><th>Candidate</th><th class="num">Proposed CTC</th><th>Status</th><th class="opt">Proposed By</th><th class="opt">MD Decision</th><th></th></tr></thead>' +
                    '<tbody>' + rowsHtml + '</tbody>' +
                    '</table></div>'
                );
            }

            window.OGHire.capabilities.applyVisibility('#ofr-content');
        }).catch(function (err) {
            window.OGHire.toast(err.message, 'err');
        });
    }

    $(function () {
        loadOffers();

        $('#ofr-candidate').on('change', checkCandidateEligibility);

        $('#ofr-ctc').on('input', function () {
            var v = $(this).val();
            $('#ofr-ctc-preview').text(v ? window.OGHire.format.inr(v) : '₹0');
        });

        $('#offer-propose-form').on('submit', function (e) {
            e.preventDefault();
            var $form = $(this);
            var val = window.OGHire.validation;
            val.clearErrors($form);

            var ctc = Number($('#ofr-ctc').val());
            if (!ctc || ctc <= 0) {
                val.setFieldError($form, 'proposed_ctc', 'Enter a valid CTC in ₹.');
                return;
            }

            val.lockSubmit($form, function () {
                return window.OGHireServices.proposeOffer({
                    candidate_id: $('#ofr-candidate').val(),
                    proposed_ctc: ctc,
                    notes: $.trim($('#ofr-notes').val())
                }).then(function (created) {
                    window.OGHire.toast('Offer ' + created.id + ' proposed (' + window.OGHire.format.inr(created.proposed_ctc) + '). Pending MD approval.', 'ok');
                    $form[0].reset();
                    $('#ofr-ctc-preview').text('₹0');
                    loadOffers();
                }).catch(function (err) {
                    window.OGHire.toast(err.message, 'err');
                });
            });
        });

        $(document).on('click', '[data-ofr-decide]', function () {
            var id = $(this).attr('data-ofr-decide');
            var decision = $(this).attr('data-decision');
            window.OGHireServices.decideOffer(id, { decision: decision })
                .then(function (updated) {
                    window.OGHire.toast('Offer ' + updated.id + ' ' + updated.status.toLowerCase() + '.', updated.status === 'Approved' ? 'ok' : 'info');
                    loadOffers();
                })
                .catch(function (err) {
                    window.OGHire.toast(err.message, 'err');
                });
        });

        $(document).on('oghire:persona-changed', loadOffers);
    });
})(window, jQuery);
