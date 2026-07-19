# AGENTS.md

Laravel 13 / PHP 8.3 app: a business-agnostic stakeholder repository (categories,
stakeholders, tasks with email + Google Calendar reminders). The **full build spec is
inlined at the bottom of this file** ("Full specification" section) and is also kept as
the standalone, separately-editable [stakeholder-repository-brief.md](stakeholder-repository-brief.md)
— if the two ever disagree, that standalone file is canonical; keep them in sync when
the spec changes. Stage-by-stage build progress and resume point:
[BUILD_PLAN.md](BUILD_PLAN.md) — always check that file's checkboxes and the "Decisions"
section before starting new work.

The agent-operational notes (architecture rules, environment quirks, gotchas, what's
built) come first; the full spec follows.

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

---

# Full specification (inline copy of stakeholder-repository-brief.md)

> Inline copy for convenience. Canonical version: [stakeholder-repository-brief.md](stakeholder-repository-brief.md). Keep in sync.

# Stakeholder Information Repository — Build Brief

## Purpose

A business-agnostic stakeholder information repository. Stakeholders (customers,
vendors, investors, regulators, partners, community contacts, etc.) are organized under
user-defined categories representing a field/area — categories are created by the
end user, not hardcoded, so the same app works for any type of business. The
application is authenticated: only logged-in users can manage the repository.

## Instructions for AI-Assisted Implementation (read this first)

This project should be built/modified with **Laravel Boost** connected — an official
MCP server from the Laravel team that gives an AI coding assistant live introspection
into the actual running app, instead of working blind from this brief alone.

- **If Boost isn't installed yet**, install it before doing anything else:
  ```
  composer require laravel/boost --dev
  php artisan boost:install
  ```
- **Before implementing or modifying any feature described below**, use Boost's tools
  to check the real state of the app first: inspect the actual database schema, read
  the current contents of the relevant model/controller files, list registered routes,
  and confirm installed package versions. Don't assume the app matches this brief
  exactly — once code exists, **the actual codebase is the source of truth, not this
  document**. This brief may be stale, or a prior implementation pass may have diverged
  from it slightly.
- **Use Boost's Laravel documentation/guideline tools** to write idiomatic code that
  matches this project's actual installed Laravel and PHP versions, rather than
  defaulting to generic or outdated patterns.
- **Keep changes scoped** to what's described in the specific section being
  implemented — don't restructure or "clean up" unrelated parts of the app as a side
  effect.
- If something in this brief conflicts with what Boost reports about the real app
  (e.g. a field name, a route name, an existing relationship), follow the real app and
  flag the discrepancy rather than silently overwriting working code.

## Stack

- Laravel 13, PHP 8.3, MySQL/MariaDB
- Laravel Breeze (auth scaffolding) + Tailwind CSS (ships with Breeze — use it for all
  views, including the stakeholder CRUD pages, for visual consistency)
- Laravel Socialite (Google OAuth, extended with Calendar scope — see Todo/Task section)
- Google Calendar API (via Google's PHP client or direct HTTP calls using the stored
  OAuth token) — for creating real calendar events
- Laravel's built-in Notification system (`mail` channel) — for reminder/due emails
- Laravel's task scheduler (`schedule:run` via cron/Task Scheduler), running **twice a
  day** (not every minute) — for checking and firing due reminders. This cadence is
  intentional: it works on nearly any host, including free tiers, at the cost of
  reminder precision (see the Scheduled command section below).
- Pest (testing)

## Environment Variables Needed

```
# Google OAuth + Calendar
GOOGLE_CLIENT_ID=
GOOGLE_CLIENT_SECRET=
GOOGLE_REDIRECT_URI=http://localhost:8000/auth/google/callback

# Mail (reminder/due emails) — any driver works, e.g. SMTP via Mailtrap for dev,
# a real provider (SES, Mailgun, Postmark, etc.) in production
MAIL_MAILER=smtp
MAIL_HOST=
MAIL_PORT=
MAIL_USERNAME=
MAIL_PASSWORD=
MAIL_FROM_ADDRESS=

# Queue (recommended: database driver is enough to start)
QUEUE_CONNECTION=database
```

## Architecture Rules (must follow throughout)

