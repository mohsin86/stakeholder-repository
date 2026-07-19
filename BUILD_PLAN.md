# Build Plan — Stakeholder Repository

Source of truth: [stakeholder-repository-brief.md](stakeholder-repository-brief.md).
This file tracks progress stage by stage. **If a session ends mid-build, the next
session should read this file top to bottom, `git log --oneline` to see the last
committed stage, and resume at the first unchecked box.**

Rule for every stage: finish it, run `php artisan test` (once Pest exists) or at
least `php artisan serve`/`route:list` sanity checks, then commit with a message
prefixed `stage(N):` before moving on. Never leave two stages half-done at once.

## Environment notes (discovered, not to be redone)

- PHP: no `php`/`composer` on the default PATH. Use
  `C:\wamp64\bin\php\php8.3.28\php.exe` and prepend it to `$env:PATH` before calling
  `composer` (its `.bat` shim shells out to `php`). Composer itself lives at
  `C:\ProgramData\ComposerSetup\bin\composer.bat`.
- DB: `.env` currently has `DB_CONNECTION=sqlite` (no `database/database.sqlite` file
  yet — needs creating). MySQL is available via WAMP if we switch later.
- Mail: `.env` has `MAIL_MAILER=log` — reminder/due emails will land in
  `storage/logs/laravel.log`, not a real inbox, until swapped for a real driver.
- Queue: `.env` has `QUEUE_CONNECTION=database` already.
- Google OAuth: no `GOOGLE_*` keys in `.env` yet.
- Node/npm: available on PATH (v22.20.0 / 10.9.3).

## Decisions (confirmed 2026-07-19)

- **DB driver:** MySQL via WAMP, database `stakeholder-repository` (already created by
  user, `root` / no password). **Important:** WAMP's MySQL 8.4 defaults to the MyISAM
  storage engine (`default_storage_engine=MyISAM`), which caps key length at 1000 bytes
  (breaks `utf8mb4` unique indexes on `varchar(255)`) and doesn't support real foreign
  keys at all — a hard blocker given cascade-on-delete FKs in the schema. Fixed by
  setting `'engine' => 'InnoDB'` on the `mysql` connection in `config/database.php:61`
  rather than touching global MySQL config. Pest tests still run against in-memory
  SQLite per `phpunit.xml` — unaffected by this.
- **Timezone:** UTC in `config/app.php` (no per-business conversion for now)
- **Google OAuth:** not provided yet — wire up Socialite/Calendar code with
  placeholder `.env` keys; user adds real Client ID/Secret later, no code changes needed
- **Work pace:** run straight through, pausing only at three checkpoints:
  after Stage 2 (auth), after Stage 4 (core CRUD), and before Stage 9 (tests/README)

---

## Stage 0 — Tooling baseline ✅ done
- [x] Switched `.env`/`.env.example` to MySQL (`stakeholder-repository` DB, root/no password)
- [x] `composer install` sanity check — vendor current
- [x] `APP_KEY` already present, no regen needed
- [x] `npm install` — 63 packages, 0 vulnerabilities
- [x] Forced `'engine' => 'InnoDB'` in `config/database.php` (see Decisions above);
      dropped partially-created MyISAM `users` table and re-ran `php artisan migrate`
      clean — `users`, `cache`, `jobs` tables created

## Stage 1 — Breeze, Pest, Socialite scaffolding
- [ ] `composer require laravel/breeze --dev` then `php artisan breeze:install blade`
- [ ] `npm install && npm run build`
- [ ] `composer require pestphp/pest pestphp/pest-plugin-laravel --dev --with-all-dependencies`,
      `php artisan pest:install` (replaces default PHPUnit test files/config)
- [ ] `composer require laravel/socialite`
- [ ] Add `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URI` to
      `.env`/`.env.example`, and Google config block to `config/services.php`
- [ ] Commit: `stage(1): install breeze, pest, socialite`

## Stage 2 — Auth: username + Google login ✅ done
- [x] Migration `2026_07_19_124145_add_google_and_username_fields_to_users_table`:
      `username` (unique, not null), `password` made nullable, `google_id`,
      `google_token`/`google_refresh_token` (encrypted casts), `google_token_expires_at`
- [x] `App\Actions\Auth`: `RegisterUser`, `AuthenticateUser` (username-or-email lookup,
      returns null for Google-only users with no password), `HandleGoogleCallback`
      (find by google_id → by email → create with generated unique username),
      `SetOrUpdatePassword` (throws `ValidationException` if current password wrong/missing)
