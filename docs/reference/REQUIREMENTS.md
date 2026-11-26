# HR Interview Screening System — Requirement Document

**Project:** OG Hire (HR Interview & Screening)
**Owner:** Vishal, IT Head — Oraiyan Groups
**Version:** 1.0
**Date:** 26/11/2026
**Status:** Phase 1 — in development

---

## 1. Purpose

Oraiyan Groups runs hiring drives where candidate data currently lives in a single-file HTML tracker (`Oraiyan_Hiring_Drive_Tracker_v2.html`). That file has no login, no call history, no interview record and no audit trail — one person holds the file and everyone else works from WhatsApp messages.

This system replaces it with a multi-user web application that tracks a candidate from first call to offer, with every action attributed to a named user.

## 2. Scope

### In scope (Phase 1)
- Credentialed login with capability-based permissions
- Candidate master with CSV/Excel import and export
- Assignment of candidates to callers; each caller sees only their own queue
- Call logging with outcome codes that drive the pipeline
- Interview scheduling (free date-time), panel assignment, scorecards
- CEO final round, configurable per designation
- Resume upload, stored outside the web root, served through an authenticated controller
- Offer CTC proposed by HR, approved by MD
- Audit log of every state change
- REST API so the frontend can be developed separately

### Out of scope (Phase 1)
- System-generated email or SMS. HR sends interview invites manually.
- Candidate-facing portal or self-service application form
- Payroll, onboarding, or post-joining records
- Resume parsing / JD matching (separate desktop application)
- Calendar integration (Google/Outlook)

## 3. Users and Roles

Permissions are stored as **capability flags**, not role names. A role is a named bundle of capabilities. This allows new roles without code changes.

| Role | Purpose |
|---|---|
| Admin / MD | Full access, user management, offer approval |
| HR Manager | Candidate master, assignment, scheduling, offer proposal |
| Recruiter / Caller | Own assigned candidate queue, call logging only |
| Interviewer (Panel) | Own scheduled interviews, scorecard submission |
| CEO | Final round interviews, read access across pipeline |

### Capabilities

```
can_manage_users          can_manage_masters
can_view_all_candidates   can_import_candidates
can_assign_candidates     can_log_calls
can_schedule_interviews   can_submit_feedback
can_propose_offer         can_approve_offer
can_view_reports          can_upload_resume
```

**Rule:** no business logic in the codebase may branch on a role name. All checks go through `capability_required()` / `capability_any_required()`.

## 4. Master Data

### 4.1 Designations
16 designations, maintained as master data, not hard-coded:

```
AdministrationHead, BDERealEstateSales, BusinessHead, CRMSpecialist,
CreativeHead, DigitalMarketingSpecialist, GroupCFO, GroupHRHead,
HeadOfLegalA, HeadOfLegalB, ITHead, OperationsHead, ProjectHead,
SalesHead, TeleCaller, UIUXDesigner
```

Each designation carries:
- `requires_ceo_final` — whether the CEO round is mandatory for this role
- `interview_probe` — the standard probing questions for the panel
- Its own set of **screening criteria** and **interview rounds**

### 4.2 Interview rounds
Rounds are configured per designation and ordered. One round per designation is marked `is_deciding` — the round whose verdict decides the candidate's fate.

### 4.3 Call outcomes
Outcome codes are master data with behaviour flags, so adding an outcome does not need a code change. Each outcome declares what it does to the candidate: advance, hold, reject, schedule callback, or mark unreachable.

## 5. Functional Requirements

### 5.1 Authentication
| ID | Requirement |
|---|---|
| AUTH-1 | Username + password login. Argon2 hashing. |
| AUTH-2 | Account locks after a configured number of failed attempts. |
| AUTH-3 | Sessions stored server-side (database), not in a signed cookie alone. |
| AUTH-4 | Password change invalidates all other sessions for that user. |
| AUTH-5 | Admin can reset any user's password and force a change on next login. |
| AUTH-6 | No self-registration. Users are created by Admin only. |

