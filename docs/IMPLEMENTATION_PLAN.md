# Implementation Plan

Build in small, testable phases. Finish and verify one phase before starting the next. Each phase lists tasks, then **Done when** (acceptance criteria). Day estimates are for one experienced Laravel developer working with an AI agent.

Read first: `PRD.md`, `TRD.md`, `DATABASE_SCHEMA.md`, `APP_FLOW.md`, `UI_UX_BRIEF.md`, `AGENTS.md`.

## How to work with Antigravity (suggested)

1. Put `AGENTS.md` and `CLAUDE.md` in the repo root and the rest in `docs/`.
2. Start every task with: "Read AGENTS.md and the docs it points to. Task: <phase task>. First give a short plan, then implement, then run tests."
3. One task or one small group of tasks per prompt. Review the diff before moving on.
4. After each phase run `composer test` and `./vendor/bin/pint`, then commit.
5. If the agent proposes something that conflicts with the docs, the docs win. Update the docs only on purpose.

---

## Phase 0: Project setup (0.5 day)

- [ ] `composer create-project laravel/laravel dc-appointments` (Laravel 12), set up Git.
- [ ] Configure `.env`: MySQL, `APP_TIMEZONE=Asia/Kolkata`, locale `hi`, fallback `en`, `QUEUE_CONNECTION=database`.
- [ ] Install Filament and create the admin panel at `/admin` (follow current Filament docs).
- [ ] Install Pest, Pint, Larastan. Add composer scripts `test`, `lint`, `analyse`.
- [ ] Tailwind + Livewire + Alpine for public pages. Add fonts (Inter, Noto Sans Devanagari).
- [ ] Add `docs/` and `AGENTS.md`.

**Done when:** `php artisan serve` shows the Laravel welcome page, `/admin` login page loads, `composer test` passes with the default example test.

## Phase 1: Database and models (1 day)

- [ ] Create all migrations from `DB_MIGRATIONS.md` (tables 1-10) and table 11 from `DATABASE_SCHEMA.md`.
- [ ] Create enums, models, casts, relationships, factories.
- [ ] Seeders: purposes, default slot rules, site settings, super admin from env.
- [ ] `RefNumberService`.

**Done when:** `php artisan migrate:fresh --seed` runs cleanly; model factory tests create a request with 2 preferences; unique constraints are covered by a test (duplicate `(slot_date, start_time)` fails; duplicate preference date fails).

## Phase 2: Slot availability engine (1.5 days)

- [ ] `SlotAvailabilityService` with `getSlots`, `isSlotFree`, `nextFreeSlots` as in `TRD.md` section 4.1.
- [ ] Config values: min lead hours, max advance days.
- [ ] Unit and feature tests for all cases listed in `TRD.md` section 11.

**Done when:** all availability tests pass, including blocked range, buffer, daily cap, and cross-type conflict.

## Phase 3: Public landing and booking form (3 days)

- [ ] Layout, header, footer, language switcher (`/lang/{locale}`), `lang/hi` and `lang/en` files.
- [ ] Landing page from `site_settings` (photo, name, intro). Match `UI_UX_BRIEF.md` section 4.1.
- [ ] `OtpService`, `SendOtpRequest`, `VerifyOtpRequest`, OTP mail, throttles.
- [ ] Livewire `BookingForm` and `SlotPicker` (date then time; disabled with reasons).
- [ ] `AppointmentRequestService`, `StoreAppointmentRequestRequest` (prefs 1 and 2 required, 3 optional, distinct dates, server-side slot validation).
- [ ] Optional upload to private disk.
- [ ] Confirmation page and `RequestReceivedMail` with Request ID.
- [ ] Honeypot, rate limits.

**Done when:** a citizen can complete the full flow on a 390 px screen in Hindi and English; feature tests cover happy path, invalid OTP, expired OTP, duplicate dates, invalid slot, max active requests; emails appear in the log or Mailpit.

## Phase 4: Admin panel core (3 days)

