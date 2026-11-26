# OG Hire — HR Interview & Screening Management System

**Company:** Oraiyan Groups  
**Phase:** Phase 1 (Frontend-First Laravel + Blade Implementation)

## Overview

OG Hire replaces the single-file HTML hiring tracker with a multi-user HR Interview and Screening Management System covering:

`Candidate Import → Candidate Assignment → Initial Screening → Call Tracking → Interview Scheduling → Interview Feedback → CEO Final Round → Offer Proposal → MD Approval`

## Technology Stack

- **Backend Shell:** Laravel 13.x (PHP 8.6.0, Composer)
- **Templates:** Laravel Blade (`layouts`, `partials`, `components`)
- **Frontend:** HTML5, CSS3 (custom design tokens, light/dark themes), JavaScript, jQuery 3.7.1 (`public/vendor/jquery/`)
- **No SPA / No Node Frontend Pipeline:** No React, Vue, Angular, or Vite SPA build.

## Local Setup & Running

```powershell
composer install
php artisan key:generate
php artisan serve
```

Then open `http://127.0.0.1:8000`.

## Mock Mode Configuration

Mock mode is controlled by a single configuration flag in `config/oghire.php` (backed by `.env`):

```env
OG_HIRE_MOCK=true
```

When `OG_HIRE_MOCK=true`, all frontend services in `public/js/services/api-client.js` delegate to `public/js/mocks/mock-services.js`. When `OG_HIRE_MOCK=false`, requests are sent via jQuery AJAX (`public/js/common/ajax.js`) with CSRF protection and **no silent fallback** to mock data.

## Project Structure

- `app/Http/Controllers/Frontend/` — Blade view controllers
- `config/oghire.php` — Mock mode, timezone (`Asia/Kolkata`), date (`DD/MM/YYYY`), currency (`₹`) config
- `resources/views/` — `layouts/`, `partials/`, `components/`, `foundation/`, and module folders
- `public/css/` — `tokens.css`, `layout.css`, `components.css`, `responsive.css`, `app.css`
- `public/js/` — `common/`, `mocks/`, `services/`, `app.js`
- `public/vendor/jquery/` — jQuery 3.7.1 minified
- `docs/reference/` — Original unmodified `REQUIREMENTS.md` and `OG Hire Frontend Kit.html`
- `docs/` — Implementation plan, requirements mapping, backend dependencies, and progress tracking
