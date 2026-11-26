(function (window, $) {
    'use strict';

    function tileHtml(href, label, value, hint, warn) {
        var esc = window.OGHire.format.esc;
        return '<a href="' + href + '" class="tile">' +
            '<div class="l">' + esc(label) + '</div>' +
            '<div class="v' + (warn ? ' warn' : '') + '">' + (value ?? 0) + '</div>' +
            '<div class="h">' + esc(hint) + '</div>' +
            '</a>';
    }

    function loadWorklist() {
        var user = window.OGHire.capabilities.getCurrentUser();
        $('#work-user-sub').text(user.name + ' · ' + user.role);

        window.OGHireServices.worklist()
            .then(function (w) {
                var html = [
                    tileHtml('/calls/queue', 'Calls waiting', w.calls_waiting, 'eligible in call queue', false),
                    tileHtml('/calls/queue?filter=due', 'Follow-ups due', w.followups_due, 'today or overdue', w.followups_due > 0),
                    tileHtml('/calls/queue?mine=1', 'My assigned candidates', w.mine, 'your active queue', false),
                    tileHtml('/assignments', 'Unassigned candidates', w.unassigned, 'awaiting caller assignment', w.unassigned > 0),
                    tileHtml('/candidates?missing_mobile=1', 'Missing mobile numbers', w.no_phone, 'excluded from call queue', w.no_phone > 0),
                    tileHtml('/interviews?unsent=1', 'Invites not sent*', w.invites_unsent, 'prototype manual tracker', w.invites_unsent > 0)
                ].join('');
                $('#work-tiles').html(html);
            })
            .catch(function (err) {
                $('#work-tiles').html('<div class="note bad">' + window.OGHire.format.esc(err.message) + '</div>');
            });
    }

    $(function () {
        loadWorklist();
        $(document).on('oghire:persona-changed', loadWorklist);
    });
})(window, jQuery);
