# AGENTS.md

Laravel 13 / PHP 8.3 app: a business-agnostic stakeholder repository (categories,
stakeholders, tasks with email + Google Calendar reminders). Full spec:
[stakeholder-repository-brief.md](stakeholder-repository-brief.md). Stage-by-stage
build progress and resume point: [BUILD_PLAN.md](BUILD_PLAN.md) — always check that
file's checkboxes and the "Decisions" section before starting new work.

## Architecture rules (non-negotiable, from the brief)

- **Controllers** (`app/Http/Controllers/`): HTTP layer only — validate, call an
  Action, return a view/redirect. No Eloquent writes, no business rules. Simple reads
  in `index()`/`show()` are the one exception.
- **Actions** (`app/Actions/`): all business logic. One class per operation, one
  public `execute()` method, takes plain data/models (not `Request`), framework-agnostic.
- **Models** (`app/Models/`): Eloquent only — fillable, relationships, casts,
  scopes/accessors. No business logic.
- **Views** (`resources/views/`): Blade + Tailwind, responsive (`sm:`/`md:`/`lg:`),
  one folder per resource sharing a common layout.

## Data scoping (important, easy to get wrong)

- `stakeholder_categories` and `stakeholders` are **shared** across all logged-in
  users — no `user_id` column, no per-user filtering.
- `tasks` are **private to their owner** — every query must be scoped to
  `auth()->id()`. Never let one user see another's tasks.

## What's already built (recent additions)

- **Demo account** for local testing: `demo` / `demo@example.com` / `demo1234`,
  seeded via `DatabaseSeeder` → `DemoDataSeeder`. The login page shows a "Use demo
  account" button (guarded to the `local` env). `DemoDataSeeder` also creates the six
  demo categories (Vendors, Investors, Employees, Partners, Regulators, Community),
  one stakeholder each, and one linked task each owned by the demo user — all
  idempotent via `updateOrCreate`. Re-seed with `php artisan db:seed`.
- **In-app User Guide** at `/user-guide`, rendered from
  `stakeholder-repository-user-guide.md` (repo root) via `Str::markdown()`, styled
  with `@tailwindcss/typography`, linked from the Profile dropdown. That `.md` file is
  the single source of truth — edit it and the page updates automatically.
- **75 Pest tests** currently green.

## Gotchas (Laravel 13 specifics / known gaps)

- `authorizeResource()` in a controller constructor does **not** work with Laravel
  13's bare `Controller` base class (it internally calls `$this->middleware()`, which
  no longer exists) — call `$this->authorize(...)` explicitly per action instead. See
  `TaskController`.
- Stakeholders are a **flat top-level resource** (`Route::resource('stakeholders')`),
  reachable from the main nav. The index takes optional `?search=` and `?category=`
  query params (category filter), and the create/edit form has a category dropdown.
  (They were originally shallow-nested under categories per the brief, but that buried
  them in the UI — a category page now links to `stakeholders.index?category=<id>` for
  the per-category drill-down.) `stakeholders/search` is a separate JSON endpoint for
  the task form's typeahead and must stay registered **before** the resource so
  `stakeholders/{stakeholder}` doesn't swallow it.

## Environment quirks (don't redo this investigation)

- No `php`/`composer` on default PATH. Use
  `C:\wamp64\bin\php\php8.3.28\php.exe`, prepend it to `$env:PATH` before calling
  composer (its `.bat` shim shells out to `php`). Composer lives at
  `C:\ProgramData\ComposerSetup\bin\composer.bat`.
- DB is MySQL via WAMP (`stakeholder-repository` database, `root`/no password).
  WAMP's MySQL 8.4 defaults to `default_storage_engine=MyISAM`, which caps key
  length at 1000 bytes and has no real foreign keys — fixed by forcing
  `'engine' => 'InnoDB'` on the `mysql` connection in `config/database.php`. Don't
  touch the global MySQL config to "fix" this differently.
- Pest tests run against in-memory SQLite (`phpunit.xml`), independent of the app's
  real DB — safe regardless of what the dev DB is.
- Google OAuth credentials (`GOOGLE_CLIENT_ID`/`SECRET`) are not set yet — Google
  login and Calendar sync must no-op cleanly without them, per the brief. Don't add
  error handling that treats a missing token as a failure case.
- Timezone is UTC (`config/app.php`), by decision — no per-business conversion.

## Testing

Pest, `RefreshDatabase` applied globally via `tests/Pest.php`. Run with
`php vendor/bin/pest` (prepend the PHP 8.3 path as above). Full feature-test plan
lives in the brief's "Testing Plan" section — write it in the dedicated test stage,
not piecemeal, but keep existing tests green after every change.