### 5.2 User management
| ID | Requirement |
|---|---|
| USR-1 | Admin creates, edits and deactivates users. Users are never deleted. |
| USR-2 | Each user has exactly one role; the role carries the capabilities. |
| USR-3 | Deactivating a user must not orphan their candidate assignments — the system must list what they hold before deactivation. |

### 5.3 Candidate management
| ID | Requirement |
|---|---|
| CND-1 | Candidate identity key is the **mobile number**. No two active candidates share a number. |
| CND-2 | Import accepts CSV/Excel. Designation matching is loose (case and space insensitive) so "BDE RealEstate Sales" matches `BDERealEstateSales`. |
| CND-3 | Import runs a **dry-run first**, reporting rows to be created, updated and skipped, before anything is written. |
| CND-4 | Duplicates are made **inactive**, never deleted. Each inactive row records `inactive_reason` and `merged_into`. |
| CND-5 | Candidates with no mobile number are flagged — they cannot enter the call queue. |
| CND-6 | Names must support Kannada and Tamil scripts (`utf8mb4` throughout). |
| CND-7 | Export produces the current filtered list as CSV. |

### 5.4 Assignment
| ID | Requirement |
|---|---|
| ASG-1 | HR assigns candidates to callers individually or in bulk. |
| ASG-2 | An unassigned pool is visible to HR with counts by designation. |
| ASG-3 | Round-robin distribution across selected callers in one action. |
| ASG-4 | A caller's list shows only candidates assigned to them. |
| ASG-5 | Reassignment is logged with who moved it and when. |
| ASG-6 | Workload view: open candidates per caller. |

### 5.5 Call tracking
| ID | Requirement |
|---|---|
| CAL-1 | A call log records outcome, remarks, timestamp and the user who logged it. |
| CAL-2 | Call logs are **append-only**. No edits, no deletes. A correction is a new log. |
| CAL-3 | The outcome's behaviour flags drive the candidate's stage automatically. |
| CAL-4 | A candidate may not be logged against by a user they are not assigned to, unless that user has `can_view_all_candidates`. |
| CAL-5 | A call-back outcome requires a next-call date. |
| CAL-6 | The call queue is ordered: overdue call-backs first, then never-called, then oldest-contacted. |

### 5.6 Interviews
| ID | Requirement |
|---|---|
| INT-1 | Only rounds valid for the candidate's designation and current stage may be scheduled. |
| INT-2 | Scheduling is a **free date and time**. The system does not hold slots; HR coordinates offline. |
| INT-3 | The system warns on a panel member clash (same person, overlapping time) but does not block it. |
| INT-4 | The CEO conducts and scores the final round himself — not read-only — where `requires_ceo_final` is set. |
| INT-5 | A scorecard uses the designation's criteria, each scored, with an overall verdict and notes. |
| INT-6 | Feedback is submitted once per panel member per interview. Resubmission is blocked. |
| INT-7 | Reschedule preserves the original record and links the new one. |
| INT-8 | A panel member sees only their own scheduled interviews. |

### 5.7 Offer
| ID | Requirement |
|---|---|
| OFR-1 | HR proposes the offer CTC (₹). |
| OFR-2 | MD approves or rejects. No offer is live without MD approval. |
| OFR-3 | An offer cannot be proposed until the deciding round is cleared and, where required, the CEO round is cleared. The system must state the blocking reason, not just refuse. |
| OFR-4 | Approved and rejected offers are both retained with the approver and timestamp. |

### 5.8 Resume
| ID | Requirement |
|---|---|
| RES-1 | PDF/DOCX upload per candidate. Multiple versions retained. |
| RES-2 | Files are stored **outside the web document root**. |
| RES-3 | Download is served by an authenticated controller that checks the user's capability for that candidate. No direct URL access. |
| RES-4 | File type and size are validated server-side, not only in the browser. |

