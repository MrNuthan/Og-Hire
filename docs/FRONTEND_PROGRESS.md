# OG Hire — Frontend Progress

**Last Updated:** 26/11/2026  
**Current Phase:** Phase 6 — Administration and Reporting (Completed; Frontend-First Phases 1–6 Complete)

## Completed Features (Phase 6)
- **User & Role Management (`UserController`, `users/index.blade.php`, `pages/users.js`):**
  - Create/Edit user modal with 1-role-per-user enforcement (`USR-2`) and live capability flag preview.
  - Password reset forcing change on next login (`AUTH-5`).
  - Deactivation only (`USR-1`, never delete) with assigned-candidate warning modal (`USR-3`) listing active candidates held before deactivation.
- **Master Data Management (`MasterController`, `masters/index.blade.php`, `pages/masters.js`):**
  - Exact 16 designations (`§4.1`) with `requires_ceo_final` and `interview_probe` editing.
  - Call outcomes (`§4.3`) with `connected`, `followup`, and `stage_action` behaviour flags.
- **Read-Only Audit Log (`AuditController`, `audit/index.blade.php`, `pages/audit.js`):**
  - Strictly read-only (`AUD-4`: zero edit/delete controls) with Object Type & search filters.
  - IST timestamps (`AUD-2`) and `[REDACTED]` sensitive fields (`AUD-3`: password, PAN, Aadhaar, bank account).
- **Extended Dashboard Reporting (`dashboard/index.blade.php`, `pages/dashboard.js`):**
  - Added UTF-8 CSV report export (`og-hire-dashboard-report.csv`) for the 16-designation analytics table.

## Completed Features (Phase 5)
- **Offers & MD Approval (`OfferController`, `offers/index.blade.php`, `pages/offers.js`):**
  - HR CTC proposal (`OFR-1`) with live Indian currency (`₹12,50,000`) grouping preview.
  - Eligibility & Blocking Reason enforcement (`OFR-3`): blocks offer proposal until deciding round and mandatory CEO Final Round are cleared, displaying the exact blocking reasons.
  - MD Approve/Reject actions (`OFR-2`, `OFR-4`) gated by `can_approve_offer`, retaining both approved and rejected offers with approver and IST timestamp.
- **Resume Management (`ResumeController`, `resumes/index.blade.php`, `pages/resumes.js`):**
  - PDF/DOCX upload interface with client-side extension & 5 MB size validation (`RES-1`, `RES-4`).
  - Multiple version retention (`v1`, `v2`, `v3`...) sorted newest-first with candidate filter.
  - Authorized controller download UI (`/resumes/download/{id}`) with explicit security note (`RES-2`, `RES-3`, no direct web-root URLs).

## Completed Features (Phase 4)
- **Interview Scheduling (`InterviewController@create`, `interviews/schedule.blade.php`, `pages/interview-schedule.js`):** Designation- and stage-valid round filtering (`INT-1`), free date & time scheduling (`INT-2`), live non-blocking Panel Clash Warning (`INT-3`), and automatic CEO panel assignment for CEO Final Rounds (`INT-4`).
- **Interview Detail, Rescheduling & Scorecards (`InterviewController@show`, `interviews/show.blade.php`, `pages/interview-detail.js`):**
  - Reschedule modal preserving original record (`status = Rescheduled`) and linking parent/child records (`INT-7`).
  - Designation-specific criteria scorecard + Overall Verdict + Notes (`INT-5`).
  - Mandatory CEO Final Round scoring rule (`INT-4`: only CEO can score CEO Final Round).
  - One-time feedback submission lock per panel member (`INT-6`: resubmission blocked).
- **Interview List (`interviews/index.blade.php`, `pages/interviews.js`):** Added Schedule Interview action, clickable interview detail links, `Deciding` & `CEO Final` badges, `Rescheduled` status badge, and `INT-8` panel-only visibility.

## Completed Features (Phase 3)
- **Candidate Create & Edit (`CandidateController`, `candidates/form.blade.php`, `pages/candidate-form.js`):** Create/Edit forms supporting English/Kannada/Tamil UTF-8 names, 16 designations, 10-digit Indian mobile validation, duplicate active mobile rejection (`CND-1`), and missing-mobile flagging (`CND-5`).
- **Filtered CSV Export (`pages/candidates.js`):** UTF-8 BOM CSV export of the current filtered/sorted candidate list (`CND-7`).
- **Import Dry-Run & Duplicate Handling (`candidates/import.blade.php`, `pages/import.js`):** CSV/Excel selection + sample batch, dry-run preview (`CREATE`, `UPDATE`, `DUPLICATE_INACTIVE`, `SKIP`, `Missing Mobile`), loose designation matching (`BDE RealEstate Sales` → `BDERealEstateSales`), duplicate preservation as inactive (`inactive_reason` + `merged_into`), and explicit mock-mode labeling.
- **Assignment, Bulk, Round-Robin & Workload (`AssignmentController`, `assignments/index.blade.php`, `pages/assignments.js`):** Unassigned pool with designation counts & filter chips, individual/bulk assignment, round-robin distribution across multiple callers (tested with 50 unassigned candidates across 3 callers in one action), live caller workload table, and reassignment history (`ASG-1`..`ASG-6`).
- **Session-Scoped Mock Persistence (`mock-data.js`, `mock-services.js`):** Mock mutations persist across page navigations via `sessionStorage` without touching any database.

