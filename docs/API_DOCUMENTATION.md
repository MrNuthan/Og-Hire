# OG Hire — Complete REST API Documentation (`/api`)

**Base URL:** `/api` (Same-origin Laravel 13 REST API)  
**Authentication:** Laravel session cookie + `X-CSRF-TOKEN` header on all state-changing requests (`POST`, `PUT`, `PATCH`, `DELETE`).  
**Standard Error Codes:** `401` (Unauthenticated / inactive session), `403` (Missing capability, Policy denial, or `force_password_change`), `404` (Not found), `409` (Conflict / locked state / referenced master), `422` (Validation error), `423` (Account locked), `429` (IP rate limit exceeded).

---

## 1. Authentication & Session (`routes/api.php`)

| Method | URL | Auth / Capability | Purpose |
| :--- | :--- | :--- | :--- |
| `POST` | `/api/auth/login` | Public (`throttle:20,1`) | Session login with Argon2id + 5-attempt/15-min lockout |
| `POST` | `/api/auth/logout` | `auth` | Invalidate session & regenerate CSRF token |
| `POST` | `/api/auth/password-change` | `auth` | Change password, clear `force_password_change`, revoke other sessions |
| `GET` | `/api/me` | `auth`, `password.changed` | Current user profile & live capabilities |

- **Login Request:** `{"username": "admin.md", "password": "..."}`
- **Login Success (`200`):** `{"id": "USR_...", "username": "admin.md", "name": "...", "role": "Admin / MD", "capabilities": [...], "force_password_change": false}`

---

## 2. Master Data Management (`/api/masters`)

| Method | URL | Capability | Purpose |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/masters` | Authenticated | List designations (with criteria/rounds), call outcomes, and `stages` (`?search=&is_active=&requires_ceo_final=`) |
| `GET` | `/api/masters/designations` | Authenticated | List/filter designations |
| `GET` | `/api/masters/designations/{designation}` | Authenticated | View single designation |
| `POST` | `/api/masters/designations` | `can_manage_masters` | Create designation (unique name & slug) |
| `PUT` | `/api/masters/designations/{designation}` | `can_manage_masters` | Update designation |
| `POST` | `/api/masters/designations/{designation}/toggle-active` | `can_manage_masters` | Activate/deactivate designation |
| `GET` | `/api/masters/designations/{designation}/criteria` | Authenticated | List designation criteria |
| `POST` | `/api/masters/designations/{designation}/criteria` | `can_manage_masters` | Add criterion (`weight` 1–100) |
| `PUT` | `/api/masters/designations/{designation}/criteria` | `can_manage_masters` | Bulk sync criteria |
| `PUT` | `/api/masters/designations/{designation}/criteria/{criterion}` | `can_manage_masters` | Update criterion |
| `POST` | `/api/masters/designations/{designation}/criteria/{criterion}/toggle-active` | `can_manage_masters` | Toggle criterion status |
| `GET` | `/api/masters/designations/{designation}/rounds` | Authenticated | List designation interview rounds |
| `POST` | `/api/masters/designations/{designation}/rounds` | `can_manage_masters` | Add round (unique `round_order`; max 1 active deciding / CEO final) |
| `PUT` | `/api/masters/designations/{designation}/rounds` | `can_manage_masters` | Bulk sync rounds |
| `PUT` | `/api/masters/designations/{designation}/rounds/{round}` | `can_manage_masters` | Update round |
| `POST` | `/api/masters/designations/{designation}/rounds/{round}/toggle-active` | `can_manage_masters` | Toggle round status |
| `GET` | `/api/masters/outcomes` | Authenticated | List call outcomes |
| `POST` | `/api/masters/outcomes` | `can_manage_masters` | Create/update call outcome (`409` if referenced flags/code altered) |
| `PUT` | `/api/masters/outcomes/{outcome}` | `can_manage_masters` | Update call outcome (`409` if referenced flags/code altered) |
| `POST` | `/api/masters/outcomes/{outcome}/toggle-active` | `can_manage_masters` | Toggle call outcome active status |
| `DELETE` | `/api/masters/outcomes/{outcome}` | `can_manage_masters` | Delete unreferenced outcome (`409` if referenced in `call_logs`) |

---

## 3. Candidates, Bulk Import & Assignment

| Method | URL | Capability / Policy | Purpose |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/candidates` | `CandidatePolicy::viewAny` | Paginated listing (`?q=&designation=&stage=&status=&missing_mobile=&ordering=&page=&page_size=`) |
| `POST` | `/api/candidates` | `CandidatePolicy::create` | Create candidate; requires `+` E.164 or explicit `country_code` (never assumes `+91`); enforces `active_mobile_key` uniqueness |
| `GET` | `/api/candidates/{candidate}` | `CandidatePolicy::view` | Candidate detail with `stage_history`, `calls`, `interviews` |
| `PUT` | `/api/candidates/{candidate}` | `CandidatePolicy::update` | Update candidate & record stage history if stage changes |
| `POST` | `/api/candidates/{candidate}/stage` | `CandidatePolicy::update` | Transition stage with mandatory `cause` |
| `POST` | `/api/candidates/{candidate}/deactivate` | `CandidatePolicy::update` | Deactivate candidate with `reason` |
| `POST` | `/api/candidates/{candidate}/activate` | `CandidatePolicy::update` | Reactivate candidate if mobile is not already active |
| `POST` | `/api/candidates/{candidate}/merge` | `CandidatePolicy::update` | Merge duplicate `source` into active `target` |
| `POST` | `/api/candidates/import/dry-run` | `can_import_candidates` | Preview import with loose designation matching & `DUPLICATE_INACTIVE` detection |
| `POST` | `/api/candidates/import/confirm` | `can_import_candidates` | Atomic batch commit (`409` if already committed) |
| `GET` | `/api/candidates/import/batches` | `can_import_candidates` | Recent import batches |
| `GET` | `/api/assignments` | `can_assign_candidates` | Unassigned pool, caller list, workload, and reassignment history |
| `POST` | `/api/assignments` | `can_assign_candidates` | Assign candidates (`individual`, `bulk`, `round_robin`) |
| `GET` | `/api/assignments/workload` | `can_assign_candidates` | Caller open/total workload metrics |