### 5.9 Dashboard and reporting
| ID | Requirement |
|---|---|
| RPT-1 | KPI cards with a comparison against the previous equivalent period. |
| RPT-2 | Calls-per-day chart over the selected range. |
| RPT-3 | Pipeline funnel by stage. |
| RPT-4 | Breakdown by designation. |
| RPT-5 | Date filtering: presets (7/30/90/365 days) plus explicit from/to. |
| RPT-6 | Candidate list supports search, filters, sortable columns and pagination. |

### 5.10 Audit
| ID | Requirement |
|---|---|
| AUD-1 | Every create, update and state change writes an audit row through a single service function. |
| AUD-2 | Audit records the actor, action, object, before/after and IST timestamp. |
| AUD-3 | Password, PAN, Aadhaar and bank fields are **redacted at write time** and never reach the audit table. |
| AUD-4 | Audit rows cannot be edited or deleted through the application. |

## 6. Data Model (entities)

| Entity | Key attributes |
|---|---|
| `Role` | name, capability flags |
| `User` | username, password hash, role, is_active, failed attempt count, lock state |
| `Designation` | name, slug, requires_ceo_final, interview_probe |
| `DesignationCriteria` | designation, criterion, weight, order |
| `DesignationRound` | designation, round name, order, is_deciding |
| `CallOutcome` | code, label, behaviour flags |
| `Candidate` | name, mobile (identity), email, designation, stage, assigned_to, is_active, inactive_reason, merged_into |
| `CallLog` | candidate, outcome, remarks, next_call_date, logged_by, logged_at |
| `CandidateStageHistory` | candidate, from_stage, to_stage, cause, actor, at |
| `Interview` | candidate, round, scheduled_at, mode, panel, status |
| `FeedbackScore` | interview, panel member, criterion, score |
| `InterviewFeedback` | interview, panel member, verdict, notes |
| `Offer` | candidate, proposed_ctc, proposed_by, approved_by, status |
| `Resume` | candidate, file path, uploaded_by, version |
| `AuditLog` | actor, action, object type/id, before, after, at |

**Primary keys** are prefixed strings (`CND_xxxxxxxx`, `ITV_xxxxxxxx`, `AUD_xxxxxxxx`) — readable in logs and safe to quote in WhatsApp without exposing row counts.

## 7. API Contract (for frontend handoff)

Base: `/api`. JSON in, JSON out. Session-cookie authentication with CSRF.

| Endpoint | Method | Returns |
|---|---|---|
| `/api/me/` | GET | current user + capability flags |
| `/api/masters/` | GET | designations, rounds, outcomes, users |
| `/api/dashboard/?from=&to=` | GET | KPI cards, chart series, funnel, by-designation |
| `/api/candidates/` | GET | paginated list |
| `/api/candidates/{id}/` | GET | detail with call history and interviews |
| `/api/candidates/{id}/calls/` | POST | log a call |
| `/api/calls/queue/?mine=1` | GET | ordered call queue |
| `/api/interviews/?mine=1` | GET | scheduled interviews |
| `/api/interviews/{id}/feedback/` | POST | submit scorecard |
| `/api/worklist/` | GET | counts for the sidebar badges |

**Conventions the frontend depends on:**
- Sorting: `?ordering=name` ascending, `?ordering=-name` descending (DRF `OrderingFilter` format)
- Pagination response: `{count, page, page_size, num_pages, results}`
- Dates in responses: ISO 8601 with IST offset. Dates shown to the user: DD/MM/YYYY.
- Money: integer rupees, displayed with ₹ and Indian digit grouping.
- Errors: HTTP status + `{detail}` or `{field: [messages]}`.

## 8. Non-Functional Requirements

