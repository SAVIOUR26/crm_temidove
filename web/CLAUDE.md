# Temidove CRM (online) — web app handoff

Read the repo root `CLAUDE.md` and `legacy/NOTES.md` first — this folder
is the **online, multi-role web version** of the same Temidove CRM
project the Flutter desktop app (`lib/`) already implements offline.
This file covers only what's specific to `web/`.

## Relationship to the Flutter desktop app

These are two **separate, disconnected** systems sharing one design
(schema concepts, business rules) but not one database:

- `lib/` — offline-first Windows desktop app, local SQLite, single PC
  per install. Still works independently; nothing here changes it.
- `web/` — this folder. Online, multi-role (Admin/CEO, Manager,
  Secretary, Instructor), plain PHP + MySQL, **the single online
  source of truth for the data it holds** — no offline-first/sync
  concerns, so (unlike the Flutter schema) this uses plain
  AUTO_INCREMENT ints, not UUIDs, and has no `isDeleted`/sync columns.
- The repo root `CLAUDE.md` mentions a long-term plan for a Laravel
  sync API on the client's Contabo VPS to eventually connect the two.
  **Not built, not started.** If that's ever picked up, it sits between
  these two systems, not inside either one. Don't assume it exists.
- Business logic (payment schedule generation, "overdue" computed at
  read time rather than stored, the `Batches`/named-cohort concept) is
  deliberately **ported, not reinvented** — see `lib/database/daos/payment_dao.dart`
  for the original source of truth if a rule here looks inconsistent
  with it.

## What this is

Plain PHP + MySQL, no framework, no build step, FTP-deployable — same
stack and conventions as `temidove.com` (the client's other property;
if you're picking this up cold, skim that repo's `CLAUDE.md` too, since
several patterns here were copied from it on purpose for consistency:
`includes/db.php`/`auth.php`/`functions.php` shape, CSRF-on-every-POST,
extension-less URLs via `.htaccess`, the design tokens in
`assets/css/style.css`).

Intended to be deployed to **crm.temidove.com**.

## Two separate actor types, one app

- **Staff** (`staff` table) — `admin`, `manager`, `secretary`,
  `instructor`. Log in at `/login`, land in `/app/*`.
- **Students** (`students` table) — log in at `/student/login`, land in
  `/student/*`. A student has no portal access until
  `password_hash` is set, which happens via a portal-invite link
  (`/app/student-portal-invite` generates it, `/student/set-password`
  consumes it) — same token-hash-in-`password_resets` pattern as
  temidove.com's password reset, reused here for both actor types via
  `password_resets.actor_type`/`actor_id`.
- `includes/auth.php` keeps these in separate session keys
  (`staff_id` vs `student_id`) so logging into one clears the other —
  a browser is never "logged in as both" at once.
- **Role gating**: `require_role(array $roles)` — pass the roles
  *besides* admin that may access a page; admin always passes
  regardless of what's listed. `require_role([])` means admin-only.
  The nav itself (`includes/app-header.php`'s `$allNavItems`) filters
  by the same role lists, but the gating that actually matters is in
  each page/handler file, not the nav — the nav hiding a link is not
  access control, don't rely on it alone.
- Instructors are scoped to **their own** batches/students: every
  instructor-facing query filters by
  `batches.instructor_staff_id = <their id>`
  (see `app/batches.php`, `app/students.php`, `app/student-detail.php`'s
  ownership check). If you add a new instructor-visible page, replicate
  that filter — there's no role check that does this for you
  automatically.

## Database

See `web/schema.sql` (fresh installs) — translates
`lib/database/database.dart` to MySQL:
`departments` → `batches` (the named-cohort concept — instructor +
level + cycle + fee) → `students` enroll via `enrollments` → `payments`
is a generated schedule, one row per month of the batch's duration.
Plus `staff`, `reminder_log`, `password_resets`, `activity_log` (feeds
every dashboard's "Recent Activity" panel — call `log_activity()` from
`includes/functions.php` whenever you add an action worth surfacing
there).

`payment_effective_status()` and `generate_payment_schedule()` in
`includes/functions.php` are the ported core business logic — read the
comments there before touching either; `'overdue'` is **never stored**,
always computed from `due_date` vs today, matching the Flutter app's
`PaymentDao.effectiveStatus`.

## Current state (phase 1)

Built: staff login (all 4 roles) + student portal login, a single
role-aware `/app/dashboard` (one file, branches by role — the mockups
show 4 *visually* distinct dashboards, but they're one app with
role-based rendering and access control on shared data, not 4 parallel
apps; that's the correct way to build this, not a shortcut), Courses
(`departments`) CRUD, Classes (`batches`) CRUD, Students CRUD +
detail/enroll/payment-recording, Staff CRUD (admin-only), a Payments
due/overdue/paid list, and the student portal (login, set-password,
read-only payment schedule per enrollment).

**Deliberately deferred to phase 2** — raise these with the client
before building, they need real decisions, not assumptions:

1. **"Progress" / "roadmap %"** — the mockups show per-student and
   per-instructor completion percentages ("68% In Progress", "Course
   Progress 72%"). Neither the old PHP app nor the Flutter app ever
   tracked this — there's no curriculum/milestone/attendance concept
   anywhere to compute a real percentage from. Phase 1 substitutes
   **payment collection rate** (collected ÷ expected) wherever the
   mockup shows a progress bar, which is honest but is **not** the same
   metric the client's mockup implies. Ask: should "progress" be
   attendance-based, syllabus-milestone-based, or something else
   entirely? This needs a real schema addition once answered.
2. **Daily class timetable** — the mockups show "08:00-10:00 English
   Level 2". Neither legacy system nor the Flutter schema tracks a
   time-of-day schedule, only `batches.cycle_start`/`duration_months`.
   Phase 1's "Upcoming Classes" lists batches, not time slots.
3. **Manager and Instructor dashboards** exist (role-branched inside
   the one `/app/dashboard`) but are thinner than the mockups — no
   charts beyond the payment-collection progress bars, no
   attendance/milestone views (see #1).
4. **Reports/export** — explicitly deferred in the Flutter app too
   (see root `CLAUDE.md`). Still not built here.
5. **Reminders** (WhatsApp `wa.me` links, `reminder_log`) — the table
   exists but nothing generates or sends a reminder yet. Port
   `lib/features/reminders/reminder_service.dart`'s approach once
   prioritized.
6. **The "offer 1/2/3" question** from `legacy/NOTES.md` was never
   resolved in the Flutter build either — still open here.
7. **Mail** — no PHP `mail()`/SMTP wiring. Portal invite links are
   generated and shown to staff to share manually (WhatsApp/SMS), not
   emailed — same low-budget-first philosophy as the reminder design
   in the Flutter app. `crm.temidove.com` may not even have mail
   configured yet; don't assume it does.
8. **This hasn't been deployed or smoke-tested against a live MySQL
   database yet** — only `php -l` linted. Before handing to the client:
   run `schema.sql` against a real database, log in as the seeded
   admin, and click through registering a student, creating a class,
   enrolling, and recording a payment.

## Deploy

Not yet wired up — no FTP deploy workflow exists for this folder yet
(unlike `temidove.com`, which has `.github/workflows/ftp-deploy.yml`).
When ready to actually deploy to `crm.temidove.com`, that'll need: the
client creating the subdomain in their hosting cPanel (pointed at this
`web/` folder, or wherever it ends up on the server), a MySQL database
+ `schema.sql` imported, `config.php` created from
`config.example.php`, and a new FTP deploy workflow + repo secrets
(same pattern as `temidove.com`'s, not copy-pasteable as-is since it's
a different repo/credentials).