---

## 4. Call Queue, Interviews, Offers & Resumes

| Method | URL | Capability / Policy | Purpose |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/calls/queue` | `can_log_calls` or `can_view_all_candidates` | `CAL-6` ordered call queue (excludes missing-mobile & inactive) |
| `POST` | `/api/candidates/{candidate}/calls` | `can_log_calls` + `CandidatePolicy::logCall` | Append-only `call_logs` insert + stage transition |
| `GET` | `/api/candidates/{candidate}/valid-rounds` | `can_schedule_interviews` | Eligible rounds for candidate's designation |
| `GET` | `/api/interviews` | `can_schedule_interviews`, `can_submit_feedback`, or `can_view_all_candidates` | List interviews (panel-scoped when `INT-8` applies) |
| `GET` | `/api/interviews/meta` | `can_schedule_interviews` | Eligible panel members |
| `POST` | `/api/interviews/check-clash` | `can_schedule_interviews` | Non-blocking ±60 min panel clash check |
| `POST` | `/api/interviews` | `can_schedule_interviews` | Schedule interview (`INT-1` round check) |
| `GET` | `/api/interviews/{interview}` | `InterviewPolicy::view` | Interview detail with criteria & feedbacks |
| `POST` | `/api/interviews/{interview}/reschedule` | `can_schedule_interviews` | Reschedule preserving original (`rescheduled_from_id`) |
| `POST` | `/api/interviews/{interview}/feedback` | `can_submit_feedback` + `InterviewPolicy::submitFeedback` | One-time scorecard (`PASS`/`HOLD`/`REJECT`, `409` resubmit, `403` CEO final lock) |
| `GET` | `/api/candidates/{candidate}/offer-eligibility` | `can_propose_offer` or `can_view_all_candidates` | `OFR-3` eligibility check |
| `GET` | `/api/offers` | `can_propose_offer`, `can_approve_offer`, or `can_view_all_candidates` | List offers |
| `POST` | `/api/offers` | `can_propose_offer` | Propose offer (supports versioned re-proposal after rejection) |
| `POST` | `/api/offers/{offer}/decision` | `can_approve_offer` | MD `Approved`/`Rejected` decision (`409` if already decided) |
| `GET` | `/api/resumes` | `can_upload_resume` or `can_view_all_candidates` | List resume versions |
| `POST` | `/api/resumes` | `can_upload_resume` + `ResumePolicy::upload` | Multipart upload (`pdf`/`docx`, max 10 MB) to private disk |
| `GET` | `/api/resumes/download/{resume}` | `can_upload_resume` or `can_view_all_candidates` + `ResumePolicy::download` | Authorized private file stream |

---

## 5. Users, Roles, Dashboard & Audit

| Method | URL | Capability | Purpose |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/users` | `can_manage_users` | List/search/filter users, roles, and `capability_groups` |
| `POST` | `/api/users` | `can_manage_users` | Create user (`force_password_change = true`, audited) |
| `GET` | `/api/users/{user}` | `can_manage_users` | View user detail |
| `PUT` | `/api/users/{user}` | `can_manage_users` | Update user / role (self/last-admin protected, audited) |
| `POST` | `/api/users/{user}/toggle-active` | `can_manage_users` | Activate/deactivate user (self/last-admin protected, revokes sessions, audited) |
| `POST` | `/api/users/{user}/reset-password` | `can_manage_users` | Reset password & force change on next login (audited) |
| `GET` | `/api/roles` | `can_manage_users` | List roles & capability groups |
| `PUT` | `/api/roles/{role}/capabilities` | `can_manage_users` | Update role capabilities (last-admin protected, audited) |
| `GET` | `/api/worklist` | Authenticated | Personal/role-scoped action tile counts |
| `GET` | `/api/dashboard` | `can_view_reports` | Date/designation/user-filtered recruitment statistics & charts |
| `GET` | `/api/dashboard/export` | `can_view_reports` | UTF-8 BOM CSV report export (audited) |
| `GET` | `/api/audit` | `can_manage_users` or `can_view_reports` | Paginated immutable audit log search/filter (sensitive fields redacted) |
| `GET` | `/api/audit/{audit}` | `can_manage_users` or `can_view_reports` | View single immutable audit log detail |