| Area | Requirement |
|---|---|
| Platform | Python 3.12, Django 5.2 LTS |
| Database | MySQL 8.x, `utf8mb4`, strict mode |
| Timezone | `Asia/Kolkata`. All stored timestamps UTC, all displayed IST. |
| Passwords | Argon2 |
| Headers | Strict CSP — no inline scripts or styles. HSTS, X-Frame-Options, no sniffing. |
| Transport | HTTPS only. Secure + HttpOnly + SameSite cookies. |
| Mobile | The UI is mobile-first. Callers work from phones. |
| Scale | ~5,000 candidates, ~25 users. No sharding, caching or queueing needed. |
| Static files | WhiteNoise |
| Serving | gunicorn under systemd, behind nginx |
| Backup | Nightly database dump + `media/` archive, retained 14 days, stored off the instance |

## 9. Deployment

| Item | Value |
|---|---|
| Host | AWS EC2, managed via aaPanel |
| IP | 13.204.203.34 |
| Domain | hrinterviewscreening.oraiyan.com |
| Site path | `/www/wwwroot/hrinterviewscreening` |
| Database | `hr_interview` |
| App port | 127.0.0.1:8085 (gunicorn), proxied by nginx |
| Certificate | Let's Encrypt |

### Deployment constraints
- `.env` must be `chmod 600` and must never sit in a path nginx can serve. nginx must explicitly deny `.env`, `*.zip`, `*.sql` and `.git`.
- `config/__init__.py` must be **empty** on the server — `mysqlclient` is compiled there, so the PyMySQL shim is only for the Windows dev machine.
- nginx on aaPanel is not managed by systemd. Reload with `nginx -s reload`.
- The vhost needs an explicit `location /` proxy block and `location ^~ /static/`. The `^~` is required — aaPanel's existing `location ~ .*\.(js|css)?$` regex block would otherwise win.
- No deployment artefact (zip, SQL dump, backup) may be left in the document root.

## 10. Known Constraints and Accepted Limitations

| # | Limitation | Plan |
|---|---|---|
| 1 | No email/SMS in Phase 1. HR sends invites manually. | Phase 2 |
| 2 | 65 imported rows have mobile numbers destroyed by Excel scientific notation (`9.18861E+12`) and are unrecoverable. | Re-collect from source |
| 3 | One duplicate group (two emails on one mobile) was deliberately left unmerged — needs a human decision. | HR to confirm |
| 4 | Interview slots are free text. Double-booking is warned, not prevented. | Acceptable; HR coordinates offline |
| 5 | No candidate-facing status page. | Not planned |

## 11. Acceptance Criteria

Phase 1 is accepted when:

1. A recruiter logs in, sees only their assigned candidates, and logs a call that moves the candidate's stage automatically.
2. HR bulk-assigns 50 unassigned candidates across 3 callers in one action and the workload view reflects it.
3. HR schedules an interview, the panel member sees it in their own list, submits a scorecard, and cannot submit it twice.
4. A designation with `requires_ceo_final` blocks the offer until the CEO round is cleared, and states the reason.
5. HR proposes a CTC; the offer stays pending until the MD approves it.
6. A resume is uploaded and can only be downloaded by a logged-in user with the capability; a direct file URL returns 403/404.
7. An import of a file containing known duplicates produces a dry-run report, and after confirmation the duplicates are inactive with a reason — not deleted.
8. The audit log shows every one of the above actions with the correct actor and IST timestamp, and contains no password or PAN value.
9. Every screen is usable on a 400px-wide phone with no horizontal scroll.

## 12. Team and Responsibilities

| Area | Owner |
|---|---|
| Backend, data model, deployment | Vishal |
| Frontend against the REST API | Nuthan (intern) |
| Master data (designations, criteria, rounds) | HR, loaded by Vishal |
| Final round and offer approval | CEO / MD |

---

## Open Items Requiring a Decision

1. **Auth for the API** — session cookie (current assumption) or token? Affects whether the frontend can be hosted on a different origin.
2. **Does the Django-rendered UI stay** alongside the new frontend, or is it retired once the API frontend ships?
3. **Nuthan's scope** — all screens, or dashboard + list only while the interview flow stays server-rendered?
4. **Read-only first?** — whether the new frontend ships read-only initially, with writes still going through the existing UI.
