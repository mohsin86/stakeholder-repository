# Stakeholder Information Repository — User Guide

This guide explains each feature of the app: why it exists, how it works, and what
every field on every form is actually for. It's the same page for every logged-in
user — nothing here is specific to your account. It's also rendered directly inside
the app (Profile menu → **User Guide**), so this file is the single source of truth —
edit it here and the in-app page picks up the change automatically.

---

## 1. Getting Started — Login & Signup

### Why this exists
The repository holds sensitive business contact information, so every page requires
being logged in. Two ways in are supported so you're never locked out: a normal
password-based account (checked against either your username or your email), or one
click via Google — useful if you'd rather not manage another password.

### How it works
- **Sign up** with your name, a username, an email, and a password.
- **Log in** using either your username or your email, plus your password — the app
  doesn't care which one you type, both work.
- **"Sign in with Google"** logs you in (or creates an account automatically on first
  use) using your Google account. Accounts created this way have no password set until
  you choose to add one (see the next section).

### Try it now — demo account
| Field | Value |
|---|---|
| Username or Email | `demo` (or `demo@example.com`) |
| Password | `demo1234` |

The login page has a **"Use demo account"** button that fills these in for you. This
account already has all six demo categories, stakeholders, and tasks described below.

---

## 2. Changing Your Password

### Why this exists
People who signed up via Google never set a password, so a normal "enter your old
password to change it" form would lock them out of ever setting one. This feature
handles both cases correctly.

### How it works
- If you already have a password: you must enter your **current password** before
  setting a new one — standard security practice, unchanged.
- If you signed up via Google and never set a password: the form skips asking for a
  current password entirely — you just type your new one twice (with confirmation) and
  save. From then on, you can log in either way.

---

## 3. Stakeholder Categories

### Why this exists
Every business organizes the people/organizations it deals with differently. Rather
than the app forcing a fixed list (e.g. "Customer", "Vendor"), you define your own
categories — a field/area relevant to *your* business. This keeps the app usable for
any kind of business, not just one type.

### How it works
Categories are **shared** — every logged-in user sees and can manage the same list,
since it's one common address book for the business. There's no "my categories" vs.
"your categories."

### Field reference
| Field | What it is | What it's for |
|---|---|---|
| Name | Short label, e.g. "Vendors" | How the category shows up everywhere in the app (lists, dropdowns) |
| Description | Free text, optional | Extra context on what belongs in this category, for anyone else using the repository |

### How to add one
1. Go to **Categories**.
2. Click **New Category**.
3. Enter a name (required) and description (optional).
4. Save.

### Demo data
The demo account ships with six categories: **Vendors, Investors, Employees,
Partners, Regulators, Community** — deliberately spanning very different kinds of
relationships to show the same fields working for all of them.

---

## 4. Stakeholders

### Why this exists
This is the core of the app — a structured record of everyone who matters to the
business: what they expect, what they like/dislike, how influential they are, and how
to reach them. Having this in one searchable place beats scattered notes, spreadsheets,
or someone's memory.

### How it works
Each stakeholder belongs to **exactly one category** and stores contact info plus
relationship context. "Influence" and "interest" let you see at a glance who needs
close, regular attention versus who just needs to be kept informed.

### Field reference
| Field | What it is | What it's for |
|---|---|---|
| Name | Required | Who this record is about |
| Organization | Optional | The company/institution they represent, if any |
| Title | Optional | Their role at that organization (e.g. "Compliance Officer") |
| Phone | Required | Primary contact number |
| Email | Optional | Primary contact email |
| Address | Optional, free text | Physical/mailing address, if relevant |
| Likes | Optional, free text | Things this stakeholder responds well to — useful before a meeting or outreach |
| Dislikes | Optional, free text | Things to avoid — the flip side of Likes |
| Expectations | Optional, free text | What they expect from the business in this relationship |
| Requirements | Optional, free text | Concrete obligations (e.g. "30-day payment terms", "quarterly filing") |
| Influence Level | Low / Medium / High, defaults to Medium | How much impact this stakeholder can have on the business if unmanaged |
| Interest Level | Low / Medium / High, defaults to Medium | How closely they're paying attention / how invested they are |
| Communication Preference | Optional, free text | How they prefer to be reached (e.g. "Email", "Phone", "In-person") |
| Notes | Optional, free text | Anything else worth remembering that doesn't fit the fields above |
| Active | Yes/No checkbox, defaults to Yes | Marks a stakeholder as no longer current without deleting their history — inactive stakeholders stay in the list but are flagged |

### How to search
Use the search box on the Stakeholders list — it matches against **name, organization,
or phone number**, so you can find someone even if you only remember one of those.

### How to add one
1. Go to a **Category**, then **New Stakeholder**.
2. Fill in name and phone (required); everything else is optional but recommended.
3. Pick influence level and interest level.
4. Save.

### Demo data
One stakeholder per demo category:

