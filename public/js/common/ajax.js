(function (window, $) {
    'use strict';

    window.OGHire = window.OGHire || {};

    /**
     * Centralized jQuery AJAX helper for future Laravel backend integration.
     * Never silently falls back to mock data on failure.
     */
    function request(path, options) {
        options = options || {};
        var method = (options.method || 'GET').toUpperCase();
        var base = (window.OGHireConfig && window.OGHireConfig.apiBase) || '/api';
        var csrfToken = $('meta[name="csrf-token"]').attr('content') || '';

        var ajaxOptions = {
            url: base + path,
            method: method,
            xhrFields: { withCredentials: true },
            headers: {
                'Accept': 'application/json'
            }
        };

        if (method !== 'GET' && method !== 'HEAD') {
            ajaxOptions.headers['X-CSRF-TOKEN'] = csrfToken;
        }

        if (options.formData) {
            ajaxOptions.data = options.formData;
            ajaxOptions.processData = false;
            ajaxOptions.contentType = false;
        } else if (options.body !== undefined) {
            ajaxOptions.contentType = 'application/json; charset=UTF-8';
            ajaxOptions.data = JSON.stringify(options.body);
        }

        return new Promise(function (resolve, reject) {
            $.ajax(ajaxOptions)
                .done(function (data) {
                    resolve(data);
                })
                .fail(function (jqXHR) {
                    var msg = 'Request failed (' + jqXHR.status + ').';
                    if (jqXHR.responseJSON && jqXHR.responseJSON.detail && jqXHR.responseJSON.detail !== 'Unauthenticated.') {
                        msg = jqXHR.responseJSON.detail;
                    } else if (jqXHR.status === 401) {
                        msg = 'Your session has expired. Please sign in again.';
                        if (path !== '/auth/login' && window.OGHireConfig) {
                            window.OGHireConfig.user = null;
                            if (window.OGHire && typeof window.OGHire.syncAuthUI === 'function') {
                                window.OGHire.syncAuthUI(null);
                            }
                        }
                    } else if (jqXHR.status === 403) {
                        msg = 'You do not have permission to perform this action.';
                    } else if (jqXHR.responseJSON && jqXHR.responseJSON.message) {
                        msg = jqXHR.responseJSON.message;
                    }
                    var err = new Error(msg);
                    err.status = jqXHR.status;
                    err.payload = jqXHR.responseJSON || null;
                    reject(err);
                });
        });
    }

    window.OGHire.ajax = {
        request: request,
        get: function (path) { return request(path, { method: 'GET' }); },
        post: function (path, body) { return request(path, { method: 'POST', body: body }); },
        put: function (path, body) { return request(path, { method: 'PUT', body: body }); },
        patch: function (path, body) { return request(path, { method: 'PATCH', body: body }); },
        del: function (path) { return request(path, { method: 'DELETE' }); }
    };
})(window, jQuery);
