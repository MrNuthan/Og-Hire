# OG Hire — Frontend Implementation Plan

## Architecture

- **Server-Rendered Shell:** Laravel Blade templates (`layouts/app.blade.php`, `layouts/guest.blade.php`) with reusable partials (`topbar`, `sidebar`) and 13 Blade components under `resources/views/components/`.
- **Styling:** Centralized CSS tokens (`public/css/tokens.css`) supporting light & dark themes, 252px desktop sidebar + mobile drawer (`layout.css`), component primitives (`components.css`), and responsive breakpoints down to `400px` (`responsive.css`).
- **JavaScript & Mock Isolation:** jQuery 3.7.1 + modular utilities (`format.js`, `toast.js`, `validation.js`, `capabilities.js`, `ajax.js`), isolated mock fixtures (`mock-data.js`, `mock-services.js`), and a single service facade (`api-client.js`).

## Phases

1. **Phase 1 — Laravel Foundation (Current):** Laravel initialization, reference preservation, Blade layouts/partials/components, CSS tokens & responsive layout, JS utilities & mock service layer, capability visibility system, and documentation.
2. **Phase 2 — Core Screens:** Auth UI (login, lockout, session expired, forced password change, logout), Dashboard, Your Work, Call Queue (`CAL-6` ordering), Candidate List & Detail, Call Logging, Interview List.
3. **Phase 3 — Candidate Operations:** Candidate Create/Edit, CSV/Excel Import + Dry-Run Preview, Filtered CSV Export, Unassigned Pool, Individual/Bulk/Round-Robin Assignment (50 across 3 callers), Workload view.
4. **Phase 4 — Interview Management:** Schedule/Reschedule forms, Panel selection & clash warnings, Scorecards, CEO Final Round.
5. **Phase 5 — Offers & Resumes:** Offer CTC proposal (`₹`), MD Approve/Reject, Blocking reason display, Resume upload UI, Version history, Authorized download flow.
6. **Phase 6 — Administration & Reporting:** User Management (with deactivation warning), Master Data (exact 16 designations, criteria, rounds, outcomes), Read-only Audit Log (sensitive fields redacted).
7. **Phase 7 — Testing & Completion:** Responsive verification (`1920px` down to `400px`), capability & acceptance scenario verification in mock mode, final documentation update.
