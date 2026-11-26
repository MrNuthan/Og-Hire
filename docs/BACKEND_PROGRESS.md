# OG Hire — Backend Progress

**Last Updated:** 26/11/2026  
**Current Phase:** Phases 0–17 Complete — Ready for Release Review

## Completed
- **Phase 0 (Audit & Architecture):** Completed audit, architecture, database design, API plan, and open decisions.
- **Phase 1 (Database Architecture, Models & Seeders):**
  - 10 ordered migrations + `argon2id` hashing + 20 Eloquent models + 5 roles / 12 capabilities / 16 designations / 8 call outcomes seeders + `oghire:create-admin`.
  - Verified on MySQL `8.0.46` (`og_hire` schema + `og_hire_test` integration tests `3/3` passed, `26` assertions) and SQLite (`5/5` passed, `18` assertions).
- **Phase 2 (Authentication and Authorization):**
  - Configured `config/oghire.php` (`lockout_max_attempts=5`, `lockout_minutes=15`, `resume_max_size_kb=10240`).
  - Wired same-origin `/api` routes in `bootstrap/app.php` & `routes/api.php` with `EncryptCookies`, `StartSession`, `ValidateCsrfToken`, `SubstituteBindings`, and JSON `401` guest handling.
  - Implemented `AuthService`, `LoginRequest`, `ChangePasswordRequest`, `Api\AuthController` (`POST /api/auth/login`, `POST /api/auth/logout`, `POST /api/auth/password-change`, `GET /api/me`).
  - Implemented `EnsureCapability`, `EnsureAnyCapability`, `EnsurePasswordChanged`, and `EnsureUserIsActive` middleware (zero role-name branching; live `is_active` enforcement invalidates deactivated sessions).
  - Implemented `CandidatePolicy`, `InterviewPolicy`, `OfferPolicy`, `ResumePolicy`.
  - Verified `tests/Feature/Phase2AuthTest.php`: **12/12 passed (95 assertions)** on SQLite (`exit code 0`) and **12/12 passed (95 assertions)** on MySQL `og_hire_test` (`exit code 0`), including final security verification (concurrent `lockForUpdate` lockout, IP throttling `429`, CSRF `419`, session preservation on password change, `/api/me` field redaction, policy gates, immediate capability reflection, and inactive-user session invalidation).

- **Phase 3 (Master Data Management):**
  - Implemented `DesignationPolicy`, `CallOutcomePolicy`, `MasterDataService`, `Api\MasterDataController`, and 9 Master Data Form Requests under `app/Http/Requests/Masters/`.
  - Wired `/api/masters*` routes (read for authenticated users; mutations protected by `capability:can_manage_masters` + Policies) for designations, criteria, interview rounds, and call outcomes (with `409 Conflict` referenced-record protection against `call_logs`).
  - Integrated Blade & jQuery UI in `resources/views/masters/index.blade.php`, `public/js/pages/masters.js`, and `public/js/services/api-client.js`.
  - Verified `tests/Feature/Phase3MasterDataTest.php`: **5/5 passed (43 assertions)** on SQLite (`exit code 0`) and **5/5 passed (43 assertions)** on MySQL `og_hire_test` (`exit code 0`).

- **Phase 4 (Candidate Management):**
  - Implemented `PhoneNormalizationService` (E.164 normalization without silently assuming `+91`), `CandidateService`, `Api\CandidateController`, and 5 Form Requests under `app/Http/Requests/Candidates/`.
  - Implemented listing/search/filters/sorting/pagination, create/edit, detail view with stage history, `active_mobile_key` duplicate rejection, activate/deactivate, and candidate merge.
  - Integrated `candidates/form.blade.php` & `public/js/pages/candidate-form.js` with explicit country-code selection and added `stages` to `GET /api/masters`.
- **Phase 5 (Bulk Candidate Import):**
  - Implemented `CandidateImportService`, `DryRunImportRequest`, `ConfirmImportRequest`, and `Api\CandidateImportController` (`dry-run`, `confirm`, `batches`) under `can_import_candidates`.
  - Enforced loose designation matching, explicit country-code policy, duplicate preservation as `DUPLICATE_INACTIVE` with `merged_into_candidate_id`, missing-mobile flagging, and atomic batch commits with `409` double-commit protection.
  - Integrated `candidates/import.blade.php` & `public/js/pages/import.js`.
