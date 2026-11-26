(function (window, $) {
    'use strict';

    window.OGHire = window.OGHire || {};

    /**
     * Mock persona profiles mapped to the 12 capability flags in REQUIREMENTS.md.
     * Frontend checks are for UI presentation only; production Laravel enforces server-side.
     */
    var MOCK_PERSONAS = {
        admin: {
            id: 'USR_01',
            name: 'Vishal (Admin / MD)',
            role: 'Admin / MD',
            capabilities: [
                'can_manage_users',
                'can_manage_masters',
                'can_view_all_candidates',
                'can_import_candidates',
                'can_assign_candidates',
                'can_log_calls',
                'can_schedule_interviews',
                'can_submit_feedback',
                'can_propose_offer',
                'can_approve_offer',
                'can_view_reports',
                'can_upload_resume'
            ]
        },
        hr: {
            id: 'USR_02',
            name: 'Deepa K (HR Manager)',
            role: 'HR Manager',
            capabilities: [
                'can_view_all_candidates',
                'can_import_candidates',
                'can_assign_candidates',
                'can_log_calls',
                'can_schedule_interviews',
                'can_propose_offer',
                'can_view_reports',
                'can_upload_resume'
            ]
        },
        recruiter: {
            id: 'USR_03',
            name: 'Meera S (Recruiter)',
            role: 'Recruiter / Caller',
            capabilities: [
                'can_log_calls',
                'can_upload_resume'
            ]
        },
        panel: {
            id: 'USR_04',
            name: 'Sandhya Hegde (Panel)',
            role: 'Interviewer (Panel)',
            capabilities: [
                'can_submit_feedback'
            ]
        },
        ceo: {
            id: 'USR_05',
            name: 'CEO (Oraiyan Groups)',
            role: 'CEO',
            capabilities: [
                'can_view_all_candidates',
                'can_submit_feedback',
                'can_view_reports'
            ]
        }
    };

    var STORAGE_KEY = 'oghire_mock_persona';

    function getActivePersonaKey() {
        try {
            var saved = window.sessionStorage.getItem(STORAGE_KEY);
            if (saved && MOCK_PERSONAS[saved]) return saved;
        } catch (e) {
            // ignore storage errors
        }
        return 'hr';
    }

    function setActivePersonaKey(key) {
        if (!MOCK_PERSONAS[key]) return;
        try {
            window.sessionStorage.setItem(STORAGE_KEY, key);
        } catch (e) {
            // ignore storage errors
        }
    }

    function getCurrentUser() {
        if (window.OGHireConfig && window.OGHireConfig.useMock) {
            return MOCK_PERSONAS[getActivePersonaKey()];
        }
        return (window.OGHireConfig && window.OGHireConfig.user) || { name: 'Guest', role: '', capabilities: [] };
    }

    function can(capability) {
        var user = getCurrentUser();
        return Array.isArray(user.capabilities) && user.capabilities.indexOf(capability) !== -1;
    }

    function canAny(capabilities) {
        if (!Array.isArray(capabilities) || !capabilities.length) return true;
        return capabilities.some(can);
    }

    /**
     * Hide or show elements annotated with data-cap or data-cap-any.
     */
    function applyVisibility(root) {
        var $root = root ? $(root) : $(document);
        $root.find('[data-cap]').each(function () {
            var req = $(this).attr('data-cap');
            $(this).prop('hidden', !can(req));
        });
        $root.find('[data-cap-any]').each(function () {
            var reqs = String($(this).attr('data-cap-any')).split(',').map(function (s) {
                return s.trim();
            }).filter(Boolean);
            $(this).prop('hidden', !canAny(reqs));
        });
    }

    window.OGHire.capabilities = {
        personas: MOCK_PERSONAS,
        getActivePersonaKey: getActivePersonaKey,
        setActivePersonaKey: setActivePersonaKey,
        getCurrentUser: getCurrentUser,
        can: can,
        canAny: canAny,
        applyVisibility: applyVisibility
    };
})(window, jQuery);