- **Controllers** (`app/Http/Controllers/`): HTTP layer only. Accept the request, run
  validation (`$request->validate()` or a Form Request class), call the relevant Action
  class, then return a view or redirect. No Eloquent writes and no business rules
  directly in a controller. Simple reads for `index()`/`show()` are the one exception.
- **Actions** (`app/Actions/`): all business logic lives here. One class per operation,
  one public method (`execute()`), takes plain data/models as parameters (not the
  `Request` object), returns a model instance or boolean. Framework-agnostic and
  independently testable.
- **Models** (`app/Models/`): Eloquent models only — `$fillable`, relationships, casts,
  simple accessors/scopes. No business logic.
- **Views** (`resources/views/`): Blade + Tailwind, one folder per resource, sharing a
  common layout. Every view must be responsive (see Responsive Design section).

## Authentication

### Requirements

- Users register with: name, **username** (unique), **email** (unique), password.
- Users can log in with **either username or email**, plus password. (Breeze's default
  login only accepts email — this needs a custom login check that looks up the user by
  username OR email before verifying the password.)
- Users can also sign up / log in via **Google** (Socialite):
  - If the Google account's email matches an existing user, log into that existing
    account (don't create a duplicate).
  - If no match, auto-create a new user: name and email from the Google profile, a
    generated unique username (e.g. slugified name + random suffix if taken), no
    password set.
- All stakeholder-management routes (`stakeholder-categories.*`, nested `stakeholders.*`)
  require the `auth` middleware.

### `users` table changes (on top of Breeze's default migration)

- Add `username` — string, unique, not null
- Make `password` **nullable** (Google-only users won't have one)
- Add `google_id` — string, nullable, unique (links a Google account to a user row)
- Add `google_token` — text, nullable (encrypted access token)
- Add `google_refresh_token` — text, nullable (encrypted refresh token — required to
  create Calendar events without the user being actively logged in via Google at that
  moment)
- Add `google_token_expires_at` — timestamp, nullable

To obtain a refresh token, the Google OAuth redirect must request offline access and the
`calendar.events` scope in addition to profile/email, e.g.:

```php
Socialite::driver('google')
    ->scopes(['https://www.googleapis.com/auth/calendar.events'])
    ->with(['access_type' => 'offline', 'prompt' => 'consent'])
    ->redirect();
```

### Password management

- **If the authenticated user's `password` column is null** (signed up via Google,
  never set one): the "change password" form must **not** ask for a current password —
  just let them set a new one directly and save it.
- **If the user already has a password set**: require the current password as normal
  before allowing a change (standard security practice — don't relax this case).
- Once a Google-only user sets a password for the first time, they can log in with
  either method going forward.

### Actions needed (auth)

- `RegisterUser` — creates a user from registration input
- `AuthenticateUser` — resolves a user by username-or-email, verifies password
- `HandleGoogleCallback` — find-or-create a user from the Google profile payload
- `SetOrUpdatePassword` — handles both "first password" and "change existing password"
  cases (decides internally whether current-password verification is required, based on
  whether the user currently has a password)

### Controllers needed (auth)

- Extend/adjust Breeze's `RegisteredUserController` and `AuthenticatedSessionController`
  to add the username field and username-or-email login, delegating the actual logic to
  the Actions above.
- `GoogleAuthController` — `redirect()` and `callback()` methods, delegates to
  `HandleGoogleCallback`.
- Extend Breeze's password-update controller so `update()` conditionally validates
  `current_password` only when the user already has a password, delegating to
  `SetOrUpdatePassword`.

## Responsive Design

- All views (auth pages and stakeholder-category/stakeholder CRUD pages) must be
  responsive using Tailwind's mobile-first utility classes and `sm:`/`md:`/`lg:`
  breakpoints.
- Stakeholder listing tables should not overflow on small screens — either stack each
  row as a card below the `md` breakpoint, or wrap the table in a horizontally
  scrollable container.
- Forms should be single-column on mobile and can move to multi-column layouts at
  `md:` and above.

## Data Scoping (important)

- **Stakeholders and Stakeholder Categories are shared** across every logged-in user —
  one common address book for the business. Any authenticated user can view/manage all
  of it; there is no `user_id`/owner column on `stakeholder_categories` or
  `stakeholders`, and no per-user filtering on those queries.
- **Tasks are private to the user who created them.** Every task query must be scoped
  to `auth()->id()` (see the Dashboard section and `TaskController`) — one user should
  never see another user's tasks.

## Entities & Relationship

`StakeholderCategory` **hasMany** `Stakeholder`
`Stakeholder` **belongsTo** `StakeholderCategory`

### `stakeholder_categories` table

| Field | Type | Notes |
|---|---|---|
| id | bigint | PK |
| name | string | required |
| description | text | nullable |
| timestamps | - | created_at, updated_at |

### `stakeholders` table

| Field | Type | Notes |
|---|---|---|
| id | bigint | PK |
| stakeholder_category_id | foreignId | FK -> stakeholder_categories.id, cascade on delete |
| name | string | required |
| organization | string | nullable |
| title | string | nullable |
| phone | string | required |
| email | string | nullable |
| address | text | nullable |
| likes | text | nullable |
| dislikes | text | nullable |
| expectations | text | nullable |
| requirements | text | nullable |
| influence_level | enum(low,medium,high) | default 'medium' |
| interest_level | enum(low,medium,high) | default 'medium' |
| communication_preference | string | nullable |
| notes | text | nullable |
| is_active | boolean | default true |
| timestamps | - | created_at, updated_at |

## Stakeholder Priority Score

A small, self-contained calculation feature — no new migration, no new user input. It's
derived entirely from `influence_level`/`interest_level`, which already exist on the
`stakeholders` table.

**Purpose:** give the owner an at-a-glance way to prioritize stakeholders, based on the
classic "Power-Interest Grid" from stakeholder management — someone with high influence
and high interest needs close, regular attention; someone low on both just needs
occasional monitoring.

**Why this is a Model accessor, not an Action:** the project's own architecture rule
explicitly allows "simple accessors/scopes" on Models. This calculation is a pure,
side-effect-free derivation from two fields already on the row being read — it doesn't
write anything and isn't invoked independently of "reading a stakeholder," so it belongs
on the Model, not in `app/Actions/`.

Add to `app/Models/Stakeholder.php`:

```php
use Illuminate\Database\Eloquent\Casts\Attribute;

protected function priorityScore(): Attribute
{
    return Attribute::make(
        get: fn () => $this->levelWeight($this->influence_level)
                    + $this->levelWeight($this->interest_level),
    );
}

protected function priorityQuadrant(): Attribute
{
    return Attribute::make(
        get: function () {
            $highInfluence = $this->influence_level === 'high';
            $highInterest  = $this->interest_level === 'high';

            return match (true) {
                $highInfluence && $highInterest  => 'Manage Closely',
                $highInfluence && !$highInterest => 'Keep Satisfied',
                !$highInfluence && $highInterest => 'Keep Informed',
                default                            => 'Monitor',
            };
        }
    );
}

private function levelWeight(string $level): int
{
    return match ($level) {
        'high' => 3,
        'medium' => 2,
        'low' => 1,
        default => 0,
    };
}
```

- `priority_score` — integer, range 2-6
- `priority_quadrant` — one of: `Manage Closely`, `Keep Satisfied`, `Keep Informed`,
  `Monitor`

**Where it surfaces:** a "Priority" column/badge on the stakeholder index view
(color-coded by quadrant, e.g. red/amber/blue/gray), and the quadrant label shown near
influence/interest on the show/edit view. Optional: sort the index by `priority_score`
descending — since it's a computed accessor rather than a real column, sort in PHP after
fetching (fine at this data scale) rather than in the SQL query.

**Testing (Pest unit tests, no HTTP layer needed):**
- `low` + `low` → score `2`, quadrant `Monitor`
- `high` + `high` → score `6`, quadrant `Manage Closely`
- `high` + `low` → score `4`, quadrant `Keep Satisfied`
- `low` + `high` → score `4`, quadrant `Keep Informed`
- `medium` + `medium` → score `4`, quadrant `Monitor` (medium never counts as "high" in
  the quadrant logic, even though it still contributes to the score)

## Search

- The stakeholder index page includes a search box matching against **name,
  organization, and phone** in a single query (partial match, case-insensitive).
- Encapsulate in `App\Actions\SearchStakeholders`: accepts an optional category scope
  and a search term, returns a paginated result set.
- Query shape:
  ```php
  Stakeholder::query()
      ->when($categoryId, fn ($q) => $q->where('stakeholder_category_id', $categoryId))
      ->when($term, fn ($q) => $q->where(function ($q) use ($term) {
          $q->where('name', 'like', "%{$term}%")
            ->orWhere('organization', 'like', "%{$term}%")
            ->orWhere('phone', 'like', "%{$term}%");
      }))
      ->paginate(15);
  ```

## Todo / Task Management

Tasks belong to the logged-in **owner** (the business user), not to a stakeholder — the
stakeholder link is optional context, not ownership. All notifications go to the owner's
own email, never to the stakeholder.

### `tasks` table

| Field | Type | Notes |
|---|---|---|
| id | bigint | PK |
| user_id | foreignId | the owner — FK -> users.id, cascade on delete |
| stakeholder_id | foreignId, nullable | optional FK -> stakeholders.id, null on delete |
| title | string | required |
| description | text | nullable |
| resource_url | string, nullable | link to an externally-stored resource (S3, Google Drive, etc.) — the app doesn't host the file, just the link |
| due_at | datetime | required — when the task is actually due |
| remind_before_minutes | unsigned integer, nullable | set per task, e.g. 30, 60, 1440 |
| reminder_sent_at | timestamp, nullable | set once the reminder email has been sent |
| due_notification_sent_at | timestamp, nullable | set once the "due now" email has been sent |
| google_calendar_event_id | string, nullable | id of the created Google Calendar event |
| is_completed | boolean | default false |
| timestamps | - | created_at, updated_at |

`reminder_sent_at` / `due_notification_sent_at` exist purely so the scheduled command
never sends the same email twice.

### Notifications (owner only)

Two Laravel Notification classes, both `mail` channel only, both sent to the
authenticated owner (`$task->user`), never to the stakeholder:

- `TaskReminderNotification` — sent once, `remind_before_minutes` before `due_at`
- `TaskDueNotification` — sent once, at `due_at` itself

### Scheduled command

`app/Console/Commands/SendTaskNotifications.php`, registered in `routes/console.php` (or
`app/Console/Kernel.php` on older Laravel) to run **twice daily** — e.g.
`->twiceDaily(8, 20)` for 8am and 8pm:

- Find **incomplete** tasks (`is_completed = false`) where
  `now() >= due_at - remind_before_minutes` and `reminder_sent_at` is null → send
  `TaskReminderNotification`, stamp `reminder_sent_at`.
- Find **incomplete** tasks where `now() >= due_at` and `due_notification_sent_at` is
  null → send `TaskDueNotification`, stamp `due_notification_sent_at`.
- A task marked complete before its reminder/due time fires must be excluded from both
  queries — no point reminding someone about a task they already finished.

**Precision trade-off (intentional):** because this only runs twice a day, a reminder
"fires" the next time the command runs *after* its threshold has already passed — not
at the exact minute the user requested. In practice this means `remind_before_minutes`
behaves more like "remind me on the same half-day the deadline is approaching" rather
than a precise countdown. This is a deliberate simplification to keep hosting cheap/free
and easy to deploy. If exact-to-the-minute reminders are ever needed later, the fix is
purely operational — switch the schedule to run every minute (`->everyMinute()`) on a
host that supports a persistent cron/worker — no change to the Action or data model is
required.

The command should delegate the actual "find and send" logic to an Action
(`DispatchDueTaskNotifications`) rather than containing business logic itself — the
command class should just call the Action. Both notification classes should implement
`ShouldQueue` so a large batch of due tasks doesn't block the scheduler itself; this
requires a configured queue driver (`database` is the simplest to start with —
`php artisan queue:table && php artisan migrate`, then run `php artisan queue:work` or
`queue:listen` alongside the scheduler). If the host can't run a persistent queue worker
either (common on free tiers), it's fine to skip `ShouldQueue` for now and send
synchronously — twice-daily batches are small enough that this won't be a problem.

### Timezones

`due_at` should be stored in UTC (Laravel's default) and displayed to the user in their
local timezone. For a single-business tool, the simplest approach is one app-wide
timezone set in `config/app.php` (`'timezone' => 'Asia/Dhaka'` or whichever is correct
for the business); a per-user timezone field on `users` is a reasonable later addition
if staff are spread across timezones, but isn't required for v1.

### Google Calendar sync

When a task is created (and has a `due_at`), create a real event on the owner's Google
Calendar using their stored OAuth token (refreshing it first via
`google_refresh_token` if expired):

- `RefreshGoogleAccessToken` — checks `google_token_expires_at`, and if expired, calls
  Google's token endpoint with `google_refresh_token` to get a fresh access token,
  updating the stored token + expiry. Called internally by the three actions below
  before every Calendar API request.
- `CreateGoogleCalendarEvent` — called from `CreateTask`, stores the returned event id
  on the task
- `UpdateGoogleCalendarEvent` — called from `UpdateTask` when `due_at`/`title` change,
  keeps the existing calendar event in sync
- `DeleteGoogleCalendarEvent` — called from `DeleteTask`, removes the calendar event too

**Important:** a user who registered with username/password and never connected Google
will have no `google_refresh_token`. In that case, skip Calendar sync entirely for their
tasks (no event created, no error thrown) — the task still works normally with email
notifications only. Every one of the three Calendar actions should check for a token
up front and simply return early if one isn't present.

Since this is a real Calendar event (not just an email), Google's own native event
reminders will also fire independently of the app's own email reminder — both are
intentional, not a duplicate to eliminate.

### Optional stakeholder link (searchable picker)

A task can optionally reference one `Stakeholder` via a searchable dropdown/typeahead —
search matches the stakeholder's **name, mobile (the existing `phone` column), or
email**. Reuse the `SearchStakeholders` Action behind a small JSON endpoint:

```php
Route::get('stakeholders/search', [StakeholderController::class, 'search'])
    ->name('stakeholders.search'); // returns JSON: id, name, phone, email
```

The task create/edit form uses a lightweight Alpine.js (or plain JS `fetch`) typeahead
component that queries this endpoint as the owner types, then sets a hidden
`stakeholder_id` input on selection. No separate category field is needed on the task
itself — a task's category is only ever reached indirectly, through its linked
stakeholder (`$task->stakeholder->category`), when a stakeholder is set.

### Dashboard

A dedicated `/dashboard` page (the default post-login landing page) shows the **owner's
own tasks due today** — `where('user_id', auth()->id())->whereDate('due_at', today())`,
ordered by `due_at` ascending, showing completion status and a quick "mark complete"
action per row.

## Routes

```php
// Breeze's default auth routes
require __DIR__.'/auth.php';

// Google OAuth
Route::get('auth/google/redirect', [GoogleAuthController::class, 'redirect'])->name('auth.google.redirect');
Route::get('auth/google/callback', [GoogleAuthController::class, 'callback'])->name('auth.google.callback');

// Authenticated area
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::resource('stakeholder-categories', StakeholderCategoryController::class);
    Route::resource('stakeholder-categories.stakeholders', StakeholderController::class)->shallow();
    Route::get('stakeholders/search', [StakeholderController::class, 'search'])->name('stakeholders.search');

    Route::resource('tasks', TaskController::class);
    Route::patch('tasks/{task}/complete', [TaskController::class, 'complete'])->name('tasks.complete');
});
```

## Actions Required (full list)

- Auth: `RegisterUser`, `AuthenticateUser`, `HandleGoogleCallback`, `SetOrUpdatePassword`
- Stakeholder Category: `CreateStakeholderCategory`, `UpdateStakeholderCategory`,
  `DeleteStakeholderCategory`
- Stakeholder: `CreateStakeholder`, `UpdateStakeholder`, `DeleteStakeholder`,
  `SearchStakeholders`
- Task: `CreateTask`, `UpdateTask`, `DeleteTask`, `CompleteTask`, `GetTodaysTasks`
- Notifications/Calendar: `DispatchDueTaskNotifications`, `RefreshGoogleAccessToken`,
  `CreateGoogleCalendarEvent`, `UpdateGoogleCalendarEvent`, `DeleteGoogleCalendarEvent`

## Controllers Required

- Breeze's auth controllers (extended for username + Google, as described above)
- `GoogleAuthController`
- `StakeholderCategoryController` — resource controller (index, create, store, edit,
  update, destroy)
- `StakeholderController` — resource controller, nested + shallow under
  `stakeholder-categories`; also exposes `search()` for the task's stakeholder picker
- `TaskController` — resource controller, plus a `complete()` action
- `DashboardController` — single `index()` action, shows today's tasks for the owner

## Views Required

```
resources/views/
├── layouts/
│   └── app.blade.php              (responsive, Tailwind)
├── auth/                          (Breeze defaults, extended with username field
│                                    + "Sign in with Google" button)
├── dashboard.blade.php            (today's tasks for the logged-in owner)
├── stakeholder-categories/
│   ├── index.blade.php
│   ├── create.blade.php
│   └── edit.blade.php
├── stakeholders/
│   ├── index.blade.php            (includes search box + Priority column/badge)
│   ├── create.blade.php
│   └── edit.blade.php             (shows priority_quadrant near influence/interest)
└── tasks/
    ├── index.blade.php
    ├── create.blade.php           (includes stakeholder typeahead picker,
    │                                due date/time, remind-before field,
    │                                resource URL field)
    └── edit.blade.php
```

## Validation Rules (reference)

**Registration**
- `name`: required, string, max:255
- `username`: required, string, max:255, unique:users,username, alpha_dash
- `email`: required, email, unique:users,email
- `password`: required, min:8, confirmed

**Password update**
- `current_password`: required **only if** the user already has a password set
  (custom rule/conditional validation, not a static rule string)
- `password`: required, min:8, confirmed, different from current

**StakeholderCategory**
- `name`: required, string, max:255
- `description`: nullable, string

**Stakeholder**
- `name`: required, string, max:255
- `organization`, `title`: nullable, string, max:255
- `phone`: required, string, max:30
- `email`: nullable, email, max:255
- `address`, `likes`, `dislikes`, `expectations`, `requirements`, `notes`: nullable, string
- `influence_level`, `interest_level`: required, in:low,medium,high
- `communication_preference`: nullable, string, max:100
- `is_active`: boolean

**Task**
- `title`: required, string, max:255
- `description`: nullable, string
- `resource_url`: nullable, url, max:2048
- `due_at`: required, date, after_or_equal:now (on create)
- `remind_before_minutes`: nullable, integer, min:0
- `stakeholder_id`: nullable, exists:stakeholders,id

## Testing Plan (Pest)

Feature tests:

- **Registration**: user can register with username/email/password; duplicate
  username/email rejected.
- **Login**: user can log in with username+password; user can log in with
  email+password; wrong password fails; unknown identifier fails.
- **Google login**: mock Socialite — first-time Google login creates a new user with no
  password; a second Google login with the same email logs into the same existing
  user rather than creating a duplicate.
- **Password change**: a user with no password (Google-only) can set one without
  supplying a current password; a user with an existing password must supply the
  correct current password to change it, and is rejected with the wrong one.
- **StakeholderCategory CRUD**: create, list, update, delete; validation errors surface
  correctly; guest is redirected to login.
- **Stakeholder CRUD**: create/list/update/delete scoped to a category; validation
  errors surface correctly; guest is redirected to login.
- **Priority score/quadrant** (unit test, no HTTP): the five influence/interest
  combinations listed in the Stakeholder Priority Score section above all return the
  expected `priority_score` and `priority_quadrant`.
- **Search**: searching by name returns the matching stakeholder; searching by
  organization returns matches; searching by phone returns matches; an unrelated term
  returns an empty result set.
- **Task CRUD**: create/list/update/delete a task, with and without a linked
  stakeholder; validation errors surface correctly; guest is redirected to login.
- **Task reminders** (use `Notification::fake()` and time travel via `travelTo()`):
  running the command before the reminder threshold is crossed sends nothing; running
  it once the threshold has been crossed (i.e. simulating one of the twice-daily runs)
  sends exactly one `TaskReminderNotification` to the task's owner and stamps
  `reminder_sent_at`; running it again does not send a second one.
- **Task due notification**: same pattern — sends exactly one `TaskDueNotification` at
  `due_at`, never twice.
- **Completed tasks are skipped**: a task marked complete before its reminder/due time
  arrives never triggers either notification, even after the scheduled command runs.
- **Calendar sync without a connected Google account**: a task created by a user with no
  `google_refresh_token` does not throw an error and simply has no
  `google_calendar_event_id` set.
- **Google Calendar sync** (mock the Calendar API client — do not hit the real API in
  tests): creating a task with a `due_at` triggers `CreateGoogleCalendarEvent` and
  stores the returned event id; updating the task's `due_at` triggers
  `UpdateGoogleCalendarEvent`; deleting the task triggers `DeleteGoogleCalendarEvent`.
- **Stakeholder picker search endpoint**: searching by name, mobile, or email each
  return the expected stakeholder in the JSON response.
- **Dashboard**: only shows tasks due today belonging to the authenticated owner — a
  task due tomorrow, or belonging to another user, does not appear.

Optional unit tests: exercise `CreateStakeholder`, `SetOrUpdatePassword`,
`SearchStakeholders`, and `DispatchDueTaskNotifications` Actions directly, without going
through HTTP, to confirm the business logic in isolation.

## Build Checklist

- [ ] `php artisan breeze:install blade` (or the Blade + Tailwind stack) and run
      `npm install && npm run build`
- [ ] Add `username`, nullable `password`, and `google_id` to the users migration
- [ ] Install Socialite (`composer require laravel/socialite`), configure Google
      credentials in `.env` and `config/services.php`
- [ ] `php artisan make:model StakeholderCategory -mcr`
- [ ] `php artisan make:model Stakeholder -mcr`
- [ ] Fill in both migrations per the schema above; `php artisan migrate`
- [ ] Add `hasMany`/`belongsTo` relationship methods to both models
- [ ] Add `priorityScore()`/`priorityQuadrant()` accessors (+ `levelWeight()` helper) to
      `app/Models/Stakeholder.php`; add the Priority column/badge to the stakeholder
      index view and the quadrant label to the show/edit view; write the five Pest unit
      test cases
- [ ] Create all Actions listed above in `app/Actions/`
- [ ] Extend Breeze auth controllers for username login + Google; build
      `GoogleAuthController`
- [ ] Build `StakeholderCategoryController` and `StakeholderController`, delegating to
      their Actions
- [ ] Update the Google OAuth redirect to request `access_type=offline`, `prompt=consent`,
      and the `calendar.events` scope; store `google_token`, `google_refresh_token`,
      `google_token_expires_at` on the user
- [ ] `php artisan make:model Task -mcr`; fill in the `tasks` migration per the schema
      above; `php artisan migrate`
- [ ] Add `belongsTo(User)` and `belongsTo(Stakeholder)` (nullable) relationships to Task
- [ ] Create `TaskReminderNotification` and `TaskDueNotification` (mail channel)
- [ ] (Optional, only if the host supports a persistent worker) Set
      `QUEUE_CONNECTION=database`, run `php artisan queue:table && php artisan migrate`,
      mark both Notification classes `ShouldQueue`, and run `php artisan queue:work`
      alongside the scheduler. On a free host without worker support, skip this and
      send notifications synchronously instead.
- [ ] Set the app's timezone in `config/app.php` to match the business's location
- [ ] Create the `DispatchDueTaskNotifications` Action (excluding completed tasks) and
      the `SendTaskNotifications` console command; register it to run **twice daily**
      (e.g. `->twiceDaily(8, 20)`), not every minute
- [ ] Create `RefreshGoogleAccessToken`, `CreateGoogleCalendarEvent`,
      `UpdateGoogleCalendarEvent`, `DeleteGoogleCalendarEvent` Actions (each skipping
      cleanly if the user has no `google_refresh_token`); wire the Create/Update/Delete
      ones into `CreateTask`/`UpdateTask`/`DeleteTask`
- [ ] Build `TaskController` (incl. `complete()`) and `DashboardController`
- [ ] Build the stakeholder-search JSON endpoint and the JS typeahead component used on
      the task form
- [ ] Register all routes (auth + Google + stakeholder resources + tasks + dashboard,
      auth-gated)
- [ ] Build all views, confirming responsiveness at mobile/tablet/desktop widths
- [ ] Write the Pest feature tests listed above; add the optional Action unit tests
- [ ] Manual end-to-end pass: register, log in both ways, change password both ways
      (with and without existing password), full stakeholder CRUD, search, create a task
      linked to a stakeholder, confirm the Calendar event and both reminder emails fire
      at the right times, confirm the dashboard shows only today's tasks