- [x] `RegisteredUserController` validates + delegates to `RegisterUser`
- [x] `LoginRequest` reworked around a single `login` field (username-or-email),
      delegates to `AuthenticateUser` instead of `Auth::attempt()`
- [x] `GoogleAuthController` (`redirect()`, `callback()`) + routes in `routes/auth.php`,
      requesting `access_type=offline`, `prompt=consent`, `calendar.events` scope
- [x] `PasswordController` builds conditional rules (`current_password` required only
      if `$user->password !== null`), catches the Action's `ValidationException` and
      re-bags it as `updatePassword` to match Breeze's view convention
- [x] Views: `username` field on register, `login` field + "Sign in with Google" button
      on login, current-password field wrapped in `@if(auth()->user()->password !== null)`
      on the profile password form
- [x] Fixed `UserFactory` (added `username`) and Breeze's default `RegistrationTest`/
      `AuthenticationTest` (username field, `login` field) so the suite stays green —
      full new-behavior tests (duplicate username, Google login mock, password-change
      branches) deferred to Stage 9 per plan
- [x] `php vendor/bin/pest` — 25/25 passing
- [x] Commit: `stage(2): username + Google auth`

**CHECKPOINT — pausing here for review before Stage 3**, per agreed pacing.

## Stage 3 — Stakeholder Categories & Stakeholders (shared data) ✅ done
- [x] Models + migrations generated (`-mcr`), schema filled in exactly per the brief
- [x] Relationships: `StakeholderCategory::stakeholders()` hasMany,
      `Stakeholder::category()` belongsTo (FK `stakeholder_category_id`, cascade delete)
- [x] Actions under `app/Actions/StakeholderCategory/` and `app/Actions/Stakeholder/`:
      Create/Update/Delete for both, plus `SearchStakeholders` — reconciled the brief's
      two field-lists (index search: name/organization/phone; picker: name/phone/email)
      into one query matching all four columns, since one Action is reused for both
- [x] `StakeholderCategoryController` (plain resource) and `StakeholderController`
      (shallow-nested under categories, plus `search()` JSON endpoint) — note: the
      `stakeholders/search` route **must** be registered before the shallow resource's
      `stakeholders/{stakeholder}` route or "search" gets swallowed as an ID
- [x] Views: categories index (card+table responsive)/create/edit; stakeholders index
      (search box, responsive)/create/edit sharing a `_form.blade.php` partial; added
      "Categories" nav link
- [x] Routes registered in `routes/web.php` under the `auth` middleware group
- [x] Added `StakeholderCategoryFactory`/`StakeholderFactory` (models needed
      `HasFactory` — not added by `make:model -mcr` by default) and full feature tests
      (`StakeholderCategoryTest`, `StakeholderTest`): CRUD, guest redirect, validation,
      category-scoping, and all four search-field cases — written now rather than
      deferred to Stage 9, so bugs surface immediately per area instead of piling up
- [x] Manual smoke test against the real MySQL/InnoDB dev DB (not just the SQLite test
      DB) confirms create + relationship + cascade delete all work
- [x] `php vendor/bin/pest` — 42/42 passing
- [x] Commit: `stage(3): stakeholder categories + stakeholders CRUD + search`