## Completed Features (Phase 2)
- **Authentication UI (`AuthController`, `auth/*`, `pages/auth.js`):** Login with password visibility toggle, invalid credentials, lockout feedback, `?expired=1` session expiry banner, forced password change (`/password/change`), and logout confirmation (`/logout-confirm`). No public registration.
- **Dashboard (`DashboardController`, `dashboard/index`, `pages/dashboard.js`):** Date presets (7/30/90/365 days) + custom range, 6 KPI cards with period deltas, inline SVG calls-per-day chart, pipeline funnel, 16-designation breakdown, and `can_view_reports` capability gate.
- **Your Work (`WorkController`, `work/index`, `pages/work.js`):** Clickable worklist tiles navigating directly to filtered queues/screens (`calls/queue`, `calls/queue?filter=due`, `calls/queue?mine=1`, `assignments`, `candidates?missing_mobile=1`, `interviews?unsent=1`).
- **Call Queue (`CallQueueController`, `calls/queue`, `pages/call-queue.js`):** Strict `CAL-6` priority ordering (overdue callbacks → never called → oldest contacted), missing-mobile exclusion notice, and `can_view_all_candidates` My/Everyone toggle.
- **Candidate List & Detail (`CandidateController`, `candidates/index`, `candidates/show`, `pages/candidates.js`, `pages/candidate-detail.js`):** Search, 16-designation filter, stage filter, inactive/merged-duplicate filter, missing-mobile filter, sortable columns, pagination, Kannada/Tamil UTF-8 rendering, designation probe, and append-only Call Logging (`CAL-1`..`CAL-5`).
- **Interview List (`InterviewController`, `interviews/index`, `pages/interviews.js`):** Upcoming & Completed interviews, My/All toggle (`INT-8`), deciding-round badge, IST timestamps, and manual invite status indicator.

## Completed Features (Phase 1)
- Inspected empty workspace (`C:\Users\Nuthan\Desktop\OG-Hire`) and verified PHP `8.6.0` + Composer `2.11.3`.
- Initialized Laravel `v13.11.0` (`laravel/framework v13.44.1`) directly in the project root.
- Preserved unmodified `REQUIREMENTS.md` and `OG Hire Frontend Kit.html` in `docs/reference/`.
- Configured `config/oghire.php` with single mock-mode toggle (`OG_HIRE_MOCK=true`), `Asia/Kolkata` display timezone, `DD/MM/YYYY` date format, and `₹` currency symbol.
- Downloaded jQuery `3.7.1` locally to `public/vendor/jquery/jquery-3.7.1.min.js`.
- Created centralized CSS files (`public/css/tokens.css`, `layout.css`, `components.css`, `responsive.css`, `app.css`) preserving all prototype light/dark tokens and mobile-first drawer layout down to `400px`.
- Created centralized JS utilities (`format.js`, `toast.js`, `validation.js`, `capabilities.js`, `ajax.js`), isolated mock fixtures (`mock-data.js`, `mock-services.js`), service facade (`api-client.js`), and shell script (`app.js`).
- Built Blade layouts (`layouts/app.blade.php`, `layouts/guest.blade.php`), partials (`topbar.blade.php`, `sidebar.blade.php`), and 13 reusable Blade components under `resources/views/components/`.
- Registered named routes in `routes/web.php` and created `ShellController` + `foundation/index.blade.php` + module placeholders.
- Created `README.md`, `docs/FRONTEND_IMPLEMENTATION_PLAN.md`, `docs/FRONTEND_REQUIREMENTS_MAPPING.md`, and `docs/BACKEND_DEPENDENCIES.md`.

## Current Work
- **Frontend Completion Audit Complete:** `docs/FRONTEND_COMPLETION_AUDIT.md` generated; static isolation checks (`$.ajax` isolated to `ajax.js`, 0 inline Blade handlers) and **22/22 Playwright regression tests** passed (`25.1s`). Ready for backend implementation phase.

## Pending Work
- Real Laravel backend integration (database schema, migrations, Eloquent models, Argon2 auth, server-side authorization, outside-webroot file storage, and immutable DB audit persistence).
- Phase 4: Interview Scheduling, Rescheduling, Clash Warnings, Scorecards, CEO Round.
- Phase 5: Offers & MD Approval, Resume Upload & Authorized Download Flow.
- Phase 6: User Management, Master Data, Read-Only Audit Log.
- Phase 7: Full responsive & acceptance scenario verification.

