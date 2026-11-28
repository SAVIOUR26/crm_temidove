# Temidove CRM

Two systems for Temidove Smart Solutions, sharing one schema design but
not one database — student inquiries, batch enrollment, and monthly
fee payment tracking, replacing a PHP dashboard and a set of
hand-maintained Excel payment trackers:

- **`lib/`** — the original offline-first Windows desktop app (Flutter
  + local SQLite). Single PC, admin-gated login.
- **`web/`** — a multi-role (Admin/CEO, Manager, Secretary, Instructor)
  online web app (plain PHP + MySQL), plus a student self-service
  portal, intended for **crm.temidove.com**. See
  **[web/CLAUDE.md](./web/CLAUDE.md)** for its own architecture notes —
  phase 1 is built but not yet deployed or smoke-tested against a live
  database.

Full project context, architecture decisions, and current build status
for the desktop app are in **[CLAUDE.md](./CLAUDE.md)**. Analysis of
the two legacy systems both apps replace is in
**[legacy/NOTES.md](./legacy/NOTES.md)**.

## Quick start (desktop app, `lib/`)

```bash
flutter pub get
dart run build_runner build --delete-conflicting-outputs
flutter run -d windows
```

## Status

**Desktop app (`lib/`)**: Core v1 feature set is built: a dashboard
overview, department/batch/student drill-down, student detail with
payment history, payment reminders + recording, admin-gated login (an
admin account added on first run controls who else gets access), a
full modern UI/branding pass, and both legacy-data import paths (Excel
batch trackers and CSV exports of the old PHP app's tables) commit to
the database. Reports/export is deliberately deferred — see "Current
state" in `CLAUDE.md` for the full picture and open questions to
confirm with the client before shipping.

**Web app (`web/`)**: Phase 1 built (staff + student login, dashboards,
course/class/student/staff CRUD, enrollment + payment recording) — see
"Current state (phase 1)" in `web/CLAUDE.md` for exactly what's done,
what's deferred, and open questions for the client (notably: the
mockups' per-student "progress %" and daily class timetable aren't
things either legacy system or the desktop app ever tracked, so phase 1
doesn't fabricate them). Not yet deployed anywhere or tested against a
live MySQL database.

## CI

Every push to `main` builds a single Windows installer
(`TemidoveCRM-Setup.exe`, via `.github/workflows/build-windows.yml`),
downloadable from the Actions tab. Pushing a version tag (e.g.
`v0.1.0`) additionally publishes a GitHub Release with the installer
attached. The web app has no CI/deploy workflow yet.

