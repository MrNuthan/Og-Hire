(function (window) {
    'use strict';

    /**
     * Isolated Mock Data Fixtures for Frontend-First Development.
     * Never mix mock records with production database records.
     * Includes the exact 16 designations from REQUIREMENTS.md §4.1.
     */
    var DESIGNATIONS = [
        { id: 'DSG_01', name: 'AdministrationHead',         requires_ceo_final: true,  interview_probe: 'Multi-site facility compliance, vendor contracts, and admin team scaling.' },
        { id: 'DSG_02', name: 'BDERealEstateSales',         requires_ceo_final: false, interview_probe: 'Plot/villa closing cycle, channel partner management, and site visit conversion.' },
        { id: 'DSG_03', name: 'BusinessHead',               requires_ceo_final: true,  interview_probe: 'P&L ownership, regional expansion, and revenue targets delivered.' },
        { id: 'DSG_04', name: 'CRMSpecialist',              requires_ceo_final: false, interview_probe: 'Lead lifecycle automation, WhatsApp/CRM workflows, and retention metrics.' },
        { id: 'DSG_05', name: 'CreativeHead',               requires_ceo_final: true,  interview_probe: 'Brand campaign ownership, studio leadership, and real-estate launch creatives.' },
        { id: 'DSG_06', name: 'DigitalMarketingSpecialist', requires_ceo_final: false, interview_probe: 'Meta/Google lead CPL optimization and landing-page funnel conversion.' },
        { id: 'DSG_07', name: 'GroupCFO',                   requires_ceo_final: true,  interview_probe: 'Which fund-raise, treasury structure, or audit did they personally own end to end?' },
        { id: 'DSG_08', name: 'GroupHRHead',                requires_ceo_final: true,  interview_probe: 'Org design, hiring velocity across business units, and policy governance.' },
        { id: 'DSG_09', name: 'HeadOfLegalA',               requires_ceo_final: true,  interview_probe: 'Hands-on with Karnataka land titles, due diligence, and RERA filings?' },
        { id: 'DSG_10', name: 'HeadOfLegalB',               requires_ceo_final: true,  interview_probe: 'Commercial contracts, litigation strategy, and regulatory compliance.' },
        { id: 'DSG_11', name: 'ITHead',                     requires_ceo_final: true,  interview_probe: 'Enterprise infrastructure, security posture, and internal software delivery.' },
        { id: 'DSG_12', name: 'OperationsHead',             requires_ceo_final: true,  interview_probe: 'Cross-functional execution, SLA governance, and field operations.' },
        { id: 'DSG_13', name: 'ProjectHead',                requires_ceo_final: true,  interview_probe: 'End-to-end project delivery, contractor governance, and schedule control.' },
        { id: 'DSG_14', name: 'SalesHead',                  requires_ceo_final: true,  interview_probe: 'Sales team quota attainment, channel strategy, and high-ticket closures.' },
        { id: 'DSG_15', name: 'TeleCaller',                 requires_ceo_final: false, interview_probe: 'Daily outbound call volume, objection handling, and Kannada/Tamil/English fluency.' },
        { id: 'DSG_16', name: 'UIUXDesigner',               requires_ceo_final: false, interview_probe: 'Portfolio walkthrough and their research-to-handoff process.' }
    ];

    var OUTCOMES = [
        { code: 'CONNECTED',      label: 'Connected — interested',   connected: true,  followup: false, stage_action: 'advance' },
        { code: 'CALLBACK',       label: 'Callback requested',       connected: true,  followup: true,  stage_action: 'callback' },
        { code: 'NO_ANSWER',      label: 'No answer',                connected: false, followup: true,  stage_action: 'hold' },
        { code: 'BUSY',           label: 'Busy',                     connected: false, followup: true,  stage_action: 'hold' },
        { code: 'SWITCHED_OFF',   label: 'Switched off',             connected: false, followup: true,  stage_action: 'hold' },
        { code: 'INVALID_NUMBER', label: 'Invalid / wrong number',   connected: false, followup: false, stage_action: 'unreachable' },
        { code: 'NOT_INTERESTED', label: 'Not interested',           connected: true,  followup: false, stage_action: 'reject' },
        { code: 'CTC_MISMATCH',   label: 'CTC expectation mismatch', connected: true,  followup: false, stage_action: 'reject' }
    ];

    var STAGES = {
        SOURCED: 'Sourced',
        SCREENED: 'Screened',
        CALL_DONE: 'Call done',
        INTERVIEW: 'In interviews',
        OFFER: 'Offer',
        JOINED: 'Joined',
        UNREACHABLE: 'Unreachable',
        REJECTED: 'Rejected'
    };

    var CANDIDATES = [
        { id: 'CND_01', name: 'Ramesh Iyer',        d: 'DSG_07', stage: 'SCREENED',  phone: '9845012345', email: 'ramesh.iyer@example.com', city: 'Bengaluru', owner: 'Deepa K', attempts: 0, last_called_at: null, followup: '', is_active: true, inactive_reason: '', merged_into: null, screening_summary: '18 yrs finance leadership, led ₹450 cr debt raise.' },
        { id: 'CND_02', name: 'Lakshmi Narayanan',  d: 'DSG_07', stage: 'SCREENED',  phone: '9845099887', email: 'lakshmi.n@example.com',   city: 'Chennai',   owner: 'Deepa K', attempts: 2, last_called_at: '2026-11-24T11:20:00+05:30', followup: '2026-11-25', is_active: true, inactive_reason: '', merged_into: null, screening_summary: 'Strong statutory audit background.' },
        { id: 'CND_03', name: 'ಅನಿತಾ ರಾವ್',          d: 'DSG_16', stage: 'CALL_DONE', phone: '9900112233', email: 'anitha.rao@example.com',  city: 'Bengaluru', owner: 'Meera S', attempts: 1, last_called_at: '2026-11-20T10:40:00+05:30', followup: '', is_active: true, inactive_reason: '', merged_into: null, screening_summary: 'Portfolio confirmed. Expects ₹24,00,000, 30 days notice.' },
        { id: 'CND_04', name: 'அருண் குமார்',          d: 'DSG_02', stage: 'SCREENED',  phone: '9611235897', email: 'arun.k@example.com',      city: 'Chennai',   owner: 'Meera S', attempts: 0, last_called_at: null, followup: '', is_active: true, inactive_reason: '', merged_into: null, screening_summary: 'Real estate sales 6 yrs, Tamil & English fluent.' },
        { id: 'CND_05', name: 'Priya Menon',        d: 'DSG_09', stage: 'INTERVIEW', phone: '9731422227', email: 'priya.menon@example.com', city: 'Bengaluru', owner: 'Deepa K', attempts: 1, last_called_at: '2026-11-18T15:00:00+05:30', followup: '', is_active: true, inactive_reason: '', merged_into: null, screening_summary: '7 yrs land litigation & RERA compliance.' },
        { id: 'CND_06', name: 'Arun Thomas',        d: 'DSG_11', stage: 'SCREENED',  phone: '',           email: 'arun.t@example.com',      city: 'Kochi',     owner: '',        attempts: 0, last_called_at: null, followup: '', is_active: true, inactive_reason: '', merged_into: null, screening_summary: 'Missing mobile number — excluded from call queue.' },
        { id: 'CND_07', name: 'Ramesh Iyer (Dup)',  d: 'DSG_07', stage: 'SCREENED',  phone: '9845012345', email: 'ramesh.alt@example.com',  city: 'Bengaluru', owner: '',        attempts: 0, last_called_at: null, followup: '', is_active: false, inactive_reason: 'Duplicate mobile number during CSV import', merged_into: 'CND_01', screening_summary: 'Merged duplicate record.' },
        { id: 'CND_08', name: 'Suresh Gowda',       d: 'DSG_13', stage: 'SCREENED',  phone: '9611235898', email: 'suresh.g@example.com',    city: 'Kolar',     owner: 'Meera S', attempts: 1, last_called_at: '2026-11-19T09:30:00+05:30', followup: '2026-11-28', is_active: true, inactive_reason: '', merged_into: null, screening_summary: '12 yrs civil project delivery.' }
    ];

    var extraNames = [
        'Anand Krishnan', 'Deepa Shetty', 'Vikram Rao', 'Nisha Pillai', 'Rohan Desai',
        'Kavya Hegde', 'Sandeep Kulkarni', 'Meghana Reddy', 'Imran Shaikh', 'Pooja Bhat',
        'Girish Nayak', 'Shruti Joshi', 'Mahesh Patil', 'Divya Prasad', 'Naveen Kumar',
        'Rekha Murthy', 'Tarun Bose', 'Keerthana V', 'Harish Gowda', 'Swathi Menon'
    ];
    extraNames.forEach(function (name, idx) {
        var d = DESIGNATIONS[idx % DESIGNATIONS.length];
        var stage = idx % 6 === 0 ? 'SOURCED' : (idx % 9 === 0 ? 'OFFER' : 'SCREENED');
        CANDIDATES.push({
            id: 'CND_' + String(idx + 9).padStart(2, '0'),
            name: name,
            d: d.id,
            stage: stage,
            phone: idx === 14 ? '' : '9' + String(810000000 + idx * 1357913).slice(0, 9),
            email: name.toLowerCase().replace(/[^a-z]/g, '.') + '@example.com',
            city: ['Bengaluru', 'Mysuru', 'Chennai', 'Hyderabad', 'Pune'][idx % 5],
            owner: ['Deepa K', 'Meera S', 'Arun T', ''][idx % 4],
            attempts: idx % 3,
            last_called_at: idx % 3 === 0 ? null : '2026-11-' + String(15 + (idx % 10)).padStart(2, '0') + 'T11:00:00+05:30',
            followup: idx % 5 === 0 ? '2026-11-24' : (idx % 4 === 0 ? '2026-11-29' : ''),
            is_active: true,
            inactive_reason: '',
            merged_into: null,
            screening_summary: 'Screened against ' + d.name + ' criteria.'
        });
    });

    var CALL_LOGS = {
        CND_02: [
            { id: 'CAL_02', n: 2, outcome_code: 'NO_ANSWER', outcome_label: 'No answer', by: 'Deepa K', at: '2026-11-24T11:20:00+05:30', notes: 'Rang out twice.', next_call_date: '2026-11-25' },
            { id: 'CAL_01', n: 1, outcome_code: 'BUSY', outcome_label: 'Busy', by: 'Deepa K', at: '2026-11-21T16:05:00+05:30', notes: 'Asked to try mid-morning.', next_call_date: '2026-11-24' }
        ],
        CND_03: [
            { id: 'CAL_03', n: 1, outcome_code: 'CONNECTED', outcome_label: 'Connected — interested', by: 'Meera S', at: '2026-11-20T10:40:00+05:30', notes: 'Keen. Can start 01/01/2027.', next_call_date: '' }
        ],
        CND_05: [
            { id: 'CAL_04', n: 1, outcome_code: 'CONNECTED', outcome_label: 'Connected — interested', by: 'Deepa K', at: '2026-11-18T15:00:00+05:30', notes: 'Available for interview.', next_call_date: '' }
        ],
        CND_08: [
            { id: 'CAL_05', n: 1, outcome_code: 'CALLBACK', outcome_label: 'Callback requested', by: 'Meera S', at: '2026-11-19T09:30:00+05:30', notes: 'On site, asked to call on 28th.', next_call_date: '2026-11-28' }
        ]
    };

    var INTERVIEWS = [
        {
            id: 'ITV_01', cid: 'CND_05', candidate_name: 'Priya Menon', designation_id: 'DSG_09', designation: 'HeadOfLegalA',
            round: 'Round 2 — Technical & RERA', is_deciding: true, is_ceo_final: false,
            scheduled_at: '2026-11-27T15:30:00+05:30', mode: 'Google Meet',
            panel: ['Sandhya Hegde', 'Pavan'], status: 'Scheduled', invite_sent: true,
            rescheduled_from: null, rescheduled_to: null,
            feedbacks: [], feedback_count: 0
        },
        {
            id: 'ITV_02', cid: 'CND_03', candidate_name: 'ಅನಿತಾ ರಾವ್', designation_id: 'DSG_16', designation: 'UIUXDesigner',
            round: 'Round 1 — Portfolio', is_deciding: true, is_ceo_final: false,
            scheduled_at: '2026-11-28T11:00:00+05:30', mode: 'Office — Jayanagar',
            panel: ['Akash Arya', 'Sandhya Hegde'], status: 'Scheduled', invite_sent: false,
            rescheduled_from: null, rescheduled_to: null,
            feedbacks: [], feedback_count: 0
        },
        {
            id: 'ITV_03', cid: 'CND_05', candidate_name: 'Priya Menon', designation_id: 'DSG_09', designation: 'HeadOfLegalA',
            round: 'Round 1 — Initial Panel', is_deciding: false, is_ceo_final: false,
            scheduled_at: '2026-11-20T16:00:00+05:30', mode: 'Google Meet',
            panel: ['Sandhya Hegde'], status: 'Completed', invite_sent: true,
            rescheduled_from: null, rescheduled_to: null,
            feedbacks: [
                {
                    panel_member: 'Sandhya Hegde',
                    verdict: 'Cleared',
                    notes: 'Strong Karnataka land due diligence knowledge.',
                    submitted_at: '2026-11-20T17:15:00+05:30',
                    scores: [
                        { criterion: 'Land Title & RERA Depth', score: 5 },
                        { criterion: 'Communication & Stakeholder Clarity', score: 4 }
                    ]
                }
            ],
            feedback_count: 1
        },
        {
            id: 'ITV_04', cid: 'CND_09', candidate_name: 'Anand Krishnan', designation_id: 'DSG_01', designation: 'AdministrationHead',
            round: 'Round 2 — Technical / Domain', is_deciding: true, is_ceo_final: false,
            scheduled_at: '2026-11-21T14:00:00+05:30', mode: 'Office — Jayanagar',
            panel: ['Vishal (Admin / MD)'], status: 'Completed', invite_sent: true,
            rescheduled_from: null, rescheduled_to: null,
            feedbacks: [{ panel_member: 'Vishal (Admin / MD)', verdict: 'Cleared', notes: 'Cleared deciding round.', submitted_at: '2026-11-21T15:00:00+05:30', scores: [] }],
            feedback_count: 1
        },
        {
            id: 'ITV_05', cid: 'CND_09', candidate_name: 'Anand Krishnan', designation_id: 'DSG_01', designation: 'AdministrationHead',
            round: 'CEO Final Round', is_deciding: false, is_ceo_final: true,
            scheduled_at: '2026-11-22T16:00:00+05:30', mode: 'Office — Jayanagar',
            panel: ['CEO (Oraiyan Groups)'], status: 'Completed', invite_sent: true,
            rescheduled_from: null, rescheduled_to: null,
            feedbacks: [{ panel_member: 'CEO (Oraiyan Groups)', verdict: 'Cleared', notes: 'Approved by CEO for offer.', submitted_at: '2026-11-22T16:45:00+05:30', scores: [] }],
            feedback_count: 1
        }
    ];

    var OFFERS = [
        {
            id: 'OFR_01', cid: 'CND_10', candidate_name: 'Deepa Shetty', designation: 'BDERealEstateSales',
            proposed_ctc: 950000, proposed_by: 'Deepa K (HR Manager)', proposed_at: '2026-11-23T11:30:00+05:30',
            status: 'Pending MD Approval', approved_by: null, decided_at: null, notes: 'Standard BDE package with variable incentive.'
        },
        {
            id: 'OFR_02', cid: 'CND_11', candidate_name: 'Vikram Rao', designation: 'UIUXDesigner',
            proposed_ctc: 1850000, proposed_by: 'Deepa K (HR Manager)', proposed_at: '2026-11-20T14:00:00+05:30',
            status: 'Approved', approved_by: 'Vishal (Admin / MD)', decided_at: '2026-11-21T10:15:00+05:30', notes: 'Approved as proposed.'
        },
        {
            id: 'OFR_03', cid: 'CND_12', candidate_name: 'Nisha Pillai', designation: 'CRMSpecialist',
            proposed_ctc: 1400000, proposed_by: 'Deepa K (HR Manager)', proposed_at: '2026-11-18T16:00:00+05:30',
            status: 'Rejected', approved_by: 'Vishal (Admin / MD)', decided_at: '2026-11-19T09:45:00+05:30', notes: 'Exceeds approved band for CRM Specialist.'
        }
    ];

    var RESUMES = [
        { id: 'RES_01', cid: 'CND_05', candidate_name: 'Priya Menon', version: 2, file_name: 'Priya_Menon_Legal_v2.pdf', mime: 'application/pdf', size_kb: 412, uploaded_by: 'Deepa K (HR Manager)', uploaded_at: '2026-11-19T12:10:00+05:30' },
        { id: 'RES_02', cid: 'CND_05', candidate_name: 'Priya Menon', version: 1, file_name: 'Priya_Menon_Initial.docx', mime: 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', size_kb: 285, uploaded_by: 'Deepa K (HR Manager)', uploaded_at: '2026-11-15T09:30:00+05:30' },
        { id: 'RES_03', cid: 'CND_03', candidate_name: 'ಅನಿತಾ ರಾವ್', version: 1, file_name: 'Anitha_Rao_UX_Portfolio.pdf', mime: 'application/pdf', size_kb: 1240, uploaded_by: 'Meera S (Recruiter)', uploaded_at: '2026-11-20T10:50:00+05:30' }
    ];

    var ROLES = [
        { name: 'Admin / MD',          capabilities: ['can_manage_users','can_manage_masters','can_view_all_candidates','can_import_candidates','can_assign_candidates','can_log_calls','can_schedule_interviews','can_submit_feedback','can_propose_offer','can_approve_offer','can_view_reports','can_upload_resume'] },
        { name: 'HR Manager',          capabilities: ['can_view_all_candidates','can_import_candidates','can_assign_candidates','can_log_calls','can_schedule_interviews','can_propose_offer','can_view_reports','can_upload_resume'] },
        { name: 'Recruiter / Caller',  capabilities: ['can_log_calls','can_upload_resume'] },
        { name: 'Interviewer (Panel)', capabilities: ['can_submit_feedback'] },
        { name: 'CEO',                 capabilities: ['can_view_all_candidates','can_submit_feedback','can_view_reports'] }
    ];

    var USERS = [
        { id: 'USR_01', username: 'vishal.md',  name: 'Vishal',        role: 'Admin / MD',          is_active: true,  force_password_change: false, failed_attempts: 0 },
        { id: 'USR_02', username: 'deepa.hr',   name: 'Deepa K',       role: 'HR Manager',          is_active: true,  force_password_change: false, failed_attempts: 0 },
        { id: 'USR_03', username: 'meera.rec',  name: 'Meera S',       role: 'Recruiter / Caller',  is_active: true,  force_password_change: false, failed_attempts: 0 },
        { id: 'USR_04', username: 'sandhya.p',  name: 'Sandhya Hegde', role: 'Interviewer (Panel)', is_active: true,  force_password_change: false, failed_attempts: 0 },
        { id: 'USR_05', username: 'ceo.oraiyan',name: 'CEO (Oraiyan)', role: 'CEO',                 is_active: true,  force_password_change: false, failed_attempts: 0 },
        { id: 'USR_06', username: 'arun.rec',   name: 'Arun T',        role: 'Recruiter / Caller',  is_active: true,  force_password_change: true,  failed_attempts: 0 }
    ];

    var AUDIT_LOGS = [
        { id: 'AUD_01', actor: 'Vishal (Admin / MD)', action: 'OFFER_APPROVED', object_type: 'Offer', object_id: 'OFR_02', before: 'Pending MD Approval', after: 'Approved (₹18,50,000)', at: '2026-11-21T10:15:00+05:30' },
        { id: 'AUD_02', actor: 'Deepa K (HR Manager)', action: 'CANDIDATE_ASSIGNED', object_type: 'Candidate', object_id: 'CND_03', before: 'owner: Unassigned', after: 'owner: Meera S', at: '2026-11-19T14:15:00+05:30' },
        { id: 'AUD_03', actor: 'Vishal (Admin / MD)', action: 'USER_PASSWORD_RESET', object_type: 'User', object_id: 'USR_06', before: 'password: [REDACTED]', after: 'password: [REDACTED], force_change: true', at: '2026-11-18T11:00:00+05:30' },
        { id: 'AUD_04', actor: 'Deepa K (HR Manager)', action: 'CANDIDATE_UPDATED', object_type: 'Candidate', object_id: 'CND_01', before: 'pan: [REDACTED], bank_account: [REDACTED]', after: 'stage: SCREENED, pan: [REDACTED]', at: '2026-11-17T16:40:00+05:30' }
    ];

    var PANEL_MEMBERS = [
        'Sandhya Hegde',
        'Pavan',
        'Akash Arya',
        'Vishal (Admin / MD)',
        'CEO (Oraiyan Groups)'
    ];

    var DESIGNATION_CRITERIA = {
        DSG_09: [
            { criterion: 'Land Title & RERA Depth', weight: 40 },
            { criterion: 'Litigation & Risk Assessment', weight: 35 },
            { criterion: 'Communication & Stakeholder Clarity', weight: 25 }
        ],
        DSG_16: [
            { criterion: 'Portfolio & Visual Craft', weight: 40 },
            { criterion: 'UX Research & Handoff Process', weight: 35 },
            { criterion: 'Product Thinking', weight: 25 }
        ],
        DEFAULT: [
            { criterion: 'Domain Expertise', weight: 40 },
            { criterion: 'Problem Solving & Execution', weight: 35 },
            { criterion: 'Communication & Cultural Fit', weight: 25 }
        ]
    };

    var CALLERS = [
        { id: 'USR_02', name: 'Deepa K', role: 'HR Manager' },
        { id: 'USR_03', name: 'Meera S', role: 'Recruiter / Caller' },
        { id: 'USR_06', name: 'Arun T',  role: 'Recruiter / Caller' }
    ];

    var REASSIGNMENTS = [
        { id: 'ASG_01', cid: 'CND_03', candidate_name: 'ಅನಿತಾ ರಾವ್', from_owner: 'Unassigned', to_owner: 'Meera S', by: 'Deepa K', at: '2026-11-19T14:15:00+05:30' },
        { id: 'ASG_02', cid: 'CND_05', candidate_name: 'Priya Menon', from_owner: 'Meera S', to_owner: 'Deepa K', by: 'Vishal (Admin / MD)', at: '2026-11-17T10:05:00+05:30' }
    ];

    // Add 50 unassigned screened candidates for Phase 3 round-robin (50 across 3 callers) demo
    for (var u = 1; u <= 50; u++) {
        var ud = DESIGNATIONS[u % DESIGNATIONS.length];
        CANDIDATES.push({
            id: 'CND_U' + String(u).padStart(2, '0'),
            name: 'Pool Candidate ' + String(u).padStart(2, '0'),
            d: ud.id,
            stage: 'SCREENED',
            phone: '9' + String(700000000 + u * 112233).slice(0, 9),
            email: 'pool.' + u + '@example.com',
            city: ['Bengaluru', 'Chennai', 'Mysuru', 'Hyderabad'][u % 4],
            owner: '',
            attempts: 0,
            last_called_at: null,
            followup: '',
            is_active: true,
            inactive_reason: '',
            merged_into: null,
            screening_summary: 'Unassigned pool candidate for ' + ud.name + '.'
        });
    }

    var MOCK_STORAGE_KEY = 'oghire_mock_state_v1';

    var initialState = {
        designations: DESIGNATIONS,
        outcomes: OUTCOMES,
        stages: STAGES,
        callers: CALLERS,
        panelMembers: PANEL_MEMBERS,
        designationCriteria: DESIGNATION_CRITERIA,
        candidates: CANDIDATES,
        callLogs: CALL_LOGS,
        interviews: INTERVIEWS,
        offers: OFFERS,
        resumes: RESUMES,
        roles: ROLES,
        users: USERS,
        auditLogs: AUDIT_LOGS,
        reassignments: REASSIGNMENTS
    };

    try {
        var savedRaw = window.sessionStorage.getItem(MOCK_STORAGE_KEY);
        if (savedRaw) {
            var parsed = JSON.parse(savedRaw);
            if (parsed && Array.isArray(parsed.candidates)) {
                initialState.candidates = parsed.candidates;
                initialState.callLogs = parsed.callLogs || CALL_LOGS;
                initialState.interviews = parsed.interviews || INTERVIEWS;
                initialState.offers = parsed.offers || OFFERS;
                initialState.resumes = parsed.resumes || RESUMES;
                initialState.users = parsed.users || USERS;
                initialState.designations = parsed.designations || DESIGNATIONS;
                initialState.outcomes = parsed.outcomes || OUTCOMES;
                initialState.auditLogs = parsed.auditLogs || AUDIT_LOGS;
                initialState.reassignments = parsed.reassignments || REASSIGNMENTS;
            }
        }
    } catch (e) {
        // ignore storage errors
    }

    window.OGHireMockData = initialState;
    window.OGHireMockPersist = function () {
        try {
            window.sessionStorage.setItem(MOCK_STORAGE_KEY, JSON.stringify({
                candidates: window.OGHireMockData.candidates,
                callLogs: window.OGHireMockData.callLogs,
                interviews: window.OGHireMockData.interviews,
                offers: window.OGHireMockData.offers,
                resumes: window.OGHireMockData.resumes,
                users: window.OGHireMockData.users,
                designations: window.OGHireMockData.designations,
                outcomes: window.OGHireMockData.outcomes,
                auditLogs: window.OGHireMockData.auditLogs,
                reassignments: window.OGHireMockData.reassignments
            }));
        } catch (e) {
            // ignore storage errors
        }
    };
})(window);
