# OG Hire — Backend Architecture

## 1. System Architecture Diagram

```mermaid
flowchart LR
    Browser["Browser (Blade + jQuery + OGHireServices)"] -->|"Same-Origin Session Cookie + X-CSRF-TOKEN"| WebApi["Laravel 13 Router (/ and /api/*)"]
    WebApi --> MW["Middleware: Auth, Lockout, ForcePwChange, Capability"]
    MW --> Ctrl["Thin Controllers (Frontend & Api/*) + FormRequests"]
    Ctrl --> Svc["Domain Services (Transactions & Locking)"]
    Svc --> Pol["Policies (Record-Level Access)"]
    Svc --> Aud["AuditService (Redaction & Immutable Log)"]
    Svc --> Eloquent["Eloquent Models"]
    Eloquent --> MySQL[("MySQL 8.x (InnoDB, utf8mb4)")]
    Svc --> PrivDisk[("Private Storage (storage/app/private/resumes)")]
```

---

## 2. Main Business Workflow Diagram

```mermaid
flowchart TD
    Imp["Candidate Import (Dry-Run -> Commit) / Create"] --> Norm["PhoneNormalizationService (mobile_normalized)"]
    Norm --> Pool["Unassigned Pool (Missing mobile flagged & excluded)"]
    Pool --> Asg["Assignment (Individual / Bulk / Round-Robin)"]
    Asg --> Queue["Call Queue (CAL-6: Overdue -> Never Called -> Oldest)"]
    Queue --> Call["Append-Only CallLog + Outcome Behaviour Flags"]
    Call -->|"Stage: Interview Eligible"| Sch["Interview Schedule (Valid Rounds, Clash Warning)"]
    Sch --> Panel["Panel Scorecard (1-5, PASS/HOLD/REJECT, 1 per member)"]
    Panel -->|"requires_ceo_final = true"| CEO["CEO Final Round"]
    Panel -->|"requires_ceo_final = false"| Elig["Offer Eligibility Check"]
    CEO --> Elig
    Elig -->|"Deciding + CEO Cleared"| Prop["HR Proposes CTC (Offer Pending MD)"]
    Prop --> MD{"MD Decision"}
    MD -->|"Approved"| Live["Offer Approved (Live)"]
    MD -->|"Rejected"| Hist["Retain Rejected Offer -> Optional New Proposal"]
```

---

## 3. Authentication & Authorization Flow

```mermaid
sequenceDiagram
    participant U as Browser
    participant L as Laravel Session + AuthController
    participant DB as MySQL (users, sessions, roles, role_capabilities)
    U->>L: POST /api/auth/login (username, password, X-CSRF-TOKEN)
    L->>DB: Lookup user by username
    alt locked_until > now
        L-->>U: 423/429 Consistent lockout error
    else invalid password (Argon2id verify fails)
        L->>DB: Increment failed_login_attempts; lock 15m at 5th failure
        L-->>U: 401 Invalid credentials
    else valid password & is_active
        L->>DB: Reset failed_login_attempts=0; regenerate session ID
        L-->>U: 200 { user, capabilities, force_password_change }
    end
    U->>L: GET/POST /api/* (Session Cookie + X-CSRF-TOKEN)
    L->>DB: Validate session & capability_required() + record Policy
    L-->>U: 200 JSON / 401 Unauthenticated / 403 Forbidden
```

---

## 4. Layer Responsibilities

- **Controllers (`app/Http/Controllers/Api/`):** Thin HTTP adapters; delegate to Services and return API Resources.
- **Form Requests (`app/Http/Requests/`):** Input validation & normalization triggers.
- **Middleware (`app/Http/Middleware/`):** `EnsureCapability`, `EnsurePasswordChanged`, same-origin session + CSRF for `/api/*`.
- **Policies (`app/Policies/`):** Record-level access (assigned recruiter vs `can_view_all_candidates`, panel-member interview scoping, resume download access).
- **Services (`app/Services/`):** `PhoneNormalizationService`, `AuditService`, `CandidateImportService`, `AssignmentService`, `CallTrackingService`, `InterviewService`, `OfferService`, `ResumeStorageService`, `DashboardReportService`.
