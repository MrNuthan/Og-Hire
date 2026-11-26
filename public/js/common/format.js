(function (window) {
    'use strict';

    window.OGHire = window.OGHire || {};

    /**
     * Escape HTML entities to prevent unsafe HTML insertion.
     */
    function esc(value) {
        return String(value ?? '').replace(/[&<>"]/g, function (ch) {
            return {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;'
            }[ch];
        });
    }

    /**
     * Format ISO date (YYYY-MM-DD) as DD/MM/YYYY without UTC shift.
     */
    function formatDate(isoDate) {
        if (!isoDate) return '—';
        var datePart = String(isoDate).slice(0, 10);
        var parts = datePart.split('-');
        if (parts.length !== 3) return String(isoDate);
        return parts[2] + '/' + parts[1] + '/' + parts[0];
    }

    /**
     * Format ISO timestamp in Asia/Kolkata (IST) as DD/MM/YYYY, HH:mm IST.
     */
    function formatDateTimeIST(isoTimestamp) {
        if (!isoTimestamp) return '—';
        var d = new Date(isoTimestamp);
        if (isNaN(d.getTime())) return String(isoTimestamp);

        var formatter = new Intl.DateTimeFormat('en-GB', {
            timeZone: 'Asia/Kolkata',
            day: '2-digit',
            month: '2-digit',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
            hour12: false
        });

        var parts = {};
        formatter.formatToParts(d).forEach(function (p) {
            parts[p.type] = p.value;
        });

        return parts.day + '/' + parts.month + '/' + parts.year + ', ' + parts.hour + ':' + parts.minute + ' IST';
    }

    /**
     * Format integer rupees with Indian digit grouping (e.g. ₹12,50,000).
     */
    function formatINR(amount) {
        if (amount === null || amount === undefined || amount === '') return '—';
        var num = Number(amount);
        if (isNaN(num)) return String(amount);
        return '₹' + num.toLocaleString('en-IN');
    }

    function daysBetween(fromIso, toIso) {
        if (!fromIso || !toIso) return 30;
        var a = Date.parse(fromIso);
        var b = Date.parse(toIso);
        if (isNaN(a) || isNaN(b)) return 30;
        return Math.max(1, Math.round((b - a) / 86400000) + 1);
    }

    window.OGHire.format = {
        esc: esc,
        date: formatDate,
        dateTimeIST: formatDateTimeIST,
        inr: formatINR,
        daysBetween: daysBetween
    };
})(window);
