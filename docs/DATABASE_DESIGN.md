# OG Hire — Database Design (MySQL 8.x, InnoDB, utf8mb4)

## 1. Entity Relationship Diagram

```mermaid
erDiagram
    roles ||--o{ role_capabilities : has
    roles ||--o{ users : assigned_to
    users ||--o{ candidates : owns
    designations ||--o{ candidates : classifies
    designations ||--o{ designation_criteria : defines
    designations ||--o{ designation_rounds : defines
    candidates ||--o{ candidate_stage_histories : tracks
    candidates ||--o{ candidate_assignments : logs
    candidates ||--o{ call_logs : receives
    call_outcomes ||--o{ call_logs : categorizes
    candidates ||--o{ interviews : schedules
    designation_rounds ||--o{ interviews : uses
    interviews ||--o{ interview_panel_members : assigns
    interviews ||--o{ interview_feedback : collects
    interview_feedback ||--o{ feedback_scores : details
    candidates ||--o{ offers : receives
    candidates ||--o{ resumes : stores
    users ||--o{ audit_logs : performs
```

---

## 2. Core Tables & Constraints

### 2.1 Authentication & Administration
- **`roles`**: `id` (PK bigint), `name` (varchar 80, unique), `slug` (varchar 80, unique), `is_system` (bool), `timestamps`.
- **`role_capabilities`**: `id` (PK), `role_id` (FK -> `roles.id`), `capability` (varchar 64), unique(`role_id`, `capability`).
- **`users`** *(extends existing `0001_01_01_000000_create_users_table.php` via `ALTER TABLE` — no duplicate `users` table)*: `id` (PK bigint), `public_id` (varchar 20, unique `USR_xxxxxxxx`), `username` (varchar 80, unique), `name` (varchar 120), `email` (varchar 150, nullable, unique), `email_verified_at` (timestamp, nullable), `password` (varchar 255, Argon2id), `remember_token`, `role_id` (FK -> `roles.id`), `is_active` (bool, default true), `force_password_change` (bool, default false), `failed_login_attempts` (tinyint unsigned, default 0), `locked_until` (timestamp, nullable), `last_login_at` (timestamp, nullable), `timestamps`. (`app/Models/User.php` extended in place.)
- **`sessions`**: Already matches Laravel's exact database session schema in `0001_01_01_000000_create_users_table.php` (`id` PK `varchar(255)`, `user_id` `bigint unsigned` nullable indexed, `ip_address` `varchar(45)` nullable, `user_agent` `text` nullable, `payload` `longtext`, `last_activity` `int` indexed).

### 2.2 Master Data
- **`designations`**: `id` (PK), `public_id` (varchar 20, unique `DSG_xxxxxxxx`), `name` (varchar 100, unique), `slug` (varchar 100, unique), `requires_ceo_final` (bool, default false), `interview_probe` (text, nullable), `is_active` (bool, default true), `timestamps`.
- **`designation_criteria`**: `id` (PK), `designation_id` (FK -> `designations.id`), `criterion` (varchar 160), `description` (text, nullable), `weight` (tinyint unsigned), `sort_order` (smallint unsigned), `is_active` (bool, default true), `timestamps`.
- **`designation_rounds`**: `id` (PK), `designation_id` (FK -> `designations.id`), `round_name` (varchar 120), `round_order` (tinyint unsigned), `is_deciding` (bool, default false), `is_ceo_final` (bool, default false), `is_active` (bool, default true), `timestamps`. Unique(`designation_id`, `round_order`).
- **`call_outcomes`**: `id` (PK), `code` (varchar 50, unique), `label` (varchar 120), `is_connected` (bool), `requires_followup_date` (bool), `stage_action` (enum: `none`, `advance`, `hold`, `reject`, `callback`, `unreachable`), `is_active` (bool, default true), `timestamps`.

