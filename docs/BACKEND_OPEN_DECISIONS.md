# OG Hire — Backend Open Decisions & Recommendations

All five core owner decisions (§6.1–§6.5: 5-attempt/15-minute lockout, 10 MB PDF/DOCX resume upload, 1–5 + `PASS`/`HOLD`/`REJECT` scorecard, centralized phone normalization, and rejected offer re-proposal) are locked in. The following implementation details require confirmation before or during their respective phases:

1. **Login Lockout Tracking Scope (§6.1 Recommendation):**
   - *Recommendation:* Track the **5-attempt / 15-minute lockout per user account** (`users.failed_login_attempts`, `users.locked_until`) as the primary enforcement, **plus** a secondary IP-based rate limiter (e.g., 20 attempts/minute per IP via Laravel `RateLimiter`) so a brute-force attacker cannot enumerate usernames while legitimate office users sharing one NAT IP are not locked out when one colleague mistypes their password.
2. **Phone Normalization & Missing Country Code Policy (§6.4):**
   - *Rule:* Do not silently assume `+91` or any default country code for missing values.
   - *Policy:* E.164 numbers with `+` or `00` prefix are normalized to `+<country_code><digits>`. Bare local numbers lacking a country code are **never** silently prefixed with `+91`; `PhoneNormalizationService` requires an explicit country-code parameter/field from the user or import batch, and otherwise flags the number as `MISSING_COUNTRY_CODE` (validation error on create/edit, or row-level error/unqualified flag during import).
3. **Local MySQL 8.x Connection Verification:**
   - Tested `php artisan db:monitor --databases=mysql`: MySQL is reachable at `127.0.0.1:3306`, but `.env` on disk currently still holds `DB_CONNECTION=sqlite` / `Database: laravel` / empty `DB_PASSWORD`, resulting in `SQLSTATE[HY000] [1045] Access denied for user 'root'@'localhost' (using password: NO)`. Save `DB_CONNECTION=mysql`, `DB_DATABASE=og_hire`, and your local `DB_PASSWORD` in `.env` before running Phase 1 migrations.
4. **Excel Import Package (§11):**
   - CSV import uses native PHP (`fgetcsv`). Confirm whether to install `openspout/openspout` or `phpoffice/phpspreadsheet` for `.xlsx`/`.xls` parsing in Phase 5.
5. **Designation Criteria & Rounds Seed Data (§7.6):**
   - Exact 16 designations are confirmed in `REQUIREMENTS.md` §4.1. Per-designation criteria weights and round names will be seeded only for confirmed data (without inventing unapproved criteria).