- **Phase 6 (Candidate Assignment):**
  - Implemented `AssignmentService`, `AssignCandidatesRequest`, and `Api\AssignmentController` (`/api/assignments`, `/api/assignments/workload`) under `can_assign_candidates`.
  - Implemented unassigned pool filtering, eligible caller workload metrics, individual/bulk/round-robin assignment, and `candidate_assignments` history.
  - Verified Batch 1 test suites (`Phase2AuthTest`, `Phase3MasterDataTest`, `Phase4To6CandidatesTest`): **21/21 passed (188 assertions)** on SQLite (`exit code 0`) and **21/21 passed (188 assertions)** on MySQL `og_hire_test` (`exit code 0`).

- **Phase 7 (Call Queue & Append-Only Call Logging):**
  - Implemented `CallTrackingService`, `StoreCallLogRequest`, and `Api\CallTrackingController` (`GET /api/calls/queue`, `POST /api/candidates/{candidate}/calls`).
  - Enforced `CAL-6` priority ordering (overdue callbacks -> never called -> oldest contacted), missing-mobile exclusion, mandatory `next_call_date` for callback/hold outcomes, append-only `call_logs` creation, automatic stage transitions + `candidate_stage_histories`, and `CandidatePolicy::logCall` scoping.

- **Phase 8 (Interview Management):**
  - Implemented `InterviewService`, 4 Form Requests under `app/Http/Requests/Interviews/`, and `Api\InterviewController` (`/api/interviews*`, `/api/candidates/{candidate}/valid-rounds`).
  - Enforced designation-specific round validation (`INT-1`), non-blocking panel clash detection, reschedule lineage preservation (`INT-7`), panel-only visibility & feedback scoping (`INT-8`), one-time scorecard submission (`409` on resubmit, `INT-6`), and CEO-final-round lock (`INT-4`).
  - Updated `resources/views/interviews/show.blade.php` & `public/js/pages/interview-detail.js` to align verdict options with `PASS` / `HOLD` / `REJECT`.

- **Phase 9 (Offer Management):**
  - Implemented `OfferService`, `ProposeOfferRequest`, `DecideOfferRequest`, and `Api\OfferController` (`/api/candidates/{candidate}/offer-eligibility`, `/api/offers`, `/api/offers/{offer}/decision`).
  - Enforced `OFR-3` eligibility (deciding round `PASS` + mandatory CEO final round `PASS` when `requires_ceo_final = true`), MD-only approval (`can_approve_offer`), `409` lock on decided offers, and versioned re-proposal (`previous_offer_id`, `proposal_version`) after rejection (§6.5).

- **Phase 10 (Resume Management):**
  - Implemented `ResumeStorageService`, `UploadResumeRequest`, and `Api\ResumeController` (`GET /api/resumes`, `POST /api/resumes`, `GET /api/resumes/download/{resume}`).
  - Enforced 10 MB PDF/DOCX validation (§6.2), UUID filenames on private `local` storage (`storage/app/private/resumes/...`), auto-incrementing candidate resume versions, and `ResumePolicy` authorization.
  - Integrated `public/js/pages/resumes.js` and `public/js/services/api-client.js` with `FormData` upload and authorized download.
  - Verified Batch 2 + Regression suites (`Phase2AuthTest` through `Phase10ResumesTest`): **27/27 passed (258 assertions)** on SQLite (`exit code 0`) and **27/27 passed (258 assertions)** on MySQL `og_hire_test` (`exit code 0`).

- **Phase 11 (User, Role & Capability Management):**
  - Implemented `AuditService` (with write-time sensitive field redaction), `UserManagementService`, `StoreUserRequest`, `UpdateUserRequest`, `UpdateRoleCapabilitiesRequest`, and `Api\UserManagementController` (`/api/users*`, `/api/roles`, `/api/roles/{role}/capabilities`).
  - Enforced self-deactivation block, last-active-administrator protection, immediate capability reflection, session revocation on deactivation/password reset, and `audit_logs` recording.