| Category | Name | Organization | Influence | Interest |
|---|---|---|---|---|
| Vendors | David Okafor | Northbridge Supplies | Medium | Medium |
| Investors | Sarah Chen | Meridian Capital | High | High |
| Employees | James Whitfield | Operations Department | Medium | High |
| Partners | Elena Petrova | Skyline Alliance Partners | High | Medium |
| Regulators | Maria Lopez | City Trade Bureau | High | Low |
| Community | Tomas Rivera | Riverside Community Council | Medium | Medium |

### Priority (Power-Interest grid)

Each stakeholder gets an automatic **priority**, derived from their Influence and
Interest levels — you don't enter it, it's calculated. It's based on the classic
Power-Interest grid from stakeholder management: someone high on both needs close,
regular attention; someone low on both just needs occasional monitoring.

- **Priority score** — a number from 2 to 6 (each level scores low = 1, medium = 2,
  high = 3, added together). Higher = more important to actively manage.
- **Priority quadrant** — a colour-coded label shown as a badge on the stakeholder
  list and edit page:

| Quadrant | When | Colour | What it means |
|---|---|---|---|
| Manage Closely | High influence **and** high interest | Red | Your most important stakeholders — engage them fully |
| Keep Satisfied | High influence, but not high interest | Amber | Keep them happy; don't overload them with detail |
| Keep Informed | High interest, but not high influence | Blue | Keep them in the loop; they care but hold less sway |
| Monitor | Everyone else (incl. medium/medium) | Gray | Minimal effort — check in occasionally |

Note: only **High** counts as "high" for the quadrant, so a Medium/Medium stakeholder
still scores 4 but sits in **Monitor**. On the Stakeholders list you can **sort by
priority** (high to low) to see who needs attention first.

---

## 5. Tasks (To-Dos)

### Why this exists
Knowing about a stakeholder isn't enough — you need to actually follow up with them.
Tasks are the "do something about it" layer: a reminder system that emails you (the
owner, never the stakeholder) and optionally puts the deadline on your Google Calendar
too, so nothing about a key relationship slips through the cracks.

### How it works
Tasks are **private** — you only ever see your own, never anyone else's. A task can
optionally link to one stakeholder if it's actually about them; if you connected your
Google account, the task also becomes a real event on your Google Calendar (Google's
own reminders fire too, in addition to this app's emails).

### Field reference
| Field | What it is | What it's for |
|---|---|---|
| Title | Required | What the task is |
| Description | Optional, free text | More detail than fits in the title |
| Linked Stakeholder | Optional, searched by name/phone/email | Ties the task to who it's about; leave blank for tasks that aren't stakeholder-specific |
| Due At | Required, date + time | When it's actually due |
| Remind Before (minutes) | Optional number, e.g. 60, 1440 | How long before Due At you want the reminder email — see the timing note below |
| Resource URL | Optional link | If the task needs supporting documents, upload them anywhere you like (Google Drive, Dropbox, etc.) and paste the link here — the app doesn't store files itself |
| Completed | Checkbox / "Mark Complete" button | Marking a task complete stops any reminder or due email that hasn't fired yet from ever being sent |

**Note on reminder timing:** the reminder check runs **twice a day** (not every
minute), so think of "remind before" as "sometime in the same half-day window" rather
than an exact-to-the-minute alert. This is a deliberate trade-off to keep the app
cheap/easy to host.

### How to add one
1. Go to **Tasks → New Task**.
2. Enter a title and due date/time (both required).
3. Optionally: search for and select a stakeholder, set a reminder lead time, add a
   description, and paste a resource URL.
4. Save. If your Google account is connected, the event appears on your calendar
   automatically.

### Demo data
One task per demo stakeholder, each linked to them:

| Title | Linked Stakeholder | Remind Before |
|---|---|---|
| Renew vendor contract | David Okafor (Vendors) | 3 days |
| Send Q3 investor update | Sarah Chen (Investors) | 1 day |
| Conduct quarterly performance review | James Whitfield (Employees) | 1 day |
| Schedule quarterly partnership review | Elena Petrova (Partners) | 2 days |
| Submit quarterly compliance filing | Maria Lopez (Regulators) | 2 days |
| Prepare annual community impact report | Tomas Rivera (Community) | 3 days |

---

## 6. Dashboard

### Why this exists
When you log in, you shouldn't have to go hunting for what's due today — it should just
be the first thing you see.

### How it works
The dashboard shows only **your own** tasks due today (other users' tasks aren't
shown), ordered by time, with a one-click "Mark Complete" button on each.

---

## Quick Reference: Feature Summary

| Feature | Purpose in one line |
|---|---|
| Login/Signup (username, email, or Google) | Flexible, secure access without forcing everyone through the same method |
| Stakeholder Categories | Business-defined groupings so the app fits any industry |
| Stakeholders | The core contact + relationship record for everyone that matters to the business |
| Search | Find a stakeholder fast by name, organization, or phone |
| Tasks | Turn stakeholder knowledge into action, with email + Calendar reminders |
| Resource URL on tasks | Link out to externally-stored documents instead of hosting files in-app |
| Dashboard | See what's due today the moment you log in |
| This guide | One reference page, linked from your profile menu, explaining every field |
