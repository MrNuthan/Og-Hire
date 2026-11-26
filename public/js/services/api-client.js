(function (window) {
    'use strict';

    /**
     * Single service entry point for all screens.
     * Switches cleanly between isolated mock services and future Laravel backend endpoints.
     * Never silently falls back to mock data when useMock is false.
     */
    function isMock() {
        return Boolean(window.OGHireConfig && window.OGHireConfig.useMock);
    }

    function qs(params) {
        var clean = {};
        Object.keys(params || {}).forEach(function (k) {
            if (params[k] !== '' && params[k] !== null && params[k] !== undefined) {
                clean[k] = params[k];
            }
        });
        var s = new URLSearchParams(clean).toString();
        return s ? '?' + s : '';
    }

    window.OGHireServices = {
        me: function () {
            return isMock() ? window.OGHireMockServices.me() : window.OGHire.ajax.get('/me');
        },
        masters: function (params) {
            return isMock() ? window.OGHireMockServices.masters() : window.OGHire.ajax.get('/masters' + qs(params));
        },
        worklist: function () {
            return isMock() ? window.OGHireMockServices.worklist() : window.OGHire.ajax.get('/worklist');
        },
        dashboard: function (params) {
            return isMock() ? window.OGHireMockServices.dashboard(params) : window.OGHire.ajax.get('/dashboard' + qs(params));
        },
        queue: function (params) {
            return isMock() ? window.OGHireMockServices.queue(params) : window.OGHire.ajax.get('/calls/queue' + qs(params));
        },
        candidates: function (params) {
            return isMock() ? window.OGHireMockServices.candidates(params) : window.OGHire.ajax.get('/candidates' + qs(params));
        },
        candidate: function (id) {
            return isMock() ? window.OGHireMockServices.candidate(id) : window.OGHire.ajax.get('/candidates/' + encodeURIComponent(id));
        },
        logCall: function (id, body) {
            return isMock() ? window.OGHireMockServices.logCall(id, body) : window.OGHire.ajax.post('/candidates/' + encodeURIComponent(id) + '/calls', body);
        },
        interviews: function (params) {
            return isMock() ? window.OGHireMockServices.interviews(params) : window.OGHire.ajax.get('/interviews' + qs(params));
        },
        login: function (username, password) {
            return isMock() ? window.OGHireMockServices.mockLogin(username, password) : window.OGHire.ajax.post('/auth/login', { username: username, password: password });
        },
        changePassword: function (body) {
            return window.OGHire.ajax.post('/auth/password-change', body);
        },
        logout: function () {
            return window.OGHire.ajax.post('/auth/logout', {});
        },
        saveCandidate: function (id, body) {
            if (isMock()) return window.OGHireMockServices.saveCandidate(id, body);
            return id
                ? window.OGHire.ajax.put('/candidates/' + encodeURIComponent(id), body)
                : window.OGHire.ajax.post('/candidates', body);
        },
        changeCandidateStage: function (id, body) {
            return window.OGHire.ajax.post('/candidates/' + encodeURIComponent(id) + '/stage', body);
        },
        deactivateCandidate: function (id, reason) {
            return window.OGHire.ajax.post('/candidates/' + encodeURIComponent(id) + '/deactivate', { reason: reason });
        },
        activateCandidate: function (id) {
            return window.OGHire.ajax.post('/candidates/' + encodeURIComponent(id) + '/activate', {});
        },
        mergeCandidate: function (id, targetId, reason) {
            return window.OGHire.ajax.post('/candidates/' + encodeURIComponent(id) + '/merge', { target_candidate_id: targetId, reason: reason });
        },
        importDryRun: function (rows, fileName, countryCode) {
            return isMock() ? window.OGHireMockServices.importDryRun(rows) : window.OGHire.ajax.post('/candidates/import/dry-run', { rows: rows, file_name: fileName || 'import.csv', country_code: countryCode || null });
        },
        confirmImport: function (previewRows, batchId, countryCode) {
            return isMock() ? window.OGHireMockServices.confirmImport(previewRows) : window.OGHire.ajax.post('/candidates/import/confirm', { batch_id: batchId || null, rows: previewRows, country_code: countryCode || null });
        },
        assignmentOverview: function (params) {
            return isMock() ? window.OGHireMockServices.assignmentOverview(params) : window.OGHire.ajax.get('/assignments' + qs(params));
        },
        assignCandidates: function (body) {
            return isMock() ? window.OGHireMockServices.assignCandidates(body) : window.OGHire.ajax.post('/assignments', body);
        },
        interviewMeta: function () {
            return isMock() ? window.OGHireMockServices.interviewMeta() : window.OGHire.ajax.get('/interviews/meta');
        },
        roundsForCandidate: function (candidateId) {
            return isMock() ? window.OGHireMockServices.roundsForCandidate(candidateId) : window.OGHire.ajax.get('/candidates/' + encodeURIComponent(candidateId) + '/valid-rounds');
        },
        checkPanelClash: function (panel, scheduledAt, excludeId) {
            return isMock() ? window.OGHireMockServices.checkPanelClash(panel, scheduledAt, excludeId) : window.OGHire.ajax.post('/interviews/check-clash', { panel: panel, scheduled_at: scheduledAt, exclude_id: excludeId });
        },
        interview: function (id) {
            return isMock() ? window.OGHireMockServices.interview(id) : window.OGHire.ajax.get('/interviews/' + encodeURIComponent(id));
        },
        scheduleInterview: function (body) {
            return isMock() ? window.OGHireMockServices.scheduleInterview(body) : window.OGHire.ajax.post('/interviews', body);
        },
        rescheduleInterview: function (id, body) {
            return isMock() ? window.OGHireMockServices.rescheduleInterview(id, body) : window.OGHire.ajax.post('/interviews/' + encodeURIComponent(id) + '/reschedule', body);
        },
        submitFeedback: function (id, body) {
            return isMock() ? window.OGHireMockServices.submitFeedback(id, body) : window.OGHire.ajax.post('/interviews/' + encodeURIComponent(id) + '/feedback', body);
        },
        offerEligibility: function (candidateId) {
            return isMock() ? window.OGHireMockServices.offerEligibility(candidateId) : window.OGHire.ajax.get('/candidates/' + encodeURIComponent(candidateId) + '/offer-eligibility');
        },
        offers: function () {
            return isMock() ? window.OGHireMockServices.offers() : window.OGHire.ajax.get('/offers');
        },
        proposeOffer: function (body) {
            return isMock() ? window.OGHireMockServices.proposeOffer(body) : window.OGHire.ajax.post('/offers', body);
        },
        decideOffer: function (offerId, body) {
            return isMock() ? window.OGHireMockServices.decideOffer(offerId, body) : window.OGHire.ajax.post('/offers/' + encodeURIComponent(offerId) + '/decision', body);
        },
        resumes: function (params) {
            return isMock() ? window.OGHireMockServices.resumes(params) : window.OGHire.ajax.get('/resumes' + qs(params));
        },
        uploadResume: function (body) {
            if (isMock()) return window.OGHireMockServices.uploadResume(body);
            return window.OGHire.ajax.request('/resumes', { method: 'POST', formData: body });
        },
        downloadResume: function (resumeId) {
            if (isMock()) return window.OGHireMockServices.downloadResume(resumeId);
            window.location.href = '/api/resumes/download/' + encodeURIComponent(resumeId);
            return Promise.resolve({ authorized_endpoint: '/api/resumes/download/' + encodeURIComponent(resumeId) });
        },
        users: function (params) {
            return isMock() ? window.OGHireMockServices.users() : window.OGHire.ajax.get('/users' + qs(params));
        },
        updateRoleCapabilities: function (roleSlug, capabilities) {
            return window.OGHire.ajax.put('/roles/' + encodeURIComponent(roleSlug) + '/capabilities', { capabilities: capabilities });
        },
        saveUser: function (id, body) {
            if (isMock()) return window.OGHireMockServices.saveUser(id, body);
            return id ? window.OGHire.ajax.put('/users/' + encodeURIComponent(id), body) : window.OGHire.ajax.post('/users', body);
        },
        toggleUserActive: function (id) {
            return isMock() ? window.OGHireMockServices.toggleUserActive(id) : window.OGHire.ajax.post('/users/' + encodeURIComponent(id) + '/toggle-active', {});
        },
        resetUserPassword: function (id) {
            return isMock() ? window.OGHireMockServices.resetUserPassword(id) : window.OGHire.ajax.post('/users/' + encodeURIComponent(id) + '/reset-password', {});
        },
        saveDesignation: function (id, body) {
            if (isMock()) return window.OGHireMockServices.saveDesignation(id, body);
            return id
                ? window.OGHire.ajax.put('/masters/designations/' + encodeURIComponent(id), body)
                : window.OGHire.ajax.post('/masters/designations', body);
        },
        toggleDesignationActive: function (id) {
            return window.OGHire.ajax.post('/masters/designations/' + encodeURIComponent(id) + '/toggle-active', {});
        },
        saveCriterion: function (designationId, criterionId, body) {
            var base = '/masters/designations/' + encodeURIComponent(designationId) + '/criteria';
            return criterionId
                ? window.OGHire.ajax.put(base + '/' + encodeURIComponent(criterionId), body)
                : window.OGHire.ajax.post(base, body);
        },
        toggleCriterionActive: function (designationId, criterionId) {
            return window.OGHire.ajax.post('/masters/designations/' + encodeURIComponent(designationId) + '/criteria/' + encodeURIComponent(criterionId) + '/toggle-active', {});
        },
        saveRound: function (designationId, roundId, body) {
            var base = '/masters/designations/' + encodeURIComponent(designationId) + '/rounds';
            return roundId
                ? window.OGHire.ajax.put(base + '/' + encodeURIComponent(roundId), body)
                : window.OGHire.ajax.post(base, body);
        },
        toggleRoundActive: function (designationId, roundId) {
            return window.OGHire.ajax.post('/masters/designations/' + encodeURIComponent(designationId) + '/rounds/' + encodeURIComponent(roundId) + '/toggle-active', {});
        },
        saveOutcome: function (body) {
            return isMock() ? window.OGHireMockServices.saveOutcome(body) : window.OGHire.ajax.post('/masters/outcomes', body);
        },
        toggleOutcomeActive: function (id) {
            return window.OGHire.ajax.post('/masters/outcomes/' + encodeURIComponent(id) + '/toggle-active', {});
        },
        auditLogs: function (params) {
            return isMock() ? window.OGHireMockServices.auditLogs(params) : window.OGHire.ajax.get('/audit' + qs(params));
        }
    };
})(window);