- **Phase 12 (Dashboard, Worklist & Reporting):**
  - Implemented `DashboardReportService` and `Api\DashboardController` (`GET /api/worklist`, `GET /api/dashboard`, `GET /api/dashboard/export`).
  - Computed independent non-duplicated aggregations for candidates, stages, designations, calls, today/overdue callbacks, interviews (`PASS`/`HOLD`/`REJECT`), offers, resumes, daily chart series, and user-wise activity with date-range, designation, and user filters, plus audited UTF-8 BOM CSV export.

- **Phase 13 (Audit Management):**
  - Implemented `Api\AuditController` (`GET /api/audit`, `GET /api/audit/{audit}`) under `capability.any:can_manage_users,can_view_reports`.
  - Supported search, `object_type` (module), `action`, `user_id` (actor), and `from`/`to` date-range filters with pagination, write-time + read-time redaction (`[REDACTED]`), and preserved `IsImmutable` + MySQL immutability triggers.
  - Verified full regression suite (`php artisan test`): **40 tests (37 passed, 3 MySQL-only skipped, 320 assertions)** on SQLite (`exit code 0`) and **40/40 passed (354 assertions)** on MySQL `og_hire_test` (`exit code 0`).

- **Phase 15 (Frontend & Backend Integration):**
  - Switched `config/oghire.php` `use_mock` default to `false`; updated `layouts/app.blade.php` to inject authenticated `window.OGHireConfig.user` (without sensitive fields) and conditionally load mock scripts only when `use_mock` is true.
  - Wired `public/js/pages/auth.js` & `api-client.js` for real `/api/auth/password-change` and `/api/auth/logout`, and protected authenticated Blade routes in `routes/web.php` with `auth` + `EnsureUserIsActive`.
- **Phase 16 (Security, Business Rule & Data Integrity Audit):**
  - Verified authentication, session regeneration, CSRF, inactive-user termination, lockout, IP throttling, policies, phone normalization, immutability triggers, redaction, transactions, and private file handling.
- **Phase 17 (Final QA, E2E Verification & Documentation):**
  - Created `docs/API_DOCUMENTATION.md` covering all Phases 1–16 endpoints.
  - Added `tests/Feature/Phase15To17EndToEndTest.php` verifying authenticated Blade rendering and the full 18-step recruitment lifecycle.
- **Post-Release Fixes (Admin Bootstrap & Sidebar Auth Display):**
  - Updated `app/Console/Commands/CreateAdminCommand.php` to support interactive prompts and `--username`/`--name`/`--password` options, `Hash::make()` (`argon2id`), role/capability validation, duplicate active-admin prevention, and transactional rollback; added `tests/Feature/CreateAdminCommandTest.php`.
  - Replaced the hardcoded `Sign in / Switch` link in `resources/views/partials/sidebar.blade.php` with an authenticated `#sidebar-account` section (initials avatar, username, name · role, and upward accessible dropdown with `Change Password` and `Sign Out`), backed by `window.OGHireConfig.user` in `resources/views/layouts/app.blade.php`, `window.OGHire.syncAuthUI` in `public/js/app.js`, 401 state clearing in `public/js/common/ajax.js`, and theme-aware styles in `public/css/layout.css`.
  - Added required **Initial Password** & **Confirm Password** fields (min 10 chars, visibility toggle, clear-on-submit) to Create User in `resources/views/users/index.blade.php`, `public/js/pages/users.js`, `public/js/common/validation.js`, and `public/css/components.css`; updated `StoreUserRequest` (`required|string|min:10|confirmed`), `UserManagementService::createUser` (`Hash::make`, `force_password_change = true`), and `EnsurePasswordChanged` + `routes/web.php` to redirect forced-change web users to `/password/change` while keeping Edit User & Reset Password separate.
  - Verified full regression suite after final edit: **61 tests (58 passed, 3 MySQL-only skipped, 567 assertions)** on SQLite (`exit code 0`) and **61/61 passed (601 assertions)** on MySQL `og_hire_test` (`exit code 0`).

## Release Readiness
- All Phases 0–17 are complete and verified:
  - SQLite (`php artisan test`): **42 tests (39 passed, 3 MySQL-only skipped, 410 assertions)**, `exit code 0`.
  - MySQL `og_hire_test` (`php artisan test`): **42/42 passed (444 assertions)**, `exit code 0`.
- **Phase 11 — User & Role Management:** User CRUD, activation/deactivation, password reset, and role management (`can_manage_users`).
