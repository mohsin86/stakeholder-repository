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

## Stage 2 — Auth: username + Google login
- [ ] Migration: add `username` (unique, not null), make `password` nullable, add
      `google_id`, `google_token`, `google_refresh_token`, `google_token_expires_at` to `users`
- [ ] `App\Actions\Auth`: `RegisterUser`, `AuthenticateUser`, `HandleGoogleCallback`,
      `SetOrUpdatePassword`
- [ ] Extend Breeze's `RegisteredUserController` (username field) and
      `AuthenticatedSessionController` (login by username-or-email)
- [ ] `GoogleAuthController` (`redirect()`, `callback()`) + routes, requesting
      `access_type=offline`, `prompt=consent`, `calendar.events` scope
- [ ] Extend Breeze's password-update controller for conditional `current_password`
- [ ] Update auth views: add username field to register, "Sign in with Google" button
      on login, adjust password-update view for the no-current-password case
- [ ] Commit: `stage(2): username + Google auth`

## Stage 3 — Stakeholder Categories & Stakeholders (shared data)
- [ ] `php artisan make:model StakeholderCategory -mcr`,
      `php artisan make:model Stakeholder -mcr`
- [ ] Fill in both migrations per the brief's schema; `php artisan migrate`
- [ ] Relationships: `StakeholderCategory hasMany Stakeholder`, inverse `belongsTo`
- [ ] Actions: `CreateStakeholderCategory`, `UpdateStakeholderCategory`,
      `DeleteStakeholderCategory`, `CreateStakeholder`, `UpdateStakeholder`,
      `DeleteStakeholder`, `SearchStakeholders`
- [ ] `StakeholderCategoryController`, `StakeholderController` (shallow-nested) +
      `search()` JSON endpoint
- [ ] Views: categories index/create/edit; stakeholders index (with search box)/create/edit
- [ ] Register auth-gated routes per the brief's route block
- [ ] Commit: `stage(3): stakeholder categories + stakeholders CRUD + search`

## Stage 4 — Tasks (owner-private)
- [ ] `php artisan make:model Task -mcr`; fill in migration per schema (`user_id`,
      nullable `stakeholder_id`, `due_at`, `remind_before_minutes`, `reminder_sent_at`,
      `due_notification_sent_at`, `google_calendar_event_id`, `is_completed`, etc.)
- [ ] Relationships: `Task belongsTo User`, `belongsTo Stakeholder` (nullable)
- [ ] Actions: `CreateTask`, `UpdateTask`, `DeleteTask`, `CompleteTask`, `GetTodaysTasks`
- [ ] `TaskController` (resource + `complete()`), scoped to `auth()->id()` everywhere
- [ ] Task views: index/create/edit, with Alpine.js/fetch typeahead against
      `stakeholders.search` for the optional stakeholder link
- [ ] Commit: `stage(4): task management`

## Stage 5 — Email notifications + scheduler
- [ ] `TaskReminderNotification`, `TaskDueNotification` (mail channel, sent to `$task->user`)
- [ ] `DispatchDueTaskNotifications` action (excludes completed tasks, stamps sent-at columns)
- [ ] `SendTaskNotifications` console command, registered `->twiceDaily(8, 20)`
- [ ] Decide `ShouldQueue` now that queue driver is confirmed (Stage 0 decision)
- [ ] Commit: `stage(5): reminder + due notifications`

## Stage 6 — Google Calendar sync
- [ ] `RefreshGoogleAccessToken`, `CreateGoogleCalendarEvent`,
      `UpdateGoogleCalendarEvent`, `DeleteGoogleCalendarEvent` actions — each returns
      early with no error if the user has no `google_refresh_token`
- [ ] Wire into `CreateTask`/`UpdateTask`/`DeleteTask`
- [ ] Commit: `stage(6): google calendar sync`

## Stage 7 — Dashboard
- [ ] `DashboardController@index` — today's tasks for `auth()->id()` only, ordered by `due_at`
- [ ] `dashboard.blade.php` view with quick "mark complete" per row
- [ ] Commit: `stage(7): dashboard`

## Stage 8 — Responsive pass
- [ ] Re-check every view (auth, categories, stakeholders, tasks, dashboard) at
      mobile/tablet/desktop widths; stakeholder table stacks or scrolls below `md`
- [ ] Commit: `stage(8): responsive design pass`

## Stage 9 — Pest test suite
- [ ] Feature tests: registration, login (username/email/Google), password change
      (with/without current password), category CRUD, stakeholder CRUD + search,
      task CRUD, reminder/due notification timing (`Notification::fake()` +
      `travelTo()`), completed-task exclusion, Calendar sync (mocked client) with and
      without a connected Google account, stakeholder picker search endpoint, dashboard scoping
- [ ] Optional unit tests: `CreateStakeholder`, `SetOrUpdatePassword`,
      `SearchStakeholders`, `DispatchDueTaskNotifications`
- [ ] `php artisan test` all green
- [ ] Commit: `stage(9): pest test suite`

## Stage 10 — README + final pass
- [ ] Write real `README.md` (what it does, tech stack, setup, features list)
- [ ] Manual end-to-end pass per the brief's checklist
- [ ] Commit + push: `stage(10): README and final polish`