## Stage 4 — Tasks (owner-private) ✅ done
- [x] Model + migration generated and filled in exactly per the brief's schema
- [x] Relationships: `Task belongsTo User`/`Stakeholder` (nullable), `User hasMany Task`
- [x] Actions under `app/Actions/Task/`: `CreateTask`, `UpdateTask`, `DeleteTask`,
      `CompleteTask`, `GetTodaysTasks` (the last one unused until Stage 7's dashboard)
- [x] `TaskController` + `TaskPolicy` (auto-discovered by Laravel's naming convention)
      for ownership enforcement — **note:** `authorizeResource()` doesn't work with
      Laravel 13's bare `Controller` base class anymore (it internally calls
      `$this->middleware()`, which no longer exists without the old base/`HasMiddleware`
      contract) — fixed by calling `$this->authorize('update'|'delete'|'view', $task)`
      manually in `show`/`edit`/`update`/`destroy`/`complete` instead
    - [x] `resources/views/tasks/_form.blade.php`: Alpine.js typeahead against
      `stakeholders.search` (debounced fetch, click-outside to close, hidden
      `stakeholder_id` input), shared by create/edit
- [x] Routes: `Route::resource('tasks', ...)` + `PATCH tasks/{task}/complete`; added
      "Tasks" nav link
- [x] `TaskFactory` + `tests/Feature/TaskTest.php`: guest redirect, ownership scoping
      (can't see/update/delete/complete another user's task → 403), CRUD, with/without
      linked stakeholder, validation, view rendering
- [x] `php vendor/bin/pest` — 54/54 passing
- [x] Commit: `stage(4): task management`

(Originally the second pacing checkpoint — user said to continue straight through all
remaining stages instead, so proceeding directly into Stage 5.)

## Stage 5 — Email notifications + scheduler ✅ done
- [x] `TaskReminderNotification`, `TaskDueNotification` — mail channel, both
      `ShouldQueue` (`.env` already has `QUEUE_CONNECTION=database` and the jobs table
      migration ships by default in Laravel 13 skeletons; **running this for real
      requires `php artisan queue:work` alongside the scheduler** — if ever deployed to
      a host with no persistent worker, drop `ShouldQueue` from both classes per the
      brief's fallback)
- [x] `App\Actions\Notification\DispatchDueTaskNotifications` — queries incomplete
      tasks with the relevant `*_sent_at` column null, filters the reminder query in
      PHP (via Carbon) rather than raw SQL since the threshold math isn't portable
      between MySQL and the SQLite test DB; stamps the sent-at column so re-running
      never double-sends
- [x] `SendTaskNotifications` command (`app:send-task-notifications`), scheduled via
      `Schedule::command(...)->twiceDaily(8, 20)` in `routes/console.php` (Laravel 13 —
      no `app/Console/Kernel.php` in this version)
- [x] `tests/Feature/TaskNotificationTest.php`: not-yet-due sends nothing, threshold
      crossed sends exactly once and stamps the column, running again doesn't
      double-send, completed tasks are skipped entirely — all via `Notification::fake()`
- [x] `php vendor/bin/pest` — 58/58 passing; `php artisan schedule:list` confirms the
      twice-daily registration
- [x] Commit: `stage(5): reminder + due notifications`

## Stage 6 — Google Calendar sync ✅ done
- [x] Implemented via direct `Http` facade calls to Google's REST endpoints
      (`oauth2.googleapis.com/token` for refresh, `googleapis.com/calendar/v3/...` for
      events) rather than the `google/apiclient` package — brief explicitly allows
      either, and this avoids a heavy dependency for three simple JSON calls
- [x] `App\Actions\GoogleCalendar`: `RefreshGoogleAccessToken` (returns cached token if
      unexpired, else refreshes and persists; returns `null` with no error if no
      `google_refresh_token`), `CreateGoogleCalendarEvent`, `UpdateGoogleCalendarEvent`,
      `DeleteGoogleCalendarEvent` — all three no-op cleanly when
      `RefreshGoogleAccessToken` returns `null`
- [x] Wired into `CreateTask` (always syncs on create), `UpdateTask` (only syncs when
      `$task->wasChanged(['title', 'due_at'])` — Eloquent dirty-tracking rather than
      manually diffing input against pre-update values), `DeleteTask` (syncs before the
      DB delete, while `google_calendar_event_id` is still available)
- [x] Added `UserFactory::withGoogleAccount()` state (id/token/refresh_token/future
      expiry) for tests
- [x] `tests/Feature/GoogleCalendarSyncTest.php` — no-Google-account case sets no event
      id and doesn't error; connected-account create/update/delete each assert the
      correct HTTP verb hit the correct URL, via `Http::fake()` (never hits the real API)
- [x] `php vendor/bin/pest` — 62/62 passing
- [x] Commit: `stage(6): google calendar sync`

## Stage 7 — Dashboard ✅ done
- [x] `DashboardController@index` uses `GetTodaysTasks` (built in Stage 4, unused until
      now) — owner-scoped, ordered by `due_at`
- [x] `dashboard.blade.php` rewritten (was Breeze's placeholder) — responsive
      card/table, quick "Mark Complete" per row
- [x] Replaced the closure dashboard route with the controller; dropped the
      `verified` middleware since `User` doesn't implement `MustVerifyEmail` (it was a
      no-op) and the brief's route block doesn't call for it
- [x] `tests/Feature/DashboardTest.php`: guest redirect, only today's-and-own tasks
      show (tomorrow's task and another user's today-task both excluded)
- [x] `php vendor/bin/pest` — 64/64 passing
- [x] Commit: `stage(7): dashboard`

## Stage 8 — Responsive pass ✅ done (with a caveat)
- [x] Reviewed every view. Card-below-`md`/table-at-`md`+ pattern was applied
      proactively while building each resource in Stages 3/4/7, so this pass found one
      real gap: `stakeholder-categories/index.blade.php`'s table lacked the
      `overflow-x-auto` wrapper the other two index pages have — fixed
- [x] Auth views (Breeze's `guest.blade.php`) and the base `app.blade.php` layout
      already have the viewport meta tag and responsive containers
- [x] Confirmed `tailwind.config.js`'s content glob (`./resources/views/**/*.blade.php`)
      covers every new view; `npm run build` succeeds and picked up the new utility
      classes (CSS bundle grew 35KB → 48KB as expected)
- [x] `php vendor/bin/pest` — 64/64 passing
- **Caveat: no actual browser/viewport testing was done** — this session has no
  browser automation tool available, so "looks right at mobile/tablet/desktop widths"
  is based on Tailwind class review only, not a rendered check. Recommend the user
  eyeball it in a real browser before calling this done.
- [x] Commit: `stage(8): responsive design pass`

## Stage 9 — Pest test suite ✅ done (feature tests; unit tests skipped, see note)
Tests were written incrementally alongside each stage rather than all at once here —
this stage filled the remaining gaps against the brief's testing-plan checklist:
- [x] Registration: duplicate username rejected, duplicate email rejected (new)
- [x] Login: username+password (new), unknown identifier fails (new); email+password
      and wrong-password were already covered in Stage 2
- [x] Google login (new): mocked via `Laravel\Socialite\Two\User::fake()` +
      `Socialite::shouldReceive('driver->user')->andReturn(...)` — first-time login
      creates a user with no password; second login with the same email reuses the
      existing user (no duplicate) and links `google_id`
- [x] Password change: existing-password-required-and-verified case was already
      covered by Breeze's default tests (kept as-is); added the Google-only
      no-current-password-needed case (new)
- [x] Category CRUD, Stakeholder CRUD, all four search fields — Stage 3
- [x] Task CRUD (with/without stakeholder), ownership 403s, validation — Stage 4
- [x] Reminder/due notification timing + no-double-send + completed-task exclusion —
      Stage 5
- [x] Calendar sync with/without a connected account, mocked HTTP client — Stage 6
- [x] Stakeholder picker JSON endpoint: name (Stage 3) + mobile/phone + email (new,
      all three per the brief's exact wording)
- [x] Dashboard scoping — Stage 7
- [ ] **Optional unit tests skipped** (brief marks them optional): direct
      `CreateStakeholder`/`SetOrUpdatePassword`/`SearchStakeholders`/
      `DispatchDueTaskNotifications` unit tests without HTTP. All four are already
      exercised thoroughly through feature tests; add these only if the user wants
      isolation-level coverage later.
- [x] `php vendor/bin/pest` — **73/73 passing**
- [x] Commit: `stage(9): pest test suite`

## Stage 10 — README + final pass ✅ done — ALL STAGES COMPLETE
- [x] Real `README.md` written: what it does, tech stack, setup (composer/env/migrate/
      npm), running the scheduler + queue worker, features list
- [x] Manual end-to-end pass — done via `tinker`/`artisan` against the **real MySQL dev
      DB** rather than a browser (no browser automation tool available this session):
      created a user/category/stakeholder/task with `due_at` in the past, ran
      `app:send-task-notifications`, processed the two queued jobs with
      `queue:work --once`, confirmed both `TaskReminderNotification` and
      `TaskDueNotification` rendered correctly in `storage/logs/laravel.log` (exactly
      once each), confirmed `reminder_sent_at`/`due_notification_sent_at` stamped and
      `google_calendar_event_id` stayed `null` (no Google account connected) — then
      cleaned up all smoke-test rows, verified DB back to 0 rows across every table
    - **Not covered by this pass:** actual Google OAuth login/Calendar sync against
      real Google servers (no credentials provided — by design, see Stage 1 decision)
      and any real-browser/visual check (see Stage 8's caveat)
- [x] `php vendor/bin/pest` — 73/73 passing
- [x] Commit: `stage(10): README and final polish` — **not pushed to GitHub yet**,
      pending user confirmation (see conversation)

**All 10 stages complete.** Remaining optional follow-ups, not required for a working
v1: isolated Action unit tests (Stage 9 note), real browser responsive check (Stage 8
caveat), Google OAuth credentials + live Calendar/login testing (Stage 1 decision),
switching dev DB to match a production host if different from WAMP/MySQL.

---

## Post-v1 changes (after the 10 stages)

### Demo account + demo data ✅
- `DatabaseSeeder` upserts a demo user (`demo` / `demo@example.com` / `demo1234`);
  login page has a local-only "Use demo account" button.
- `DemoDataSeeder` seeds the six categories (Vendors, Investors, Employees, Partners,
  Regulators, Community), one stakeholder each, and one linked task each owned by the
  demo user. Idempotent (`updateOrCreate`). Run `php artisan db:seed`.

### In-app User Guide ✅
- `/user-guide` (Profile dropdown), rendered from `stakeholder-repository-user-guide.md`
  at the repo root — the single source of truth for the doc. Extended with per-field
  reference tables for every model; corrected inaccuracies (login methods, missing
  Address/Notes/Active/Completed fields).
- Sections are **collapsible** (Alpine accordion, default collapsed, title-only when
  closed) with an Expand-all/Collapse-all toggle. The controller splits the markdown by
  `##` headings; the intro stays always-visible. Uses plain `x-show`/`x-transition`
  (no Alpine collapse plugin) + `[x-cloak]` CSS to avoid a flash of open sections.

### Stakeholders made a top-level, discoverable resource ✅
- **Problem:** stakeholders were shallow-nested under categories, so the only way to
  list/add them was Categories → click a category → its stakeholder list. No top-level
  entry, not discoverable — and the task "Linked Stakeholder" typeahead looked empty
  because you couldn't easily create stakeholders.
- **Fix:** converted to a flat `Route::resource('stakeholders')` with a "Stakeholders"
  main-nav item. The index takes `?search=` and `?category=` (category filter dropdown);
  create/edit form has a category dropdown. Category pages now link to
  `stakeholders.index?category=<id>` for the per-category drill-down (kept), plus an
  explicit "View" action per category row. `validated()` now always requires
  `stakeholder_category_id`. `StakeholderTest` rewritten for the flat routes.

### Task reminder field clarity ✅
- The raw "Remind Before (minutes)" number input implied to-the-minute precision, but
  the scheduler runs twice daily. Replaced it with a human-readable preset dropdown
  ("1 day before", "3 days before", etc.) that still stores `remind_before_minutes`
  (data model unchanged), plus a helper note that reminders are checked ~8am/8pm and
  are approximate. An existing non-preset value is preserved as an extra option.

- `php vendor/bin/pest` — **76/76 passing**. Verified live over HTTP as the demo user:
  stakeholders list/filter/search, create form category dropdown, task reminder
  dropdown + note, and the collapsible user guide all render correctly.

### Stakeholder Priority Score (Power-Interest grid) ✅
- Added per the brief's new `## Stakeholder Priority Score` section. Two **Model
  accessors** on `Stakeholder` (pure read-only derivations, allowed on Models):
  `priority_score` (2–6, low/medium/high = 1/2/3 summed) and `priority_quadrant`
  (`Manage Closely` / `Keep Satisfied` / `Keep Informed` / `Monitor`; only `high`
  counts as high) + a private `levelWeight()` helper.
- Surfaced via a reusable `<x-priority-badge>` component (red/amber/blue/gray) on the
  stakeholders index (card + table "Priority" column) and a "Current priority" badge on
  the edit form.
- Optional priority sort on the index via a "Sort" dropdown. **Deviation from the
  brief:** the brief suggested sorting in PHP after fetching; that would only reorder
  the current paginated page, so it's done in SQL instead via a `CASE` weight expression
  in `SearchStakeholders` (`orderByRaw`, works on both MySQL and the SQLite test DB).
- `tests/Unit/StakeholderPriorityTest.php` — the brief's five exact cases (low+low→2/
  Monitor, high+high→6/Manage Closely, high+low→4/Keep Satisfied, low+high→4/Keep
  Informed, medium+medium→4/Monitor) via a Pest dataset.
- User Guide gets a "Priority (Power-Interest grid)" subsection.
- `php vendor/bin/pest` — **81/81 passing**.

### AGENTS.md now inlines the full brief ✅
- Per request, the complete build spec is pasted inline at the bottom of `AGENTS.md`
  ("Full specification" section) while the standalone `stakeholder-repository-brief.md`
  is kept as the canonical, separately-editable copy (the two can drift — canonical
  file wins). The agent-operational notes stay at the top of AGENTS.md.
