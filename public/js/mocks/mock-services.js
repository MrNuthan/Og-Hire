(function (window) {
    'use strict';

    var TODAY = '2026-11-26';

    function delay(payload) {
        return new Promise(function (resolve) {
            setTimeout(function () {
                resolve(JSON.parse(JSON.stringify(payload)));
            }, 120);
        });
    }

    function data() {
        return window.OGHireMockData;
    }

    function expandCandidate(c) {
        var d = data().designations.find(function (x) { return x.id === c.d; }) || {};
        return Object.assign({}, c, {
            designation: d.name || c.d,
            requires_ceo_final: Boolean(d.requires_ceo_final),
            interview_probe: d.interview_probe || ''
        });
    }

    function isQueueEligible(c) {
        return c.is_active && Boolean(c.phone) && c.stage === 'SCREENED';
    }

    /**
     * CAL-6 strict ordering:
     * 1. Overdue callbacks (followup <= TODAY)
     * 2. Never called (attempts === 0 / !last_called_at)
     * 3. Oldest contacted (earliest last_called_at)
     */
    function queuePriority(c) {
        if (c.followup && c.followup <= TODAY) {
            return { tier: 1, key: c.followup };
        }
        if (!c.attempts || !c.last_called_at) {
            return { tier: 2, key: c.id };
        }
        return { tier: 3, key: c.last_called_at };
    }

    window.OGHireMockServices = {
        me: function () {
            return delay(window.OGHire.capabilities.getCurrentUser());
        },

        masters: function () {
            return delay({
                designations: data().designations,
                outcomes: data().outcomes,
                stages: data().stages
            });
        },

        worklist: function () {
            var active = data().candidates.filter(function (c) { return c.is_active; });
            var queueable = active.filter(isQueueEligible);
            var user = window.OGHire.capabilities.getCurrentUser();
            var myOwner = user.name.indexOf('Meera') !== -1 ? 'Meera S' : 'Deepa K';

            return delay({
                calls_waiting: queueable.length,
                followups_due: queueable.filter(function (c) { return c.followup && c.followup <= TODAY; }).length,
                mine: queueable.filter(function (c) { return c.owner === myOwner; }).length,
                unassigned: active.filter(function (c) { return !c.owner; }).length,
                no_phone: active.filter(function (c) { return !c.phone; }).length,
                invites_unsent: data().interviews.filter(function (i) { return i.status === 'Scheduled' && !i.invite_sent; }).length
            });
        },

        dashboard: function (params) {
            params = params || {};
            var from = params.from || '2026-10-28';
            var to = params.to || TODAY;
            var days = window.OGHire.format.daysBetween(from, to);
            var active = data().candidates.filter(function (c) { return c.is_active; });
            var total = active.length;
            var scale = Math.min(1, days / 30);

            var funnel = [
                { stage: 'Sourced',     n: total },
                { stage: 'Screened',    n: active.filter(function (c) { return c.stage !== 'SOURCED'; }).length },
                { stage: 'Call done',   n: Math.max(2, Math.round(total * 0.42 * scale)) },
                { stage: 'Interview',   n: data().interviews.length + 1 },
                { stage: 'Offer',       n: active.filter(function (c) { return c.stage === 'OFFER'; }).length },
                { stage: 'Joined',      n: active.filter(function (c) { return c.stage === 'JOINED'; }).length }
            ];

            var daily = [];
            var endMs = Date.parse(to) || Date.parse(TODAY);
            for (var i = days - 1; i >= 0; i--) {
                var d = new Date(endMs - i * 86400000);
                var isSun = d.getDay() === 0;
                var dd = String(d.getDate()).padStart(2, '0');
                var mm = String(d.getMonth() + 1).padStart(2, '0');
                daily.push({
                    label: dd + '/' + mm,
                    v: isSun ? 0 : 4 + ((d.getDate() * 7 + d.getMonth()) % 11)
                });
            }
            var totalCalls = daily.reduce(function (sum, item) { return sum + item.v; }, 0);

            var byDesignation = data().designations.map(function (des) {
                var rows = active.filter(function (c) { return c.d === des.id; });
                return {
                    designation: des.name,
                    requires_ceo_final: des.requires_ceo_final,
                    total: rows.length,
                    screened: rows.filter(function (c) { return c.stage === 'SCREENED'; }).length,
                    called: rows.filter(function (c) { return c.attempts > 0; }).length,
                    unreachable: rows.filter(function (c) { return c.stage === 'UNREACHABLE'; }).length
                };
            }).sort(function (a, b) { return b.total - a.total; });

            return delay({
                from: from,
                to: to,
                days: days,
                cards: [
                    { label: 'Active candidates', value: total, delta: 6, hint: 'in pipeline' },
                    { label: 'Calls made', value: totalCalls, delta: 14, hint: 'over ' + days + ' days' },
                    { label: 'Connected', value: Math.round(totalCalls * 0.46), delta: 8, hint: 'reached candidate' },
                    { label: 'Interviews', value: funnel[3].n, delta: 2, hint: 'scheduled or done' },
                    { label: 'Offers out', value: funnel[4].n, delta: 0, hint: 'awaiting MD / reply' },
                    { label: 'Joined', value: funnel[5].n, delta: 1, hint: 'onboarded' }
                ],
                funnel: funnel,
                daily: daily,
                by_designation: byDesignation
            });
        },

        queue: function (params) {
            params = params || {};
            var user = window.OGHire.capabilities.getCurrentUser();
            var canAll = window.OGHire.capabilities.can('can_view_all_candidates');
            var mine = params.mine || !canAll;
            var myOwner = user.name.indexOf('Meera') !== -1 ? 'Meera S' : 'Deepa K';

            var rows = data().candidates.filter(isQueueEligible);
            if (mine) {
                rows = rows.filter(function (c) { return c.owner === myOwner; });
            }
            if (params.filter === 'due') {
                rows = rows.filter(function (c) { return c.followup && c.followup <= TODAY; });
            }

            rows.sort(function (a, b) {
                var pa = queuePriority(a);
                var pb = queuePriority(b);
                if (pa.tier !== pb.tier) return pa.tier - pb.tier;
                return String(pa.key).localeCompare(String(pb.key));
            });

            return delay({
                count: rows.length,
                excluded_missing_mobile: data().candidates.filter(function (c) { return c.is_active && !c.phone; }).length,
                results: rows.map(expandCandidate)
            });
        },

        candidates: function (params) {
            params = params || {};
            var user = window.OGHire.capabilities.getCurrentUser();
            var canAll = window.OGHire.capabilities.can('can_view_all_candidates');
            var myOwner = user.name.indexOf('Meera') !== -1 ? 'Meera S' : 'Deepa K';

            var rows = data().candidates.map(expandCandidate);
            if (!canAll) {
                rows = rows.filter(function (c) { return c.owner === myOwner; });
            }
            if (params.q) {
                var q = params.q.toLowerCase();
                rows = rows.filter(function (c) {
                    return (c.name + ' ' + c.phone + ' ' + c.email).toLowerCase().indexOf(q) !== -1;
                });
            }
            if (params.designation) {
                rows = rows.filter(function (c) { return c.d === params.designation; });
            }
            if (params.stage) {
                rows = rows.filter(function (c) { return c.stage === params.stage; });
            }
            if (params.missing_mobile) {
                rows = rows.filter(function (c) { return !c.phone; });
            }
            if (params.status === 'inactive') {
                rows = rows.filter(function (c) { return !c.is_active; });
            } else if (params.status === 'active') {
                rows = rows.filter(function (c) { return c.is_active; });
            }

            if (params.ordering) {
                var desc = params.ordering.charAt(0) === '-';
                var field = desc ? params.ordering.slice(1) : params.ordering;
                rows.sort(function (a, b) {
                    var x = a[field] ?? '';
                    var y = b[field] ?? '';
                    var cmp = typeof x === 'number' ? x - y : String(x).localeCompare(String(y), 'en');
                    return desc ? -cmp : cmp;
                });
            }

            var pageSize = Number(params.page_size) || 10;
            var page = Math.max(1, Number(params.page) || 1);
            var numPages = Math.max(1, Math.ceil(rows.length / pageSize));
            if (page > numPages) page = numPages;

            return delay({
                count: rows.length,
                page: page,
                page_size: pageSize,
                num_pages: numPages,
                results: rows.slice((page - 1) * pageSize, page * pageSize)
            });
        },

        candidate: function (id) {
            var c = data().candidates.find(function (x) { return x.id === id; });
            if (!c) {
                return Promise.reject(new Error('Candidate not found.'));
            }
            var calls = (data().callLogs[id] || []).slice();
            var interviews = data().interviews.filter(function (i) { return i.cid === id; });
            return delay(Object.assign(expandCandidate(c), {
                calls: calls,
                interviews: interviews
            }));
        },

        logCall: function (id, body) {
            var c = data().candidates.find(function (x) { return x.id === id; });
            if (!c) return Promise.reject(new Error('Candidate not found.'));

            var outcome = data().outcomes.find(function (o) { return o.code === body.outcome; });
            if (!outcome) return Promise.reject(new Error('Select a valid call outcome.'));

            // CAL-5: callback outcome requires a next-call date
            if (outcome.followup && !body.next_call_date) {
                return Promise.reject(new Error("'" + outcome.label + "' requires a next-call date."));
            }

            c.attempts += 1;
            c.last_called_at = new Date().toISOString();
            c.followup = body.next_call_date || '';

            // CAL-3: outcome behaviour flags drive stage transition
            if (outcome.stage_action === 'advance') c.stage = 'CALL_DONE';
            else if (outcome.stage_action === 'unreachable') c.stage = 'UNREACHABLE';
            else if (outcome.stage_action === 'reject') c.stage = 'REJECTED';

            data().callLogs[id] = data().callLogs[id] || [];
            data().callLogs[id].unshift({
                id: 'CAL_' + String(Date.now()).slice(-4),
                n: c.attempts,
                outcome_code: outcome.code,
                outcome_label: outcome.label,
                by: window.OGHire.capabilities.getCurrentUser().name,
                at: c.last_called_at,
                notes: body.notes || '',
                next_call_date: body.next_call_date || ''
            });
            if (window.OGHireMockPersist) window.OGHireMockPersist();

            return delay({
                attempt_no: c.attempts,
                stage: c.stage,
                stage_label: data().stages[c.stage] || c.stage
            });
        },

        interviews: function (params) {
            params = params || {};
            var user = window.OGHire.capabilities.getCurrentUser();
            var canAll = window.OGHire.capabilities.can('can_view_all_candidates');
            var mine = params.mine || !canAll;
            var rows = data().interviews.slice();

            if (mine) {
                rows = rows.filter(function (i) {
                    return i.panel.some(function (p) { return user.name.indexOf(p.split(' ')[0]) !== -1; });
                });
            }
            if (params.unsent) {
                rows = rows.filter(function (i) { return i.status === 'Scheduled' && !i.invite_sent; });
            }

            return delay({ count: rows.length, results: rows });
        },

        mockLogin: function (username, password) {
            if (!username || !password) {
                return Promise.reject(new Error('Username and password are required.'));
            }
            if (username.toLowerCase() === 'locked') {
                return Promise.reject(new Error('Account locked after multiple failed attempts. Contact Admin.'));
            }
            if (password !== 'oghire123') {
                return Promise.reject(new Error('Invalid username or password.'));
            }
            return delay({ ok: true, force_password_change: username.toLowerCase() === 'reset' });
        },

        saveCandidate: function (id, body) {
            var name = String(body.name || '').trim();
            var phone = String(body.phone || '').trim();
            if (!name) return Promise.reject(new Error('Candidate name is required.'));
            if (!body.d) return Promise.reject(new Error('Designation is required.'));

            if (phone) {
                var dup = data().candidates.find(function (c) {
                    return c.is_active && c.phone === phone && c.id !== id;
                });
                if (dup) {
                    return Promise.reject(new Error('Mobile ' + phone + ' is already active on ' + dup.name + ' (' + dup.id + ').'));
                }
            }

            if (id) {
                var existing = data().candidates.find(function (c) { return c.id === id; });
                if (!existing) return Promise.reject(new Error('Candidate not found.'));
                existing.name = name;
                existing.phone = phone;
                existing.email = String(body.email || '').trim();
                existing.d = body.d;
                existing.city = String(body.city || '').trim();
                existing.stage = body.stage || existing.stage;
                existing.screening_summary = String(body.screening_summary || '').trim();
                if (window.OGHireMockPersist) window.OGHireMockPersist();
                return delay(expandCandidate(existing));
            }

            var newId = 'CND_' + String(data().candidates.length + 101);
            var created = {
                id: newId,
                name: name,
                d: body.d,
                stage: body.stage || 'SCREENED',
                phone: phone,
                email: String(body.email || '').trim(),
                city: String(body.city || '').trim(),
                owner: '',
                attempts: 0,
                last_called_at: null,
                followup: '',
                is_active: true,
                inactive_reason: '',
                merged_into: null,
                screening_summary: String(body.screening_summary || '').trim()
            };
            data().candidates.unshift(created);
            if (window.OGHireMockPersist) window.OGHireMockPersist();
            return delay(expandCandidate(created));
        },

        importDryRun: function (rows) {
            var norm = function (s) { return String(s || '').toLowerCase().replace(/[^a-z0-9]/g, ''); };
            var desMap = {};
            data().designations.forEach(function (d) { desMap[norm(d.name)] = d; });

            var summary = { create: 0, update: 0, duplicate_inactive: 0, skipped: 0, missing_mobile: 0 };
            var seenPhones = {};
            var previewRows = rows.map(function (row, idx) {
                var name = String(row.name || '').trim();
                var phone = String(row.phone || '').replace(/\D/g, '');
                var desRaw = String(row.designation || '').trim();
                var matchedDes = desMap[norm(desRaw)] || null;

                if (!name) {
                    summary.skipped += 1;
                    return { row_no: idx + 1, name: '(empty)', phone: phone, designation_raw: desRaw, matched_designation: null, action: 'SKIP', reason: 'Missing candidate name' };
                }
                if (!matchedDes) {
                    summary.skipped += 1;
                    return { row_no: idx + 1, name: name, phone: phone, designation_raw: desRaw, matched_designation: null, action: 'SKIP', reason: 'Unrecognized designation: ' + desRaw };
                }

                if (!phone) {
                    summary.create += 1;
                    summary.missing_mobile += 1;
                    return { row_no: idx + 1, name: name, phone: '', designation_raw: desRaw, matched_designation: matchedDes.name, designation_id: matchedDes.id, email: row.email || '', city: row.city || '', action: 'CREATE', reason: 'Missing mobile (will be flagged & excluded from queue)' };
                }

                if (seenPhones[phone]) {
                    summary.duplicate_inactive += 1;
                    return { row_no: idx + 1, name: name, phone: phone, designation_raw: desRaw, matched_designation: matchedDes.name, designation_id: matchedDes.id, email: row.email || '', city: row.city || '', action: 'DUPLICATE_INACTIVE', reason: 'Duplicate mobile in file (mark inactive, merge into ' + seenPhones[phone] + ')' };
                }

                var existingActive = data().candidates.find(function (c) { return c.is_active && c.phone === phone; });
                if (existingActive) {
                    seenPhones[phone] = existingActive.id;
                    summary.update += 1;
                    return { row_no: idx + 1, name: name, phone: phone, designation_raw: desRaw, matched_designation: matchedDes.name, designation_id: matchedDes.id, email: row.email || '', city: row.city || '', existing_id: existingActive.id, action: 'UPDATE', reason: 'Matches active ' + existingActive.id };
                }

                seenPhones[phone] = 'NEW_ROW_' + (idx + 1);
                summary.create += 1;
                return { row_no: idx + 1, name: name, phone: phone, designation_raw: desRaw, matched_designation: matchedDes.name, designation_id: matchedDes.id, email: row.email || '', city: row.city || '', action: 'CREATE', reason: 'New candidate' };
            });

            return delay({ summary: summary, rows: previewRows });
        },

        confirmImport: function (previewRows) {
            var created = 0, updated = 0, inactivated = 0, skipped = 0;
            previewRows.forEach(function (r) {
                if (r.action === 'SKIP') { skipped += 1; return; }
                if (r.action === 'UPDATE' && r.existing_id) {
                    var ex = data().candidates.find(function (c) { return c.id === r.existing_id; });
                    if (ex) {
                        ex.name = r.name;
                        ex.d = r.designation_id;
                        if (r.email) ex.email = r.email;
                        if (r.city) ex.city = r.city;
                        updated += 1;
                    }
                    return;
                }
                if (r.action === 'DUPLICATE_INACTIVE') {
                    var dupId = 'CND_IMP_' + String(data().candidates.length + 1);
                    var target = data().candidates.find(function (c) { return c.is_active && c.phone === r.phone; });
                    data().candidates.push({
                        id: dupId,
                        name: r.name,
                        d: r.designation_id,
                        stage: 'SCREENED',
                        phone: r.phone,
                        email: r.email || '',
                        city: r.city || '',
                        owner: '',
                        attempts: 0,
                        last_called_at: null,
                        followup: '',
                        is_active: false,
                        inactive_reason: 'Duplicate mobile number during import',
                        merged_into: target ? target.id : null,
                        screening_summary: 'Imported duplicate (inactive).'
                    });
                    inactivated += 1;
                    return;
                }
                if (r.action === 'CREATE') {
                    data().candidates.unshift({
                        id: 'CND_IMP_' + String(data().candidates.length + 1),
                        name: r.name,
                        d: r.designation_id,
                        stage: 'SCREENED',
                        phone: r.phone || '',
                        email: r.email || '',
                        city: r.city || '',
                        owner: '',
                        attempts: 0,
                        last_called_at: null,
                        followup: '',
                        is_active: true,
                        inactive_reason: '',
                        merged_into: null,
                        screening_summary: 'Imported via dry-run preview.'
                    });
                    created += 1;
                }
            });
            if (window.OGHireMockPersist) window.OGHireMockPersist();
            return delay({ created: created, updated: updated, inactivated: inactivated, skipped: skipped });
        },

        assignmentOverview: function (params) {
            params = params || {};
            var active = data().candidates.filter(function (c) { return c.is_active; });
            var unassigned = active.filter(function (c) { return !c.owner; });
            var filteredPool = params.designation
                ? unassigned.filter(function (c) { return c.d === params.designation; })
                : unassigned;

            var byDesignation = data().designations.map(function (d) {
                return {
                    id: d.id,
                    name: d.name,
                    count: unassigned.filter(function (c) { return c.d === d.id; }).length
                };
            }).filter(function (x) { return x.count > 0; });

            var workload = data().callers.map(function (caller) {
                var mine = active.filter(function (c) { return c.owner === caller.name; });
                return {
                    id: caller.id,
                    name: caller.name,
                    role: caller.role,
                    open_count: mine.filter(function (c) { return ['SOURCED', 'SCREENED', 'CALL_DONE', 'INTERVIEW'].indexOf(c.stage) !== -1; }).length,
                    total_count: mine.length
                };
            });

            return delay({
                unassigned_total: unassigned.length,
                by_designation: byDesignation,
                pool: filteredPool.map(expandCandidate),
                callers: data().callers,
                workload: workload,
                reassignments: data().reassignments.slice(0, 15)
            });
        },

        assignCandidates: function (body) {
            var ids = Array.isArray(body.candidate_ids) ? body.candidate_ids : [];
            var callers = Array.isArray(body.callers) ? body.callers : [];
            var mode = body.mode || 'bulk';
            if (!ids.length) return Promise.reject(new Error('Select at least one candidate to assign.'));
            if (!callers.length) return Promise.reject(new Error('Select at least one caller.'));

            var actor = window.OGHire.capabilities.getCurrentUser().name;
            var now = new Date().toISOString();
            var assignedCount = 0;

            ids.forEach(function (cid, idx) {
                var c = data().candidates.find(function (x) { return x.id === cid && x.is_active; });
                if (!c) return;
                var targetCaller = mode === 'round_robin' ? callers[idx % callers.length] : callers[0];
                var prev = c.owner || 'Unassigned';
                c.owner = targetCaller;
                assignedCount += 1;
                data().reassignments.unshift({
                    id: 'ASG_' + String(Date.now()).slice(-4) + idx,
                    cid: c.id,
                    candidate_name: c.name,
                    from_owner: prev,
                    to_owner: targetCaller,
                    by: actor,
                    at: now
                });
            });

            if (window.OGHireMockPersist) window.OGHireMockPersist();
            return delay({ assigned: assignedCount, callers: callers, mode: mode });
        },

        interviewMeta: function () {
            return delay({ panel_members: data().panelMembers });
        },

        roundsForCandidate: function (candidateId) {
            var c = data().candidates.find(function (x) { return x.id === candidateId; });
            if (!c) return Promise.reject(new Error('Candidate not found.'));
            var d = data().designations.find(function (x) { return x.id === c.d; }) || {};

            var rounds = [
                { code: 'R1', name: 'Round 1 — Initial Panel', order: 1, is_deciding: false, is_ceo_final: false },
                { code: 'R2', name: 'Round 2 — Technical / Domain', order: 2, is_deciding: true, is_ceo_final: false }
            ];
            if (d.requires_ceo_final) {
                rounds.push({ code: 'CEO', name: 'CEO Final Round', order: 3, is_deciding: false, is_ceo_final: true });
            }

            // INT-1: only rounds valid for candidate's stage
            var valid = ['SOURCED', 'UNREACHABLE', 'REJECTED'].indexOf(c.stage) === -1;
            return delay({
                candidate: expandCandidate(c),
                eligible: valid,
                ineligible_reason: valid ? '' : 'Candidate stage (' + c.stage + ') is not eligible for interview scheduling.',
                rounds: valid ? rounds : []
            });
        },

        checkPanelClash: function (panel, scheduledAt, excludeId) {
            if (!panel || !panel.length || !scheduledAt) return delay({ clashes: [] });
            var targetMs = Date.parse(scheduledAt);
            if (isNaN(targetMs)) return delay({ clashes: [] });

            var clashes = [];
            data().interviews.forEach(function (itv) {
                if (itv.id === excludeId || itv.status !== 'Scheduled') return;
                var itvMs = Date.parse(itv.scheduled_at);
                if (isNaN(itvMs)) return;
                if (Math.abs(itvMs - targetMs) < 3600000) {
                    var overlap = itv.panel.filter(function (p) { return panel.indexOf(p) !== -1; });
                    if (overlap.length) {
                        clashes.push({
                            interview_id: itv.id,
                            candidate_name: itv.candidate_name,
                            scheduled_at: itv.scheduled_at,
                            panel_members: overlap
                        });
                    }
                }
            });
            return delay({ clashes: clashes });
        },

        interview: function (id) {
            var itv = data().interviews.find(function (x) { return x.id === id; });
            if (!itv) return Promise.reject(new Error('Interview not found.'));
            var cand = data().candidates.find(function (c) { return c.id === itv.cid; });
            var des = cand ? (data().designations.find(function (d) { return d.id === cand.d; }) || {}) : {};
            var criteria = (cand && data().designationCriteria[cand.d]) || data().designationCriteria.DEFAULT;

            return delay(Object.assign({}, itv, {
                interview_probe: des.interview_probe || '',
                requires_ceo_final: Boolean(des.requires_ceo_final),
                criteria: criteria
            }));
        },

        scheduleInterview: function (body) {
            var c = data().candidates.find(function (x) { return x.id === body.candidate_id; });
            if (!c) return Promise.reject(new Error('Select a valid candidate.'));
            if (!body.round_name) return Promise.reject(new Error('Select a valid interview round.'));
            if (!body.scheduled_at) return Promise.reject(new Error('Date and time are required.'));
            if (!body.panel || !body.panel.length) return Promise.reject(new Error('Select at least one panel member.'));

            var d = data().designations.find(function (x) { return x.id === c.d; }) || {};
            var newId = 'ITV_' + String(data().interviews.length + 11);
            var created = {
                id: newId,
                cid: c.id,
                candidate_name: c.name,
                designation_id: c.d,
                designation: d.name || c.d,
                round: body.round_name,
                is_deciding: Boolean(body.is_deciding),
                is_ceo_final: Boolean(body.is_ceo_final),
                scheduled_at: body.scheduled_at,
                mode: body.mode || 'Google Meet',
                panel: body.panel.slice(),
                status: 'Scheduled',
                invite_sent: false,
                rescheduled_from: null,
                rescheduled_to: null,
                feedbacks: [],
                feedback_count: 0
            };
            data().interviews.unshift(created);
            c.stage = 'INTERVIEW';
            if (window.OGHireMockPersist) window.OGHireMockPersist();
            return delay(created);
        },

        rescheduleInterview: function (id, body) {
            var orig = data().interviews.find(function (x) { return x.id === id; });
            if (!orig) return Promise.reject(new Error('Original interview not found.'));
            if (!body.scheduled_at) return Promise.reject(new Error('New date and time are required.'));

            var newId = 'ITV_' + String(data().interviews.length + 11);
            orig.status = 'Rescheduled';
            orig.rescheduled_to = newId;

            var cloned = Object.assign({}, JSON.parse(JSON.stringify(orig)), {
                id: newId,
                scheduled_at: body.scheduled_at,
                mode: body.mode || orig.mode,
                panel: (body.panel && body.panel.length) ? body.panel.slice() : orig.panel.slice(),
                status: 'Scheduled',
                invite_sent: false,
                rescheduled_from: orig.id,
                rescheduled_to: null,
                feedbacks: [],
                feedback_count: 0
            });
            data().interviews.unshift(cloned);
            if (window.OGHireMockPersist) window.OGHireMockPersist();
            return delay(cloned);
        },

        submitFeedback: function (id, body) {
            var itv = data().interviews.find(function (x) { return x.id === id; });
            if (!itv) return Promise.reject(new Error('Interview not found.'));
            var user = window.OGHire.capabilities.getCurrentUser();

            if (itv.is_ceo_final && user.role !== 'CEO') {
                return Promise.reject(new Error('Only the CEO can conduct and score the CEO Final Round.'));
            }
            var already = (itv.feedbacks || []).some(function (f) { return f.panel_member === user.name; });
            if (already) {
                return Promise.reject(new Error('Feedback already submitted for this interview. Resubmission is blocked (INT-6).'));
            }
            if (!body.verdict) return Promise.reject(new Error('Overall verdict is required.'));

            itv.feedbacks = itv.feedbacks || [];
            itv.feedbacks.push({
                panel_member: user.name,
                verdict: body.verdict,
                notes: body.notes || '',
                submitted_at: new Date().toISOString(),
                scores: body.scores || []
            });
            itv.feedback_count = itv.feedbacks.length;
            itv.status = 'Completed';
            if (window.OGHireMockPersist) window.OGHireMockPersist();
            return delay(itv);
        },

        offerEligibility: function (candidateId) {
            var c = data().candidates.find(function (x) { return x.id === candidateId; });
            if (!c) return Promise.reject(new Error('Candidate not found.'));
            var d = data().designations.find(function (x) { return x.id === c.d; }) || {};
            var cInterviews = data().interviews.filter(function (i) { return i.cid === candidateId; });

            var decidingCleared = cInterviews.some(function (i) {
                return i.is_deciding && i.status === 'Completed' && (i.feedbacks || []).some(function (f) { return f.verdict === 'Cleared'; });
            });
            var ceoCleared = !d.requires_ceo_final || cInterviews.some(function (i) {
                return i.is_ceo_final && i.status === 'Completed' && (i.feedbacks || []).some(function (f) { return f.verdict === 'Cleared'; });
            });

            var reasons = [];
            if (!decidingCleared) {
                reasons.push('Deciding interview round has not been cleared yet.');
            }
            if (d.requires_ceo_final && !ceoCleared) {
                reasons.push('Mandatory CEO Final Round (' + d.name + ') has not been cleared yet.');
            }

            return delay({
                candidate: expandCandidate(c),
                eligible: reasons.length === 0,
                blocking_reasons: reasons
            });
        },

        offers: function () {
            return delay({ results: data().offers.slice() });
        },

        proposeOffer: function (body) {
            var c = data().candidates.find(function (x) { return x.id === body.candidate_id; });
            if (!c) return Promise.reject(new Error('Select a valid candidate.'));
            var ctc = Number(body.proposed_ctc);
            if (!ctc || ctc <= 0) return Promise.reject(new Error('Enter a valid CTC amount in ₹.'));

            var d = data().designations.find(function (x) { return x.id === c.d; }) || {};
            var cInterviews = data().interviews.filter(function (i) { return i.cid === c.id; });
            var decidingCleared = cInterviews.some(function (i) {
                return i.is_deciding && i.status === 'Completed' && (i.feedbacks || []).some(function (f) { return f.verdict === 'Cleared'; });
            });
            var ceoCleared = !d.requires_ceo_final || cInterviews.some(function (i) {
                return i.is_ceo_final && i.status === 'Completed' && (i.feedbacks || []).some(function (f) { return f.verdict === 'Cleared'; });
            });

            if (!decidingCleared) {
                return Promise.reject(new Error('Blocked (OFR-3): Deciding interview round is not cleared.'));
            }
            if (d.requires_ceo_final && !ceoCleared) {
                return Promise.reject(new Error('Blocked (OFR-3): Mandatory CEO Final Round is not cleared.'));
            }

            var created = {
                id: 'OFR_' + String(data().offers.length + 11),
                cid: c.id,
                candidate_name: c.name,
                designation: d.name || c.d,
                proposed_ctc: ctc,
                proposed_by: window.OGHire.capabilities.getCurrentUser().name,
                proposed_at: new Date().toISOString(),
                status: 'Pending MD Approval',
                approved_by: null,
                decided_at: null,
                notes: body.notes || ''
            };
            data().offers.unshift(created);
            if (window.OGHireMockPersist) window.OGHireMockPersist();
            return delay(created);
        },

        decideOffer: function (offerId, body) {
            var ofr = data().offers.find(function (o) { return o.id === offerId; });
            if (!ofr) return Promise.reject(new Error('Offer not found.'));
            if (ofr.status !== 'Pending MD Approval') {
                return Promise.reject(new Error('Offer has already been decided (' + ofr.status + ').'));
            }
            if (!window.OGHire.capabilities.can('can_approve_offer')) {
                return Promise.reject(new Error('Only MD / Admin (can_approve_offer) can approve or reject offers.'));
            }

            var decision = body.decision === 'Approved' ? 'Approved' : 'Rejected';
            ofr.status = decision;
            ofr.approved_by = window.OGHire.capabilities.getCurrentUser().name;
            ofr.decided_at = new Date().toISOString();
            if (body.notes) ofr.notes = body.notes;

            if (decision === 'Approved') {
                var c = data().candidates.find(function (x) { return x.id === ofr.cid; });
                if (c) c.stage = 'OFFER';
            }

            if (window.OGHireMockPersist) window.OGHireMockPersist();
            return delay(ofr);
        },

        resumes: function (params) {
            params = params || {};
            var rows = data().resumes.slice();
            if (params.candidate_id) {
                rows = rows.filter(function (r) { return r.cid === params.candidate_id; });
            }
            rows.sort(function (a, b) {
                return String(b.uploaded_at).localeCompare(String(a.uploaded_at)) || (b.version - a.version);
            });
            return delay({ results: rows });
        },

        uploadResume: function (body) {
            var c = data().candidates.find(function (x) { return x.id === body.candidate_id; });
            if (!c) return Promise.reject(new Error('Select a candidate.'));
            var fileName = String(body.file_name || '').trim();
            if (!fileName) return Promise.reject(new Error('Select a PDF or DOCX file.'));
            if (!/\.(pdf|docx)$/i.test(fileName)) {
                return Promise.reject(new Error('Invalid file type. Only PDF and DOCX resumes are allowed (RES-1 / RES-4).'));
            }
            if (body.size_kb && body.size_kb > 5120) {
                return Promise.reject(new Error('File exceeds maximum 5 MB limit (RES-4).'));
            }

            var existingVersions = data().resumes.filter(function (r) { return r.cid === c.id; });
            var nextVersion = existingVersions.reduce(function (m, r) { return Math.max(m, r.version); }, 0) + 1;
            var created = {
                id: 'RES_' + String(data().resumes.length + 11),
                cid: c.id,
                candidate_name: c.name,
                version: nextVersion,
                file_name: fileName,
                mime: /\.pdf$/i.test(fileName) ? 'application/pdf' : 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                size_kb: body.size_kb || 320,
                uploaded_by: window.OGHire.capabilities.getCurrentUser().name,
                uploaded_at: new Date().toISOString()
            };
            data().resumes.unshift(created);
            if (window.OGHireMockPersist) window.OGHireMockPersist();
            return delay(created);
        },

        downloadResume: function (resumeId) {
            var res = data().resumes.find(function (r) { return r.id === resumeId; });
            if (!res) return Promise.reject(new Error('Resume record not found.'));
            return delay({
                id: res.id,
                file_name: res.file_name,
                version: res.version,
                authorized_endpoint: '/resumes/download/' + res.id,
                mock_notice: 'Simulated authorized controller download (no direct web-root URL exposed).'
            });
        },

        users: function () {
            var activeCandidates = data().candidates.filter(function (c) { return c.is_active; });
            var users = data().users.map(function (u) {
                var roleObj = data().roles.find(function (r) { return r.name === u.role; }) || { capabilities: [] };
                var assigned = activeCandidates.filter(function (c) { return c.owner === u.name; });
                return Object.assign({}, u, {
                    capabilities: roleObj.capabilities,
                    assigned_count: assigned.length,
                    assigned_sample: assigned.slice(0, 5).map(function (c) { return c.id + ' (' + c.name + ')'; })
                });
            });
            return delay({ results: users, roles: data().roles });
        },

        saveUser: function (id, body) {
            var username = String(body.username || '').trim();
            var name = String(body.name || '').trim();
            var role = String(body.role || '').trim();
            if (!username || !name || !role) {
                return Promise.reject(new Error('Username, full name, and role are required.'));
            }
            var dup = data().users.find(function (u) { return u.username.toLowerCase() === username.toLowerCase() && u.id !== id; });
            if (dup) return Promise.reject(new Error('Username "' + username + '" is already in use.'));

            var actor = window.OGHire.capabilities.getCurrentUser().name;
            if (id) {
                var ex = data().users.find(function (u) { return u.id === id; });
                if (!ex) return Promise.reject(new Error('User not found.'));
                var before = 'role: ' + ex.role + ', name: ' + ex.name;
                ex.username = username;
                ex.name = name;
                ex.role = role;
                data().auditLogs.unshift({
                    id: 'AUD_' + String(Date.now()).slice(-4),
                    actor: actor,
                    action: 'USER_UPDATED',
                    object_type: 'User',
                    object_id: ex.id,
                    before: before,
                    after: 'role: ' + role + ', name: ' + name,
                    at: new Date().toISOString()
                });
                if (window.OGHireMockPersist) window.OGHireMockPersist();
                return delay(ex);
            }

            var created = {
                id: 'USR_' + String(data().users.length + 11),
                username: username,
                name: name,
                role: role,
                is_active: true,
                force_password_change: true,
                failed_attempts: 0
            };
            data().users.push(created);
            data().auditLogs.unshift({
                id: 'AUD_' + String(Date.now()).slice(-4),
                actor: actor,
                action: 'USER_CREATED',
                object_type: 'User',
                object_id: created.id,
                before: 'none',
                after: 'username: ' + username + ', role: ' + role + ', password: [REDACTED]',
                at: new Date().toISOString()
            });
            if (window.OGHireMockPersist) window.OGHireMockPersist();
            return delay(created);
        },

        toggleUserActive: function (id) {
            var u = data().users.find(function (x) { return x.id === id; });
            if (!u) return Promise.reject(new Error('User not found.'));
            var prev = u.is_active;
            u.is_active = !u.is_active;
            data().auditLogs.unshift({
                id: 'AUD_' + String(Date.now()).slice(-4),
                actor: window.OGHire.capabilities.getCurrentUser().name,
                action: u.is_active ? 'USER_REACTIVATED' : 'USER_DEACTIVATED',
                object_type: 'User',
                object_id: u.id,
                before: 'is_active: ' + prev,
                after: 'is_active: ' + u.is_active,
                at: new Date().toISOString()
            });
            if (window.OGHireMockPersist) window.OGHireMockPersist();
            return delay(u);
        },

        resetUserPassword: function (id) {
            var u = data().users.find(function (x) { return x.id === id; });
            if (!u) return Promise.reject(new Error('User not found.'));
            u.force_password_change = true;
            u.failed_attempts = 0;
            data().auditLogs.unshift({
                id: 'AUD_' + String(Date.now()).slice(-4),
                actor: window.OGHire.capabilities.getCurrentUser().name,
                action: 'USER_PASSWORD_RESET',
                object_type: 'User',
                object_id: u.id,
                before: 'password: [REDACTED]',
                after: 'password: [REDACTED], force_change: true',
                at: new Date().toISOString()
            });
            if (window.OGHireMockPersist) window.OGHireMockPersist();
            return delay(u);
        },

        saveDesignation: function (id, body) {
            var d = data().designations.find(function (x) { return x.id === id; });
            if (!d) return Promise.reject(new Error('Designation not found.'));
            var before = 'requires_ceo_final: ' + d.requires_ceo_final;
            d.requires_ceo_final = Boolean(body.requires_ceo_final);
            d.interview_probe = String(body.interview_probe || '').trim();
            data().auditLogs.unshift({
                id: 'AUD_' + String(Date.now()).slice(-4),
                actor: window.OGHire.capabilities.getCurrentUser().name,
                action: 'MASTER_DESIGNATION_UPDATED',
                object_type: 'Master',
                object_id: d.id,
                before: before,
                after: 'requires_ceo_final: ' + d.requires_ceo_final,
                at: new Date().toISOString()
            });
            if (window.OGHireMockPersist) window.OGHireMockPersist();
            return delay(d);
        },

        saveOutcome: function (body) {
            var code = String(body.code || '').trim().toUpperCase().replace(/\s+/g, '_');
            var label = String(body.label || '').trim();
            if (!code || !label) return Promise.reject(new Error('Outcome code and label are required.'));
            var existing = data().outcomes.find(function (o) { return o.code === code; });
            if (existing) {
                existing.label = label;
                existing.connected = Boolean(body.connected);
                existing.followup = Boolean(body.followup);
                existing.stage_action = body.stage_action || 'hold';
            } else {
                data().outcomes.push({
                    code: code,
                    label: label,
                    connected: Boolean(body.connected),
                    followup: Boolean(body.followup),
                    stage_action: body.stage_action || 'hold'
                });
            }
            if (window.OGHireMockPersist) window.OGHireMockPersist();
            return delay({ ok: true });
        },

        auditLogs: function (params) {
            params = params || {};
            var rows = data().auditLogs.slice();
            if (params.object_type) {
                rows = rows.filter(function (a) { return a.object_type === params.object_type; });
            }
            if (params.q) {
                var q = params.q.toLowerCase();
                rows = rows.filter(function (a) {
                    return (a.actor + ' ' + a.action + ' ' + a.object_id + ' ' + a.before + ' ' + a.after).toLowerCase().indexOf(q) !== -1;
                });
            }
            return delay({ results: rows });
        }
    };
})(window);
