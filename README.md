# Stakeholder Repository

**Live demo:** [stakeholder-repository.onrender.com](https://stakeholder-repository.onrender.com)
Log in with **`demo`** / **`demo1234`** (or click **"Use demo account"** on the login
page) — the account already has sample categories, stakeholders, and tasks loaded, so
there's something to look at immediately. *Free-tier hosting: the first request after
a period of inactivity can take ~30-60s to wake the server.*

## What this is

Most CRMs assume a fixed shape for who you deal with — "Contacts," "Leads,"
"Accounts." Real relationship management rarely fits one mold: a small business
might need to track vendors, investors, employees, community contacts, and
regulators side by side, each with a different reason for mattering.

**Stakeholder Repository is a business-agnostic stakeholder tracker.** Instead of
hardcoding categories, *you* define them — Vendors, Investors, Community, or
whatever fits — and every stakeholder record captures the same rich relationship
context regardless of category: contact info, likes/dislikes, expectations,
requirements, and how much influence and interest they hold. That last part
auto-calculates a **Power-Interest priority score**, so it's immediately visible
who needs closely-managed attention versus who just needs to be kept in the loop.

Knowing about a stakeholder isn't the same as following up with them, so the app
pairs that address book with a private task list per user — reminders fire by
email on a schedule, and if you connect Google, the same task becomes a real
Calendar event too. Nothing here requires a specific industry or team size; it's
built to be the shared foundation for however *your* business defines the people
and organizations that matter to it.

## Why it's useful

- **One shared source of truth.** Every logged-in user works from the same
  address book — no more "who has the latest spreadsheet."
- **Fits any business, out of the box.** Categories are user-defined, not
  hardcoded, so the same install works for a nonprofit tracking donors and
  regulators or a startup tracking investors and vendors.
- **Turns knowledge into follow-through.** Stakeholder context (expectations,
  preferences, priority) lives next to the tasks that act on it, with automatic
  email reminders and optional Calendar sync — so relationships don't go cold
  just because no one remembered to check in.
- **Prioritization built in, not bolted on.** The Power-Interest score is
  calculated from data you're already entering, not a separate exercise.

## Tech Stack

- Laravel 13, PHP 8.3, MySQL/MariaDB (SQLite for automated tests)
- Laravel Breeze (Blade + Tailwind CSS) for authentication scaffolding
- Laravel Socialite for Google OAuth (extended with the Calendar scope)
- Google Calendar API via direct HTTP calls (no `google/apiclient` dependency)
- Laravel Notifications (mail channel) for task reminder/due emails
- Laravel's task scheduler, running twice daily, for reminder/due checks
- Alpine.js (ships with Breeze) for the task form's stakeholder typeahead
- Pest for testing

## Setup

Requires PHP 8.3+, Composer, Node/npm, and a MySQL/MariaDB server (or just use
SQLite — see below).

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Edit `.env`:
- `DB_*` — defaults to MySQL (`DB_DATABASE=stakeholder-repository`, `root`/no
  password). To use SQLite instead, set `DB_CONNECTION=sqlite` and create an empty
  `database/database.sqlite` file — no other `DB_*` values are needed.
- `MAIL_*` — defaults to `MAIL_MAILER=log`, so reminder emails land in
  `storage/logs/laravel.log` instead of a real inbox. To send for real, set
  `MAIL_MAILER=resend` and add a `RESEND_API_KEY` from
  [resend.com/api-keys](https://resend.com/api-keys). Resend delivers over
  HTTPS rather than SMTP, which avoids the blocked outbound SMTP ports common
  on hosts like Render. Until you verify your own sending domain,
  `MAIL_FROM_ADDRESS` must be `onboarding@resend.dev`.
- `GOOGLE_CLIENT_ID` / `GOOGLE_CLIENT_SECRET` — from a Google Cloud project with
  the Calendar API enabled and an OAuth consent screen configured. Leave blank to
  develop without Google login/Calendar sync — both features no-op cleanly
  without credentials.

```bash
php artisan migrate
npm install
npm run build
```

Run the app (`php artisan serve`) plus, for reminder/due emails and Calendar sync
to actually fire, the scheduler and — since notifications are queued — a queue
worker:

```bash
php artisan schedule:work    # runs SendTaskNotifications twice daily (8am/8pm)
php artisan queue:work       # sends the queued reminder/due emails
```

On a host that can't run a persistent worker (e.g. some free tiers), drop
`ShouldQueue` from `App\Notifications\TaskReminderNotification`/
`TaskDueNotification` and notifications will send synchronously instead —
twice-daily batches are small enough that this is fine.

### Tests

```bash
php vendor/bin/pest
```

Runs entirely against an in-memory SQLite database (`phpunit.xml`), independent
of whatever `DB_CONNECTION` your `.env` uses for local development.

## Features

- **Authentication** — register/login with a username or email plus password,
  or sign in with Google (auto-links to an existing account by email, or creates
  a new one with a generated username and no password). Google-only users can
  set a password later without supplying a "current" one; users who already have
  a password must confirm it to change it.
- **Stakeholder categories** — user-defined groupings (e.g. "Vendors",
  "Investors"), shared across all logged-in users. Full CRUD.
- **Stakeholders** — contact and relationship details per stakeholder (contact
  info, influence/interest level, likes/dislikes, expectations, requirements,
  communication preference, notes, active status), a top-level page filterable
  by category, with cascade delete on the category. Full CRUD, responsive
  listing, per-page size control.
- **Priority score (Power-Interest grid)** — influence and interest level
  auto-calculate a 2-6 priority score and a color-coded quadrant label (Manage
  Closely / Keep Satisfied / Keep Informed / Monitor), with an optional
  sort-by-priority on the stakeholder list.
- **Search** — the stakeholder index searches name/organization/phone/email; a
  lightweight JSON endpoint (matching name/phone/email) powers a typeahead picker
  elsewhere in the app.
- **Tasks** — private per-user to-dos, optionally linked to a stakeholder via a
  searchable picker, with a due date/time, an optional reminder lead time, and an
  optional external resource link.
- **Reminders** — a twice-daily scheduled job emails the task owner a reminder
  before the due time and a notice when it's due, each sent exactly once.
- **Google Calendar sync** — when a task's owner has connected Google, creating,
  updating (title/due date changes), or deleting a task keeps a matching event on
  their primary Google Calendar in sync. Tasks work normally with email-only
  reminders for users who haven't connected Google.
- **Dashboard** — the post-login landing page shows the current user's own tasks
  due today, with a one-click "mark complete."
- **In-app User Guide** — a field-by-field reference (what each field is, what
  it's for) rendered from a markdown file, linked from the profile menu, with
  collapsible sections.

## Deploying to Render

PHP/Laravel isn't one of Render's native runtimes, so this deploys as a **Docker**
web service. The repo ships a [`Dockerfile`](Dockerfile) and a
[`render.yaml`](render.yaml) Blueprint.

### Quick start

1. Generate an app key locally and copy the output:
   ```bash
   php artisan key:generate --show
   ```
2. In Render: **New → Blueprint**, point it at this repo. It creates the web
   service plus a free Postgres database and wires the `DB_*` vars automatically.
3. When prompted, paste `APP_KEY`. After the first deploy, set `APP_URL` to the
   assigned URL (e.g. `https://stakeholder-repository.onrender.com`).

Migrations run automatically on container start (`php artisan migrate --force`).

### Things worth knowing

- **Port** — Render routes traffic to `$PORT` (default 10000) on `0.0.0.0`; the
  container binds to it. Don't hardcode port 80.
- **HTTPS behind the proxy** — Render terminates TLS at its edge and forwards
  plain HTTP to the container, so `bootstrap/app.php` calls
  `$middleware->trustProxies(at: '*')`. Without it Laravel ignores
  `X-Forwarded-Proto`, emits `http://` asset URLs on an HTTPS page, and the
  browser blocks them as mixed content — the site loads completely unstyled.
  Also set `APP_URL` to the `https://` URL so links generated outside a request
  (e.g. in reminder emails) use the right scheme.
- **Assets** — `public/build` is gitignored, so the Dockerfile has a Node stage
  that runs `npm run build`. Without it, every page fails with
  "Vite manifest not found."
- **Seeding / getting data in** — the container runs migrations but only seeds
  when `SEED_DEMO_DATA=true`, which the Blueprint sets. That creates the demo
  account (`demo` / `demo1234`) plus its sample categories, stakeholders and
  tasks; without it there is no user to log in as. The seeders use
  `updateOrCreate`, so re-running on each boot is idempotent. Set it to `false`
  once you have real accounts.

  You don't need to copy your local database up — the local data *is* this
  seed. If you ever do need to move real rows from local MySQL to Render
  Postgres, don't use `mysqldump` (its SQL dialect isn't Postgres-compatible);
  point a local `.env` at Render's **External Database URL** and copy through
  Eloquent, or use `pgloader`.
- **PHP version** — the base image must be 8.3+; `composer.json` requires `^8.3`.
- **Database** — the Blueprint uses Postgres (`pdo_pgsql` is compiled in, as is
  `pdo_mysql` if you'd rather attach an external MySQL). Search uses `ILIKE` on
  Postgres so it stays case-insensitive.
- **Queued email** — both notification classes implement `ShouldQueue`, and this
  single service runs no queue worker, so the Blueprint sets
  `QUEUE_CONNECTION=sync` to send them inline. If you switch it back to
  `database`, you **must** also add a Background Worker running
  `php artisan queue:work`, or reminder emails will silently never send.
- **Reminders need a scheduler.** Nothing calls the scheduler in the web
  container. Add a Render **Cron Job** service using the same Dockerfile, set to
  `0 8,20 * * *` (the app runs in UTC), with the command:
  ```bash
  php artisan schedule:run
  ```
  Or call the command directly: `php artisan app:send-task-notifications`.
- **Ephemeral disk** — sessions and cache are set to the `database` driver
  because the container filesystem doesn't persist. Logs go to `stderr` so they
  appear in Render's log viewer.
- **Free instances sleep** after inactivity, so the first request can be slow.
- **Mail** — sends via **Resend** over HTTPS, because Render blocks outbound SMTP
  ports. Set `RESEND_API_KEY` when Render prompts for it. Keep
  `MAIL_FROM_ADDRESS=onboarding@resend.dev` until you've verified your own
  domain in Resend, or delivery is rejected.
- **Google** — OAuth and Calendar sync stay disabled and no-op cleanly until
  real credentials are set.

## Project Documentation

- [stakeholder-repository-brief.md](stakeholder-repository-brief.md) — the full
  original build spec (schema, validation rules, architecture rules, testing plan).
- [BUILD_PLAN.md](BUILD_PLAN.md) — stage-by-stage build log with decisions made
  and why, useful for understanding the history of specific choices.
- [AGENTS.md](AGENTS.md) — architecture rules and environment notes for anyone
  (human or AI) picking up further work on this codebase.
