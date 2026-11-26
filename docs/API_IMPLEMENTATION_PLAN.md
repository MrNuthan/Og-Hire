# OG Hire — API Implementation Plan (`/api`)

**Transport:** Same-origin HTTPS/HTTP (`http://127.0.0.1:8000/api`) using Laravel database session cookies + `X-CSRF-TOKEN` on all state-changing requests.  
**Conventions:** Pagination `{count, page, page_size, num_pages, results}`; Sorting `?ordering=name` / `?ordering=-name`; Timestamps stored UTC and serialized ISO-8601 (`+05:30` IST offset where appropriate); Errors `401`, `403`, `404`, `409`, `422`, `423`/`429`, `500`.

## Endpoint Plan by Backend Phase

| Phase | Endpoints | Auth / Capability |
|---|---|---|
| **Auth (Phase 2)** | `POST /api/auth/login`, `POST /api/auth/logout`, `POST /api/auth/password-change`, `GET /api/me` | Public (`login`) / Authenticated (`logout`, `password-change`, `me`) |
| **Masters (Phase 3)** | `GET /api/masters`, `PUT /api/masters/designations/{id}`, `POST /api/masters/outcomes`, `PUT /api/masters/designations/{id}/rounds`, `PUT /api/masters/designations/{id}/criteria` | Authenticated (`GET /api/masters`) / `can_manage_masters` |
| **Candidates (Phase 4)** | `GET /api/candidates`, `POST /api/candidates`, `GET /api/candidates/{id}`, `PUT /api/candidates/{id}`, `POST /api/candidates/{id}/deactivate`, `GET /api/candidates/export` | `can_view_all_candidates` or assigned caller |
| **Import (Phase 5)** | `POST /api/candidates/import/dry-run`, `POST /api/candidates/import/confirm`, `GET /api/candidates/import/batches` | `can_import_candidates` |
| **Assignment (Phase 6)** | `GET /api/assignments`, `POST /api/assignments`, `GET /api/assignments/workload` | `can_assign_candidates` |
| **Calls (Phase 7)** | `GET /api/calls/queue`, `POST /api/candidates/{id}/calls` | `can_log_calls` (+ assignment check) |
| **Interviews (Phase 8)** | `GET /api/interviews`, `GET /api/interviews/meta`, `GET /api/candidates/{id}/valid-rounds`, `POST /api/interviews/check-clash`, `POST /api/interviews`, `GET /api/interviews/{id}`, `POST /api/interviews/{id}/reschedule`, `POST /api/interviews/{id}/feedback` | `can_schedule_interviews` / `can_submit_feedback` / panel scoping (`INT-8`) |
| **Offers (Phase 9)** | `GET /api/offers`, `GET /api/candidates/{id}/offer-eligibility`, `POST /api/offers`, `POST /api/offers/{id}/decision` | `can_propose_offer` / `can_approve_offer` |
| **Resumes (Phase 10)** | `GET /api/resumes`, `POST /api/resumes`, `GET /api/resumes/download/{id}` | `can_upload_resume` / candidate access policy |
| **Users (Phase 11)** | `GET /api/users`, `POST /api/users`, `PUT /api/users/{id}`, `POST /api/users/{id}/toggle-active`, `POST /api/users/{id}/reset-password`, `GET /api/roles` | `can_manage_users` |
| **Dashboard & Worklist (Phase 12)** | `GET /api/worklist`, `GET /api/dashboard`, `GET /api/dashboard/export` | Authenticated (`worklist`) / `can_view_reports` (`dashboard`) |
| **Audit (Phase 13)** | `GET /api/audit` | `can_manage_users` or `can_view_reports` |