## Known Issues / Blocked Items
- Real backend persistence, authentication, and file storage are **BLOCKED** until Phase 2 backend integration (expected in frontend-first phase).

## Testing Status
- **Phase 1 Final Verification (Passed — Exit Code 0):**
  - `php artisan --version`: `Laravel Framework 13.44.1`.
  - `php artisan route:list`: Confirmed all 17 routes registered (`/` + 13 OG Hire module routes + `up` + 2 storage routes).
  - `php artisan view:cache` & `php artisan view:clear`: All Blade layouts, partials, components, and views compiled and cleared cleanly.
  - HTTP Checks (`php artisan serve` on `127.0.0.1:8099`): `/` (`200`, 13,494 bytes), `/dashboard` (`200`, 7,591 bytes), and all 15 CSS/JS/jQuery assets returned `200`.
  - Earlier `task-89` exit code 1 explanation: `Invoke-WebRequest` to `127.0.0.1:8099` ran inside the default sandbox where loopback network requests are blocked; re-running with `BypassSandbox: true` succeeded with HTTP `200`.
  - Confirmed mock services (`me`, `masters`, `worklist`) work independently with no database connection required.
- **Phase 2 Playwright Browser QA (Passed — 8/8 test groups, 0 failures, 16.7s):**
  - **Tooling:** `@playwright/test` + Playwright Chromium (`159.0.8154.6`) against `http://127.0.0.1:8099`.
  - **Issue Discovered & Fixed:** `resources/views/layouts/guest.blade.php` was missing `capabilities.js`, `mock-data.js`, `mock-services.js`, and `api-client.js`, causing `OGHireServices.login` to fail on `/login`. Fixed and verified.
  - **Passed Test Groups:**
    1. Foundation shell, jQuery (`window.jQuery`), centralized toast, and Escape-closable modal (`/`).
    2. Auth (`/login`, `/login?expired=1`, `/password/change`): session-expired banner, empty validation, password visibility toggle, `locked` lockout feedback, `reset` forced password change redirect & mismatch validation, `deepa` redirect to `/work`.
    3. Dashboard (`/dashboard`): 6 KPI cards, inline SVG chart, 6-stage funnel, 16-designation breakdown, `7`/`90` presets, invalid/valid custom date range, and `recruiter` `can_view_reports` access-denied gate.
    4. Your Work (`/work`): 6 clickable tiles and filtered navigation to `/candidates?missing_mobile=1`.
    5. Call Queue (`/calls/queue`): `CAL-6` strict ordering (overdue callbacks `24/11/2026` & `25/11/2026` → never called → oldest contacted), missing-mobile exclusion notice, and `Only mine` / `Show everyone` toggle.
    6. Candidates & Call Logging (`/candidates`, `/candidates/CND_01`): Kannada (`ಅನಿತಾ ರಾವ್`) and Tamil (`அருண் குமார்`) UTF-8 rendering, pagination, sorting, search, inactive/merged (`Inactive → CND_01`) filter, designation probe, `CALLBACK` missing-date validation block, and append-only call log submission.
    7. Interviews (`/interviews`): upcoming (2) and completed (1) lists, `Only mine` / `All interviews` toggle, and `panel` persona scoping.
    8. Responsive & Console/Network: `0` page errors, `0` console errors, `0` failed local requests, `scrollWidth <= innerWidth` across `/dashboard`, `/calls/queue`, `/candidates`, `/candidates/CND_01`, and `/interviews` at `1920px`, `1366px`, `1024px`, `768px`, `520px`, and `400px`, plus mobile `.appbar`/drawer open & close at `400px`.
  - **Failed Tests:** `0` after fix.
  - **Captured Screenshots (`tests/playwright/screenshots/`):** `dashboard-1920px.png`, `dashboard-1366px.png`, `dashboard-1024px.png`, `dashboard-768px.png`, `dashboard-520px.png`, `dashboard-400px.png`, `queue-400px.png`, `candidates-400px.png`, `candidate-detail-400px.png`, `interviews-400px.png`.
