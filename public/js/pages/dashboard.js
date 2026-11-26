(function (window, $) {
    'use strict';

    var TODAY = new Date().toISOString().slice(0, 10);

    function backDate(days) {
        return new Date(Date.parse(TODAY) - (days - 1) * 86400000).toISOString().slice(0, 10);
    }

    var state = {
        preset: 30,
        from: backDate(30),
        to: TODAY
    };

    function renderColumnChart(data) {
        var esc = window.OGHire.format.esc;
        var W = 680, H = 170, PL = 36, PR = 8, PT = 12, PB = 26;
        var max = Math.max(1, Math.max.apply(null, data.map(function (d) { return d.v; })));
        var step = Math.pow(10, Math.floor(Math.log10(max))) / 2 || 1;
        var top = Math.ceil(max / step) * step;
        var iw = W - PL - PR;
        var ih = H - PT - PB;
        var bw = iw / Math.max(1, data.length);
        var y = function (v) { return PT + ih - (v / top) * ih; };

        var ticks = [0, top / 2, top].map(function (t) {
            return '<line class="grid" x1="' + PL + '" x2="' + (W - PR) + '" y1="' + y(t) + '" y2="' + y(t) + '"/>' +
                '<text class="yl" x="' + (PL - 6) + '" y="' + (y(t) + 3.5) + '" text-anchor="end">' + t + '</text>';
        }).join('');

        var every = Math.max(1, Math.ceil(data.length / 12));
        var bars = data.map(function (d, i) {
            var bx = PL + i * bw;
            var bh = Math.max(d.v > 0 ? 1.5 : 0, (d.v / top) * ih);
            var bar = '<rect x="' + (bx + bw * 0.16).toFixed(1) + '" y="' + (PT + ih - bh).toFixed(1) + '" ' +
                'width="' + (bw * 0.68).toFixed(1) + '" height="' + bh.toFixed(1) + '" rx="2" fill="var(--navy)">' +
                '<title>' + esc(d.label) + ' — ' + d.v + '</title></rect>';
            var lbl = (i % every === 0)
                ? '<text x="' + (bx + bw / 2).toFixed(1) + '" y="' + (H - 8) + '" text-anchor="middle">' + esc(d.label) + '</text>'
                : '';
            return bar + lbl;
        }).join('');

        return '<svg class="chart" viewBox="0 0 ' + W + ' ' + H + '" role="img" aria-label="Calls per day">' + ticks + bars + '</svg>';
    }

    function loadDashboard() {
        if (!window.OGHire.capabilities.can('can_view_reports')) {
            $('#dash-content').prop('hidden', true);
            $('#dash-denied').prop('hidden', false);
            return;
        }
        $('#dash-denied').prop('hidden', true);
        $('#dash-content').prop('hidden', false);

        $('#d-from').val(state.from);
        $('#d-to').val(state.to);
        $('[data-range]').each(function () {
            $(this).attr('aria-pressed', String(Number($(this).attr('data-range')) === state.preset));
        });

        window.OGHireServices.dashboard({ from: state.from, to: state.to })
            .then(function (d) {
                var fmt = window.OGHire.format;
                $('#dash-range-label').text(fmt.date(d.from) + ' – ' + fmt.date(d.to) + ' · ' + d.days + ' days');

                var kpiHtml = d.cards.map(function (c) {
                    var deltaHtml = c.delta > 0
                        ? '<div class="d up">&#9650; ' + c.delta + ' vs previous</div>'
                        : (c.delta < 0
                            ? '<div class="d down">&#9660; ' + Math.abs(c.delta) + ' vs previous</div>'
                            : '<div class="d flat">no change</div>');
                    return '<div class="kpi">' +
                        '<div class="l">' + fmt.esc(c.label) + '</div>' +
                        '<div class="v">' + fmt.esc(c.value) + '</div>' +
                        deltaHtml +
                        '<div class="l" style="color:var(--ink-3)">' + fmt.esc(c.hint) + '</div>' +
                        '</div>';
                }).join('');
                $('#dash-kpis').html(kpiHtml);

                $('#dash-chart').html(renderColumnChart(d.daily));

                var peak = Math.max(1, Math.max.apply(null, d.funnel.map(function (f) { return f.n; })));
                var funnelHtml = d.funnel.map(function (f) {
                    var pct = Math.round((f.n / peak) * 100);
                    return '<div class="frow">' +
                        '<span>' + fmt.esc(f.stage) + '<br><span class="pc">' + pct + '% of sourced</span></span>' +
                        '<span class="ftrack"><span class="fbar" style="width:' + Math.max(2, pct) + '%"></span></span>' +
                        '<span class="n">' + f.n + '</span>' +
                        '</div>';
                }).join('');
                $('#dash-funnel').html(funnelHtml);

                var rowsHtml = d.by_designation.map(function (r) {
                    return '<tr>' +
                        '<td><strong>' + fmt.esc(r.designation) + '</strong></td>' +
                        '<td class="num">' + r.total + '</td>' +
                        '<td class="num opt">' + r.screened + '</td>' +
                        '<td class="num opt">' + r.called + '</td>' +
                        '<td class="num opt">' + (r.unreachable || '—') + '</td>' +
                        '<td class="opt">' + (r.requires_ceo_final ? '<span class="badge info">Required</span>' : '<span class="sub">No</span>') + '</td>' +
                        '</tr>';
                }).join('');
                $('#dash-designation-table tbody').html(rowsHtml);
                window.OGHire._lastDashData = d;
            })
            .catch(function (err) {
                window.OGHire.toast(err.message, 'err');
            });
    }

    $(function () {
        loadDashboard();

        $(document).on('click', '[data-range]', function () {
            state.preset = Number($(this).attr('data-range'));
            state.from = backDate(state.preset);
            state.to = TODAY;
            loadDashboard();
        });

        $('#btn-apply-range').on('click', function () {
            var from = $('#d-from').val();
            var to = $('#d-to').val();
            if (!from || !to) {
                window.OGHire.toast('Select both From and To dates.', 'err');
                return;
            }
            if (Date.parse(from) > Date.parse(to)) {
                window.OGHire.toast('Start date cannot be after end date.', 'err');
                return;
            }
            state.preset = null;
            state.from = from;
            state.to = to;
            loadDashboard();
        });

        $('#btn-dash-export').on('click', function () {
            var d = window.OGHire._lastDashData;
            if (!d || !d.by_designation) {
                window.OGHire.toast('Report data is still loading.', 'info');
                return;
            }
            var lines = ['"Designation","Candidates","Screened","Called","Unreachable","Requires CEO Final"'];
            d.by_designation.forEach(function (r) {
                lines.push(['"' + r.designation + '"', r.total, r.screened, r.called, r.unreachable, r.requires_ceo_final ? '"Yes"' : '"No"'].join(','));
            });
            var blob = new Blob(['\uFEFF' + lines.join('\r\n')], { type: 'text/csv;charset=utf-8;' });
            var url = URL.createObjectURL(blob);
            var a = document.createElement('a');
            a.href = url;
            a.download = 'og-hire-dashboard-report.csv';
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            URL.revokeObjectURL(url);
            window.OGHire.toast('Exported dashboard report CSV.', 'ok');
        });

        $(document).on('oghire:persona-changed', loadDashboard);
    });
})(window, jQuery);
