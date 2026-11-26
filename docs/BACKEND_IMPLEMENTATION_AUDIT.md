# OG Hire — Backend Implementation Audit

**Date:** 26/11/2026  
**Audit Scope:** Existing Laravel 13 application (`C:\Users\Nuthan\Desktop\OG-Hire`) prior to backend Phase 1.

---

## 1. Environment & Dependency Inventory

| Component | Verified Value |
|---|---|
| **PHP** | `8.6.0` (NTS Visual C++ 2026 x64); `argon2i` and `argon2id` supported; `pdo_mysql`, `pdo_sqlite`, `mbstring`, `fileinfo`, `openssl`, `zip` enabled |
| **Laravel** | `laravel/framework ^13.17` (installed `13.44.1`), `laravel/tinker ^3.0` |
| **Testing** | `phpunit/phpunit ^12.5.12`, `@playwright/test ^1.65.1` (24/24 passing frontend tests) |
| **Database Config** | `.env.example` currently sets `DB_CONNECTION=sqlite`, `SESSION_DRIVER=database`. `mysql` CLI is not currently on `PATH` on this Windows machine; `pdo_mysql` is enabled for MySQL 8.x (`utf8mb4_unicode_ci`, `strict => true`). |
| **Routing (`bootstrap/app.php`)** | Currently registers `web.php` and `health: '/up'`. `routes/api.php` does not exist yet. |

---

## 2. Existing Migrations & Models

- `database/migrations/0001_01_01_000000_create_users_table.php`: default Laravel `users` (`id`, `name`, `email`, `password`), `password_reset_tokens`, `sessions`.
- `database/migrations/0001_01_01_000001_create_cache_table.php` & `0001_01_01_000002_create_jobs_table.php`.
- `app/Models/User.php`: default Laravel `Authenticatable` model (`name`, `email`, `password`). Needs extension for `username`, `role_id`, `is_active`, `force_password_change`, `failed_login_attempts`, `locked_until`, and `USR_` prefixed ID or mapping.

---

## 3. Existing Frontend & Mock Architecture Audit

### 3.1 Frontend Modules (`app/Http/Controllers/Frontend/*` & `resources/views/*`)
All 13 frontend controllers render Blade views only:
- `AuthController` (`/login`, `/password/change`, `/logout-confirm`)
- `DashboardController` (`/dashboard`), `WorkController` (`/work`), `CallQueueController` (`/calls/queue`)
- `CandidateController` (`/candidates`, `/candidates/create`, `/candidates/{id}`, `/candidates/{id}/edit`, `/candidates/import`)
- `AssignmentController` (`/assignments`), `InterviewController` (`/interviews`, `/interviews/schedule`, `/interviews/{id}`)
- `OfferController` (`/offers`), `ResumeController` (`/resumes`), `UserController` (`/users`), `MasterController` (`/masters`), `AuditController` (`/audit`)

### 3.2 Mock Service & API Client Isolation
- `public/js/common/ajax.js`: Single jQuery `$.ajax` wrapper sending `withCredentials: true` and `X-CSRF-TOKEN` on non-GET requests; handles `401` and `403`.
- `public/js/services/api-client.js`: Single facade (`window.OGHireServices`) switching between `OGHireMockServices` (`OG_HIRE_MOCK=true`) and `OGHire.ajax` (`OG_HIRE_MOCK=false`) with zero silent fallback.
- `public/js/common/capabilities.js`: UI presentation-only visibility for the 12 capabilities and 5 mock personas.

---

## 4. Identified Gaps & Alignment Items for Backend Implementation

1. **Same-Origin Session + CSRF on `/api/*`:** Laravel 13 `bootstrap/app.php` does not yet configure `/api` routes; `/api/*` must explicitly include session + CSRF middleware so Blade and `/api/*` share the same database session.
2. **Verdict Enum Alignment (`INT-5` / §6.3):** Frontend mock currently uses `'Cleared' | 'Hold' | 'Rejected'` labels; owner-approved backend verdict enum is **`PASS` | `HOLD` | `REJECT`**. Phase 15 integration will align API payloads and UI display labels cleanly.
3. **Resume Max File Size (§6.2):** Frontend mock currently checks `5120 KB` (5 MB); owner-approved backend limit is **10 MB** (`10240 KB`), configurable.
4. **Phone Normalization (§6.4):** Frontend currently validates 10-digit Indian mobile; backend will introduce a single centralized `PhoneNormalizationService` storing both `mobile_raw` and `mobile_normalized` (without silently guessing missing country codes).
5. **Offer Re-Proposal (§6.5):** Rejected offers must be retained permanently; HR can submit a new proposal linked to `previous_offer_id` with full eligibility re-validation.
6. **Excel Import (`.xlsx`/`.xls`):** Frontend uses `FileReader` for `.csv` and mock rows for `.xlsx`/`.xls`. Backend will support real CSV import and evaluate whether `phpoffice/phpspreadsheet` (or `openspout/openspout`) should be approved for Excel parsing.