### 2.3 Candidates, Imports & Assignments
- **`candidates`**: `id` (PK), `public_id` (varchar 20, unique `CND_xxxxxxxx`), `name` (varchar 160, `utf8mb4`), `mobile_raw` (varchar 32, nullable), `mobile_normalized` (varchar 24, nullable), `active_mobile_key` (MySQL 8.x `STORED` generated column, `UNIQUE`), `has_missing_mobile` (bool, index), `email` (varchar 150, nullable), `city` (varchar 100, nullable), `designation_id` (FK -> `designations.id`, index), `stage` (varchar 40, index), `assigned_to_user_id` (FK -> `users.id`, nullable, index), `screening_summary` (text, nullable), `current_ctc` (decimal 12,2, nullable), `expected_ctc` (decimal 12,2, nullable), `notice_period_days` (smallint unsigned, nullable), `call_attempts` (smallint unsigned, default 0), `last_called_at` (timestamp, nullable, index), `next_followup_date` (date, nullable, index), `is_active` (bool, default true, index), `inactive_reason` (varchar 255, nullable), `merged_into_candidate_id` (FK -> `candidates.id`, nullable), `timestamps`.
  - **MySQL 8.x Generated-Column SQL for Active Mobile Uniqueness (§7.4):**
    ```sql
    active_mobile_key VARCHAR(24)
        GENERATED ALWAYS AS (CASE WHEN is_active = 1 THEN mobile_normalized ELSE NULL END) STORED,
    UNIQUE KEY uq_candidates_active_mobile (active_mobile_key)
    ```
  - **Behavior:**
    - *Active candidate with mobile (`is_active = 1`, `mobile_normalized` non-null):* `active_mobile_key` equals `mobile_normalized`; `UNIQUE KEY` prevents duplicate active numbers atomically.
    - *Inactive duplicate (`is_active = 0`):* `active_mobile_key` evaluates to `NULL`; multiple inactive duplicate rows are permitted.
    - *Missing-mobile candidate (`mobile_normalized IS NULL`):* `active_mobile_key` evaluates to `NULL`; multiple missing-mobile candidates are permitted.
- **`candidate_stage_histories`**: `id` (PK), `candidate_id` (FK -> `candidates.id`, index), `from_stage` (varchar 40, nullable), `to_stage` (varchar 40), `cause` (varchar 120), `actor_user_id` (FK -> `users.id`), `created_at` (timestamp, index).
- **`candidate_assignments`**: `id` (PK), `candidate_id` (FK -> `candidates.id`, index), `from_user_id` (FK -> `users.id`, nullable), `to_user_id` (FK -> `users.id`), `assigned_by_user_id` (FK -> `users.id`), `mode` (enum: `individual`, `bulk`, `round_robin`), `reason` (varchar 255, nullable), `created_at` (timestamp).
- **`candidate_import_batches`**: `id` (PK), `public_id` (varchar 20, unique `IMP_xxxxxxxx`), `uploaded_by_user_id` (FK -> `users.id`), `file_name` (varchar 255), `file_hash` (char 64), `status` (enum: `dry_run`, `committed`, `failed`), `summary_json` (json), `committed_at` (timestamp, nullable), `timestamps`.
- **`candidate_import_rows`**: `id` (PK), `batch_id` (FK -> `candidate_import_batches.id`), `row_number` (int unsigned), `action` (enum: `create`, `update`, `duplicate_inactive`, `skip`), `raw_json` (json), `candidate_id` (FK -> `candidates.id`, nullable), `error_message` (varchar 255, nullable), `created_at` (timestamp).

