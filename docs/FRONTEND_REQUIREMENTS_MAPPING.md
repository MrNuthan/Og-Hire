# OG Hire — Frontend Requirements Mapping

| Requirement ID | Module | Screen / Component | Phase | Status (Frontend Mock Mode) | Notes |
|---|---|---|---|---|---|
| `AUTH-1` to `AUTH-6` | Authentication | Login, Lockout, Session Expired, Forced Password Change, Logout | Phase 2 | Implemented (Mock) | No self-registration (`AUTH-6`). Real Argon2 + DB sessions pending backend. |
| `USR-1` to `USR-3` | User Management | Users List, Create/Edit, Password Reset, Deactivate Warning | Phase 6 | Implemented (Mock) | Deactivate only (`USR-1`); `USR-3` assigned-candidate warning modal. |
| `CND-1` to `CND-7` | Candidates & Import/Export | Candidate List/Detail, Create/Edit, Import Dry-Run, CSV Export | Phase 2–3 | Implemented (Mock) | Kannada/Tamil UTF-8 verified; duplicates marked inactive, never deleted. |
| `ASG-1` to `ASG-6` | Assignment | Unassigned Pool, Bulk & Round-Robin, Workload, Reassignment History | Phase 3 | Implemented (Mock) | Verified 50-across-3-callers round-robin scenario. |
| `CAL-1` to `CAL-6` | Call Queue & Logging | Call Queue, Candidate Call Form, Append-Only Timeline | Phase 2 | Implemented (Mock) | Strict `CAL-6` ordering + `CAL-5` callback date validation. |
| `INT-1` to `INT-8` | Interviews | Interview List, Schedule/Reschedule, Clash Warning, Scorecard, CEO Round | Phase 2 & 4 | Implemented (Mock) | One-time feedback lock (`INT-6`), CEO final round (`INT-4`), reschedule lineage (`INT-7`). |
| `OFR-1` to `OFR-4` | Offers | Offer Detail, CTC Proposal, MD Approve/Reject, Blocking Reason | Phase 5 | Implemented (Mock) | Indian currency `₹` grouping; `OFR-3` blocking reasons enforced. |
| `RES-1` to `RES-4` | Resumes | Upload UI, Version History, Authorized Download Flow | Phase 5 | Implemented (Mock) | Real outside-webroot storage & MIME validation pending backend. |
| `RPT-1` to `RPT-6` | Dashboard & Lists | KPI Cards, SVG Chart, Funnel, 16-Designation Breakdown, CSV Export | Phase 2 & 6 | Implemented (Mock) | Presets (7/30/90/365) + custom range + CSV report export. |
| `AUD-1` to `AUD-4` | Audit Log | Read-Only Audit Table & Filters | Phase 6 | Implemented (Mock) | Immutable UI + `[REDACTED]` sensitive fields (`AUD-3`). |
| Capability UI | Cross-cutting | `capabilities.js` + `data-cap` / `data-cap-any` + `<x-access-denied>` | Phase 1–6 | Implemented (Mock) | 5 roles & 12 capability flags; server-side enforcement pending backend. |
