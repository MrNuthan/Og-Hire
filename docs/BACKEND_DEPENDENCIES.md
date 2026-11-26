# OG Hire — Backend Dependencies

This document tracks backend endpoints and operations required for Phase 2 backend integration, distinguishing **Confirmed** requirements (from `REQUIREMENTS.md`) from **Proposed** frontend integration details.

| Operation | Route (Confirmed / Proposed) | Method | Required Capability | Validation / Business Rules | Status |
|---|---|---|---|---|---|
| Current user & capabilities | `/api/me` *(Confirmed: `/api/me/`)* | `GET` | Authenticated | Returns user identity + 12 capability flags | Confirmed |
| Master data | `/api/masters` *(Confirmed: `/api/masters/`)* | `GET` | Authenticated | 16 designations, criteria, rounds, outcomes | Confirmed |
| Worklist badge counts | `/api/worklist` *(Confirmed: `/api/worklist/`)* | `GET` | Authenticated | Role/capability scoped counts | Confirmed |
| Dashboard metrics | `/api/dashboard?from=&to=` *(Confirmed)* | `GET` | `can_view_reports` | Previous-period delta, daily calls, funnel, designations | Confirmed |
| Candidate list | `/api/candidates` *(Confirmed)* | `GET` | `can_view_all_candidates` or assigned | Search, filters, sorting, pagination | Confirmed |
| Candidate detail | `/api/candidates/{id}` *(Confirmed)* | `GET` | `can_view_all_candidates` or assigned | Includes call logs & interviews | Confirmed |
| Log call (append-only) | `/api/candidates/{id}/calls` *(Confirmed)* | `POST` | `can_log_calls` | Callback requires `next_call_date`; outcome flags drive stage | Confirmed |
| Ordered call queue | `/api/calls/queue?mine=1` *(Confirmed)* | `GET` | `can_log_calls` | Overdue callbacks → Never called → Oldest contacted; excludes missing mobile | Confirmed |
| Import dry-run & commit | `/api/candidates/import` *(Proposed)* | `POST` | `can_import_candidates` | Dry-run preview first; loose designation match; deactivate duplicates | Confirmed rule / Proposed route |
| Candidate assignment | `/api/assignments` *(Proposed)* | `POST` | `can_assign_candidates` | Individual, bulk, round-robin; logs reassignment history | Confirmed rule / Proposed route |
| Interviews & feedback | `/api/interviews`, `/api/interviews/{id}/feedback` *(Confirmed)* | `GET` / `POST` | `can_schedule_interviews` / `can_submit_feedback` | Clash warning (non-blocking); 1 feedback per panel member; CEO round | Confirmed |
| Offers & MD approval | `/api/offers`, `/api/offers/{id}/decision` *(Proposed)* | `POST` | `can_propose_offer` / `can_approve_offer` | Blocked until deciding round + required CEO round cleared | Confirmed rule / Proposed route |
| Resume upload & download | `/api/resumes` *(Proposed)* | `POST` / `GET` | `can_upload_resume` / candidate access | Stored outside web root; authenticated download only | Confirmed rule / Proposed route |
| Users & Audit log | `/api/users`, `/api/audit` *(Proposed)* | `GET` / `POST` | `can_manage_users` | Deactivate only; redact password/PAN/Aadhaar/bank in audit | Confirmed rule / Proposed route |