### 2.4 Calls, Interviews, Offers, Resumes & Audit
- **`call_logs`** *(append-only)*: `id` (PK), `public_id` (varchar 20, unique `CAL_xxxxxxxx`), `candidate_id` (FK -> `candidates.id`, index), `outcome_id` (FK -> `call_outcomes.id`), `attempt_no` (smallint unsigned), `remarks` (text, nullable), `next_call_date` (date, nullable), `logged_by_user_id` (FK -> `users.id`), `logged_at` (timestamp, index).
- **`interviews`**: `id` (PK), `public_id` (varchar 20, unique `ITV_xxxxxxxx`), `candidate_id` (FK -> `candidates.id`, index), `designation_round_id` (FK -> `designation_rounds.id`), `scheduled_at` (timestamp, index), `mode` (varchar 60), `status` (enum: `Scheduled`, `Completed`, `Rescheduled`, `Cancelled`), `rescheduled_from_id` (FK -> `interviews.id`, nullable), `reschedule_reason` (varchar 255, nullable), `created_by_user_id` (FK -> `users.id`), `timestamps`.
- **`interview_panel_members`**: `id` (PK), `interview_id` (FK -> `interviews.id`), `user_id` (FK -> `users.id`), unique(`interview_id`, `user_id`).
- **`interview_feedback`**: `id` (PK), `interview_id` (FK -> `interviews.id`), `panel_user_id` (FK -> `users.id`), `verdict` (enum: `PASS`, `HOLD`, `REJECT`), `notes` (text, nullable), `submitted_at` (timestamp), unique(`interview_id`, `panel_user_id`).
- **`feedback_scores`**: `id` (PK), `interview_feedback_id` (FK -> `interview_feedback.id`), `designation_criterion_id` (FK -> `designation_criteria.id`), `score` (tinyint unsigned, `1..5`), unique(`interview_feedback_id`, `designation_criterion_id`).
- **`offers`**: `id` (PK), `public_id` (varchar 20, unique `OFR_xxxxxxxx`), `candidate_id` (FK -> `candidates.id`, index), `previous_offer_id` (FK -> `offers.id`, nullable), `proposal_version` (smallint unsigned, default 1), `proposed_ctc` (decimal 12,2), `proposal_notes` (text, nullable), `proposed_by_user_id` (FK -> `users.id`), `proposed_at` (timestamp), `status` (enum: `Pending MD Approval`, `Approved`, `Rejected`), `decided_by_user_id` (FK -> `users.id`, nullable), `decided_at` (timestamp, nullable), `decision_notes` (text, nullable), `timestamps`. `UNIQUE(candidate_id, proposal_version)`.
- **`resumes`**: `id` (PK), `public_id` (varchar 20, unique `RES_xxxxxxxx`), `candidate_id` (FK -> `candidates.id`, index), `version` (smallint unsigned), `original_filename` (varchar 255), `storage_filename` (varchar 255), `storage_path` (varchar 500), `mime_type` (varchar 120), `file_size_bytes` (bigint unsigned), `uploaded_by_user_id` (FK -> `users.id`), `uploaded_at` (timestamp), unique(`candidate_id`, `version`).
- **`audit_logs`** *(immutable)*: `id` (PK), `public_id` (varchar 20, unique `AUD_xxxxxxxx`), `actor_user_id` (FK -> `users.id`, nullable, index), `action` (varchar 80, index), `object_type` (varchar 60, index), `object_id` (varchar 40, index), `before_json` (json, nullable), `after_json` (json, nullable), `created_at` (timestamp, index).

### 2.5 Immutability Protection (`audit_logs` & `call_logs`)
- **Application Layer:** Zero `PUT`/`PATCH`/`DELETE` routes or service methods; Eloquent `CallLog` and `AuditLog` models block `updating` and `deleting` events by throwing an `ImmutableRecordException`.
- **Database Layer:** MySQL `BEFORE UPDATE` and `BEFORE DELETE` triggers (`SIGNAL SQLSTATE '45000'`) on `audit_logs` and `call_logs` prevent ordinary updates and deletes even outside Eloquent.

---

## 3. Seeder Specifications, Rollback Order & DB Privileges