- [ ] Roles and policies (`super_admin`, `staff`).
- [ ] `SlotRuleResource`, `BlockedDateResource`, `PurposeResource`, `UserResource`, `SiteSettings` page.
- [ ] `AppointmentRequestResource`: list with filters and search, priority-first sort, detail view.
- [ ] Preference panel in detail view with live free/taken/blocked chips and "N other requests prefer this slot".
- [ ] Dashboard widgets: stats, today's appointments, pending list.

**Done when:** admin can configure rules and see a request with accurate slot statuses; staff cannot access restricted actions (policy tests).

## Phase 5: Decisions and notifications (3 days)

- [ ] `AppointmentDecisionService`: approve, suggest, reject, cancel, complete, no-show, with transition guard.
- [ ] Filament actions: Approve (select preference or other slot, Meet link or location), Suggest alternative, Reject (reason required), Mark completed, Mark no-show, Cancel.
- [ ] Mails: approved, suggested, rejected, cancelled.
- [ ] `ProposalController` with signed links for accept or decline.
- [ ] `AuditLogger` on every action, audit view in request detail.
- [ ] Override flag with reason.
- [ ] Concurrency test: two approvals of the same slot, only one succeeds.

**Done when:** every transition in `DATABASE_SCHEMA.md` section 5 works and illegal ones are rejected; emails queue and send; audit rows exist for each action.

## Phase 6: Status tracking, reminders, calendar (2 days)

- [ ] Public status lookup (Request ID + email), timeline, cancel, "resend my Request IDs".
- [ ] Join button active 10 minutes before video slots.
- [ ] Reminder commands (1 day, 2 hours) and `proposals:expire`, `otp:prune`, scheduler entries.
- [ ] Admin calendar page (day and week).
- [ ] Reports: counts by status, purpose, day; CSV export.

**Done when:** reminder commands are idempotent (tested), status page shows correct state for each status, calendar displays appointments by type.

## Phase 7: Hardening and polish (2 days)

- [ ] Accessibility pass (labels, focus, contrast, keyboard) per `UI_UX_BRIEF.md` section 6.
- [ ] Security headers, CSP, error pages (404, 419, 429, 500) in Hindi and English.
- [ ] Larastan clean, Pint clean, tests green, add missing tests.
- [ ] Performance: eager loading, indexes confirmed with `EXPLAIN` on list queries.
- [ ] Seed realistic demo data for staging.
- [ ] README with setup, env, and run instructions.

**Done when:** checklist below passes on staging.

## Phase 8: Deployment and launch (1-2 days)

- [ ] Server setup: Nginx, PHP-FPM, MySQL, Supervisor for queue worker, cron for scheduler, HTTPS.
- [ ] SMTP with SPF/DKIM configured for the sender domain.
- [ ] Backups (DB daily, uploads weekly) and restore test.
- [ ] Production `.env`, `php artisan optimize`, create real super admin.
- [ ] Office training: 30-minute walkthrough, one-page admin guide.
- [ ] Pilot with real requests for one week, collect feedback.

**Done when:** pilot users complete bookings end to end, office confirms slot rules and wording.

## Phase 9 (v1.1, after launch)

- Google Calendar API auto Meet links (`GoogleCalendarMeetProvider`).
- SMS OTP and SMS notifications (NIC gateway if available) via a driver.
- QR check-in for in-person.
- Camera/mic test page for video.
- Retention cleanup command and policy.

---

## Release checklist

- [ ] All tests pass, Pint and Larastan clean.
- [ ] A citizen can book in Hindi and English on a phone.
- [ ] Preferences 1 and 2 enforced both in the UI and on the server.
- [ ] Two simultaneous approvals cannot double-book (tested).
- [ ] Emails arrive (not in spam) from the real sender domain.
- [ ] Admin can add blocked dates and slot rules without code changes.
- [ ] Staff cannot reject, override or change settings.
- [ ] Uploads are not publicly accessible by URL.
- [ ] OTPs are hashed and never logged in production.
- [ ] Backups run and restore was tested.
- [ ] DC photo, name and text approved by the office.
- [ ] Retention period and privacy notice confirmed with the office.

## Rough timeline

About 15-18 working days for v1 including hardening and deployment. Phases 3 and 5 carry the most risk; protect time for them.