- **Phase 3 Playwright Regression & QA (Passed — 12/12 test groups, 0 failures, 17.7s):**
  - **Issue Discovered & Fixed:** In-memory mock mutations (e.g., creating a candidate on `/candidates/create`) were lost on full-page redirect to `/candidates/{id}`. Added session-scoped `sessionStorage` persistence (`OGHireMockPersist`) in `mock-data.js` and `mock-services.js`.
  - **Passed Phase 3 Tests:** Candidate Create/Edit + duplicate mobile check + Filtered CSV Export (`Test 9`), Import Dry-Run Preview + loose designation match + `DUPLICATE_INACTIVE` handling + `can_import_candidates` gate (`Test 10`), Unassigned Pool + 50-across-3-Callers Round-Robin + Workload + Reassignment History (`Test 11`), and `1920px`/`400px` zero-overflow responsive checks (`Test 12`), alongside all 8 Phase 2 regression tests.
  - **Captured Phase 3 Screenshots (`tests/playwright/screenshots/`):** `candidate-create-1920px.png`, `candidate-create-400px.png`, `candidate-import-1920px.png`, `candidate-import-400px.png`, `assignments-1920px.png`, `assignments-400px.png`.
- **Phase 4 Playwright Regression & QA (Passed — 15/15 test groups, 0 failures, 17.7s):**
  - **Issue Discovered & Fixed:** `#itv-ceo-note` was nested inside `#itv-scorecard-card` (`data-cap="can_submit_feedback"`), hiding the CEO-only notice from HR viewers. Moved `#itv-ceo-note` outside the scorecard card so all viewers see it.
  - **Passed Phase 4 Tests:** Schedule Interview with valid designation rounds, non-blocking panel clash warning, and CEO Final Round scoring (`Test 13`), Panel Scorecard one-time lock (`INT-6`) & Reschedule lineage (`INT-7`) (`Test 14`), and `1920px`/`400px` zero-overflow responsive checks (`Test 15`), alongside all 12 Phase 2 & Phase 3 regression tests.
  - **Captured Phase 4 Screenshots (`tests/playwright/screenshots/`):** `interview-schedule-1920px.png`, `interview-schedule-400px.png`, `interview-detail-1920px.png`, `interview-detail-400px.png`.
- **Phase 5 Playwright Regression & QA (Passed — 18/18 test groups, 0 failures, 19.7s):**
  - **Issues Discovered & Fixed:** Added `min-width: 0` on `.cols > *, .cols-even > *` in `public/css/layout.css` to eliminate 400px horizontal overflow on `/offers`; updated resume version history sort to newest-first (`uploaded_at` desc); updated Phase 2 Test 7 completed interview count to match the 3 seeded completed interviews (`ITV_03`, `ITV_04`, `ITV_05`).
  - **Passed Phase 5 Tests:** Offer blocking reasons (`OFR-3`), HR CTC proposal (`OFR-1`), and MD Approve/Reject (`OFR-2`, `OFR-4`) (`Test 16`), Resume PDF/DOCX validation, version history (`v1→v3`), and authorized download UI (`Test 17`), and `1920px`/`400px` zero-overflow responsive checks (`Test 18`), alongside all 15 Phase 2–4 regression tests.
  - **Captured Phase 5 Screenshots (`tests/playwright/screenshots/`):** `offers-1920px.png`, `offers-400px.png`, `resumes-1920px.png`, `resumes-400px.png`.
- **Phase 6 Playwright Regression & QA (Passed — 22/22 test groups, 0 failures, 20.2s):**
  - **Issue Discovered & Fixed:** Clicking `#btn-dash-export` immediately on `/dashboard` before the `120ms` async mock fetch completed returned early; added a loading toast guard in `pages/dashboard.js` and waited for the 16-row table in Test 21.
  - **Passed Phase 6 Tests:** User Management (`can_manage_users` gate, create user, `USR-3` deactivation warning) (`Test 19`), Master Data (16 designations, edit `requires_ceo_final`/probe, add call outcome) (`Test 20`), Read-Only Audit Log (`[REDACTED]` check, 0 edit/delete controls, filters) & Dashboard Report CSV Export (`Test 21`), and `1920px`/`400px` zero-overflow responsive checks (`Test 22`), alongside all 18 Phase 2–5 regression tests.
  - **Captured Phase 6 Screenshots (`tests/playwright/screenshots/`):** `users-1920px.png`, `users-400px.png`, `masters-1920px.png`, `masters-400px.png`, `audit-1920px.png`, `audit-400px.png`.
- **Enterprise Login Redesign QA (Passed — 24/24 total regression tests, 0 failures, 26.8s):**
  - Redesigned `/login` (`resources/views/auth/login.blade.php`, `public/css/pages/login.css`, `resources/views/layouts/guest.blade.php`) into a corporate split-screen layout with navy brand panel, `440px` form card, integrated password toggle, keyboard navigation, `OG_HIRE_MOCK`-gated demo box, and removal of dev shell navigation link.
  - Verified `24/24` Playwright tests (`Tests 1–24`), `0` console/network errors, `420–460px` card width on desktop, and zero horizontal overflow at `1920px`, `1366px`, `1024px`, `768px`, `520px`, and `400px`.
  - **Captured Login Screenshots (`tests/playwright/screenshots/`):** `login-1920px.png`, `login-1366px.png`, `login-400px.png`.