### 3.1 Roles & 12-Capability Matrix
| Role | Capabilities |
|---|---|
| **Admin / MD** | `can_manage_users`, `can_manage_masters`, `can_view_all_candidates`, `can_import_candidates`, `can_assign_candidates`, `can_log_calls`, `can_schedule_interviews`, `can_submit_feedback`, `can_propose_offer`, `can_approve_offer`, `can_view_reports`, `can_upload_resume` |
| **HR Manager** | `can_view_all_candidates`, `can_import_candidates`, `can_assign_candidates`, `can_log_calls`, `can_schedule_interviews`, `can_propose_offer`, `can_view_reports`, `can_upload_resume` |
| **Recruiter / Caller** | `can_log_calls`, `can_upload_resume` |
| **Interviewer (Panel)** | `can_submit_feedback` |
| **CEO** | `can_view_all_candidates`, `can_submit_feedback`, `can_view_reports` |

### 3.2 Designations, Criteria & Rounds Seeding Scope (§7.6)
- **Exact 16 Designations Seeded:** `AdministrationHead`, `BDERealEstateSales`, `BusinessHead`, `CRMSpecialist`, `CreativeHead`, `DigitalMarketingSpecialist`, `GroupCFO`, `GroupHRHead`, `HeadOfLegalA`, `HeadOfLegalB`, `ITHead`, `OperationsHead`, `ProjectHead`, `SalesHead`, `TeleCaller`, `UIUXDesigner`.
- **Criteria & Rounds:** `REQUIREMENTS.md` does not supply per-designation criteria weights or custom round lists. Phase 1 will not invent unapproved criteria/rounds; `designation_criteria` and `designation_rounds` tables will be created empty/ready for HR-supplied data (or minimal baseline rounds only if explicitly approved).

### 3.3 Call Outcome Seed Values (§4.3)
| Code | Label | Connected | Next-Call Date Required | Stage Action |
|---|---|---|---|---|
| `CONNECTED` | Connected — interested | `true` | `false` | `advance` |
| `CALLBACK` | Callback requested | `true` | `true` | `callback` |
| `NO_ANSWER` | No answer | `false` | `true` | `hold` |
| `BUSY` | Busy | `false` | `true` | `hold` |
| `SWITCHED_OFF` | Switched off | `false` | `true` | `hold` |
| `INVALID_NUMBER` | Invalid / wrong number | `false` | `false` | `unreachable` |
| `NOT_INTERESTED` | Not interested | `true` | `false` | `reject` |
| `CTC_MISMATCH` | CTC expectation mismatch | `true` | `false` | `reject` |

### 3.4 Migration Rollback Order (Triggers & Tables)
1. Drop triggers (`trg_audit_logs_no_update`, `trg_audit_logs_no_delete`, `trg_call_logs_no_update`, `trg_call_logs_no_delete`).
2. Drop `audit_logs`, `resumes`, `offers`.
3. Drop `feedback_scores`, `interview_feedback`, `interview_panel_members`, `interviews`.
4. Drop `call_logs`, `candidate_import_rows`, `candidate_import_batches`, `candidate_assignments`, `candidate_stage_histories`, `candidates`.
5. Drop `call_outcomes`, `designation_rounds`, `designation_criteria`, `designations`.
6. Drop added OG Hire columns on `users` (preserving base `users`, `sessions`, `password_reset_tokens`).
7. Drop `role_capabilities`, `roles`.

### 3.5 Database User Privileges & Initial Admin Command
- **Migration DB User:** Requires `CREATE`, `ALTER`, `DROP`, `INDEX`, `REFERENCES`, `TRIGGER` to run schema migrations and create immutability triggers.
- **Application Runtime DB User:** Requires `SELECT`, `INSERT`, `UPDATE`, `DELETE` on standard tables, **omitting** `UPDATE` and `DELETE` on `audit_logs` and `call_logs`, and no DDL privileges (`CREATE`, `ALTER`, `DROP`, `TRIGGER`).
- **Initial Admin Command (`php artisan oghire:create-admin`):** Interactively prompts for `username`, `name`, and `password` (masked input + confirmation, hashed via Argon2id), with zero hardcoded default credentials.
