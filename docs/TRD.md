# TRD: Technical Requirements Document

Companion to `PRD.md`. Read `DATABASE_SCHEMA.md` for tables and `APP_FLOW.md` for flows.

## 1. Architecture

Single Laravel monolith. No separate frontend app.

```
Browser (citizen)  --> Laravel (Blade + Livewire public pages)
Browser (admin)    --> Laravel (Filament panel at /admin)
                         |
                         +-- Services (domain logic)
                         +-- Queue worker (mail, reminders)
                         +-- Scheduler (cron)
                         +-- MySQL
                         +-- Private disk (uploads)
```

Why: one codebase, one deploy, fastest to build, simplest to host on a government server.

## 2. Stack

| Layer | Choice |
|---|---|
| Language | PHP 8.3+ |
| Framework | Laravel 12 |
| Admin | Filament (latest stable compatible with Laravel 12; install with composer and follow its docs) |
| Public UI | Blade + Livewire 3 + Alpine.js, Tailwind CSS |
| DB | MySQL 8 (utf8mb4) |
| Queue | Database driver first (switch to Redis later if needed) |
| Mail | Laravel Mail, SMTP configured by env |
| Tests | Pest |
| Code style | Laravel Pint |
| Static analysis | Larastan (level 5 to start) |
| Fonts | Inter and Noto Sans Devanagari (self-host or Google Fonts) |

## 3. Project structure

```
app/
  Enums/                 MeetingType, RequestStatus, PreferenceState, UserRole
  Models/                AppointmentRequest, RequestPreference, Appointment, SlotRule,
                         BlockedDate, Purpose, EmailOtp, SlotProposal, AuditLog, SiteSetting
  Services/
    SlotAvailabilityService.php
    OtpService.php
    AppointmentRequestService.php     (create request + preferences)
    AppointmentDecisionService.php    (approve / suggest / reject / cancel / complete)
    RefNumberService.php
    AuditLogger.php
    Meet/MeetLinkProvider.php         (interface)
    Meet/ManualMeetLinkProvider.php   (v1)
    Meet/GoogleCalendarMeetProvider.php (v1.1)
  Http/
    Controllers/Public/               LandingController, BookingController, StatusController, ProposalController
    Requests/                         StoreAppointmentRequestRequest, SendOtpRequest, VerifyOtpRequest
  Livewire/Public/                    BookingForm, SlotPicker, StatusLookup
  Filament/
    Resources/                        AppointmentRequestResource, SlotRuleResource, BlockedDateResource,
                                      PurposeResource, UserResource
    Pages/                            SiteSettings, CalendarPage
    Widgets/                          StatsOverview, TodayAppointments, PendingRequests
  Notifications/ (or Mail/)           OtpMail, RequestReceivedMail, ApprovedMail, SuggestedMail,
                                      RejectedMail, CancelledMail, ReminderMail
  Console/Commands/                   SendReminders1d, SendReminders2h, PruneOtps
  Policies/
resources/
  views/public/  views/mail/  lang/hi/  lang/en/
tests/Feature/  tests/Unit/
docs/
```

## 4. Core services

### 4.1 SlotAvailabilityService

```
getSlots(date, meetingType): Collection<Slot{start,end,status,reason}>
isSlotFree(date, start, end): bool
nextFreeSlots(meetingType, fromDate, limit): Collection<Slot>
```

Algorithm for `getSlots`:
1. Reject if date is before `now + min_lead_hours` (default 24) or after `now + max_advance_days` (default 30). Return empty with reason.
2. Load active `slot_rules` for weekday + meeting type.
3. Generate slots from each rule: start at `start_time`, step = `duration_min + buffer_min`, stop when `start + duration > end_time`.
4. Remove slots that overlap a `blocked_dates` row (full-day, or time range; row's `meeting_type` null means both).
5. Mark slots taken if any `appointments` row on that date overlaps (any meeting type, because there is one DC).
6. Apply `max_per_day` from the rules: if booked count for that type and date has reached the cap, mark all remaining slots full.
7. Return each slot with `status = free | taken | blocked | full | past` and a human reason key for the UI.

Admin override bypasses steps 1, 2 and 6 (never step 5) and sets `appointments.is_override = true`.

### 4.2 OtpService

- `send(email, ip)`: throttle (60 s per email, 5 per hour per email, 20 per hour per IP). Generate 6 digits with `random_int`. Store `Hash::make(otp)`. Expires in 5 minutes. Queue `OtpMail`.
- `verify(email, otp)`: latest unexpired, unverified row. Max 3 attempts, then invalidate. On success set `verified_at`, return a short-lived signed token (10 minutes) bound to the email. The booking form must submit that token.
- Never log OTPs. In local env, `OTP_LOG_FALLBACK=true` may write to the log for testing only.

### 4.3 AppointmentRequestService

Single DB transaction:
1. Validate OTP token matches email.
2. Enforce max 2 active requests per email.
3. Create `appointment_requests` with `ref_no` from `RefNumberService` (per-year counter, locked with `lockForUpdate`).
4. Create 2 to 3 `request_preferences` rows. Validate again server-side that each date+time is a real free slot.
5. Store the upload (if any) on the private disk.
6. Dispatch `RequestReceivedMail` after commit.
7. Write audit log (actor = system).

### 4.4 AppointmentDecisionService

All methods run in a transaction, call `AuditLogger`, and dispatch mail after commit.

- `approve(request, date, start, end, ?preferenceId, ?meetLink, ?location)`:
  lock the day's appointments (`lockForUpdate`), re-check `isSlotFree`, insert the appointment. The unique key `(slot_date, start_time)` is the final guard. Catch the duplicate-key error and return "slot just taken". Set the chosen preference `accepted`, others `released`. Status `approved`.
- `suggest(request, date, start, end, reason)`: create `slot_proposals` row with a signed-URL token and 48-hour expiry. Status `reschedule_suggested`.
- `respondToProposal(token, accept)`: accept calls `approve` internally. Decline sets status back to `pending` with a note.
- `reject(request, reason)`: reason required.
- `cancel(request, by)`: free the slot, notify.
- `complete(appointment)` / `markNoShow(appointment)`.

### 4.5 MeetLinkProvider

```php
interface MeetLinkProvider {
    public function createFor(Appointment $appointment): ?array; // ['link' => ..., 'event_id' => ...]
}
```
v1 binds `ManualMeetLinkProvider` (returns null; admin fills the field). v1.1 binds `GoogleCalendarMeetProvider` using OAuth for the office Google account and Calendar `events.insert` with `conferenceData.createRequest` and `conferenceDataVersion=1`.

## 5. Routes

Public:

| Method | Path | Purpose |
|---|---|---|
| GET | `/` | Landing |
| GET | `/book` | Booking form |
| POST | `/book/otp/send` | Send email OTP (throttled) |
| POST | `/book/otp/verify` | Verify OTP |
| GET | `/book/slots?date=&type=` | Available slots JSON (throttled) |
| POST | `/book` | Submit request |
| GET | `/book/done/{ref}` | Confirmation (signed) |
| GET | `/status` | Lookup form |
| POST | `/status` | Lookup by ref + email |
| POST | `/status/{ref}/cancel` | Cancel (needs lookup session) |
| GET | `/proposal/{token}` | Signed link: accept or decline |
| POST | `/proposal/{token}` | Submit response |
| GET | `/lang/{locale}` | Switch hi/en |

Admin: Filament at `/admin`.

## 6. Security

- Filament auth for admin. Roles via `users.role`; policies on every resource and action. Staff cannot reject or override.
- CSRF on all forms. Livewire handles its own.
- Validation only through FormRequest classes. Never trust the client for slot validity.
- Rate limits via `RateLimiter`: OTP, slot lookup (60/min/IP), booking submit (5/hour/IP), status lookup (10/hour/IP).
- Honeypot field and a minimum fill time on the booking form. Optional CAPTCHA later.
- Uploads: PDF, JPG, PNG only, max 5 MB, stored on a private disk with random names, served only through an authenticated admin route.
- Status lookup requires both Request ID and the email on the request. Generic error on mismatch.
- Signed URLs for proposal links and confirmation page.
- Security headers (HSTS, X-Content-Type-Options, frame-ancestors none, a CSP suited to the used scripts).
- Do not expose sequential database IDs publicly. Use `ref_no`.
- Mask email and mobile in logs and in the admin list where full value is not needed.
- Personal data: collect only what the form needs, define a retention period (default 12 months, confirm with office), and follow applicable data-protection requirements of the hosting body.

## 7. Time and locale

- `config/app.php`: `timezone = 'Asia/Kolkata'`, `locale = 'hi'`, `fallback_locale = 'en'`.
- Store dates and times as local IST `DATE` and `TIME` columns (one office, one timezone). Timestamps (`created_at`) follow Laravel defaults.
- All UI strings through `lang/hi/*.php` and `lang/en/*.php`. No hardcoded text in Blade.
- Format dates for display in `d M Y` with Hindi month names when locale is `hi`.

## 8. Queue and scheduler

- Queue connection `database`. Run `php artisan queue:work --tries=3 --backoff=60` under Supervisor.
- Scheduler entry in `routes/console.php`:
  - `reminders:send-1d` daily at 17:00
  - `reminders:send-2h` every 15 minutes
  - `otp:prune` daily
  - `proposals:expire` hourly
- Reminder commands must be idempotent using `reminded_1d_at` and `reminded_2h_at`.

## 9. Environment variables

```
APP_NAME="DC Dhanbad Appointments"
APP_URL=
APP_TIMEZONE=Asia/Kolkata
DB_CONNECTION=mysql
QUEUE_CONNECTION=database
MAIL_MAILER=smtp
MAIL_HOST= MAIL_PORT= MAIL_USERNAME= MAIL_PASSWORD= MAIL_ENCRYPTION=
MAIL_FROM_ADDRESS= MAIL_FROM_NAME="उपायुक्त कार्यालय, धनबाद"
BOOKING_MIN_LEAD_HOURS=24
BOOKING_MAX_ADVANCE_DAYS=30
BOOKING_MAX_ACTIVE_PER_EMAIL=2
OTP_TTL_MINUTES=5
OTP_MAX_ATTEMPTS=3
OTP_LOG_FALLBACK=false
UPLOAD_MAX_KB=5120
MEET_PROVIDER=manual
```

## 10. Concurrency and integrity

- Final authority against double-booking is the unique index `appointments(slot_date, start_time)`.
- Overlap check at application level protects slots of different lengths (in-person 15 min vs video 10 min).
- Use transactions plus `lockForUpdate` on approve.
- Proposal acceptance re-checks availability and fails gracefully.

## 11. Testing

Pest feature and unit tests. Minimum cases:

- SlotAvailability: weekday rules, buffer, blocked full day, blocked range, taken slot, daily cap, past/too-far dates, cross-type conflict.
- OTP: expiry, attempts, throttle, hashing, token binding.
- Booking: preferences 1 and 2 required, preference 3 optional, same date rejected, invalid slot rejected, max active per email.
- Approve: success, race (second approve of same slot fails), other preferences released.
- Suggest, accept, decline, expiry.
- Cancel and reminders idempotency.
- Policies: staff vs super admin.
- Status lookup mismatch returns generic error.

## 12. Deployment

- One server: Nginx + PHP-FPM + MySQL + Supervisor (queue) + cron (`* * * * * php artisan schedule:run`).
- `php artisan optimize` on deploy. HTTPS mandatory.
- Daily database backup and weekly backup of the private upload disk.
- Zero-downtime is not required. Maintenance mode during deploy is acceptable.
- Health check route `/up` (Laravel default).

## 13. Observability

- Laravel log (daily channel). Failed jobs table with an admin-visible count.
- Audit log table for business events (separate from the technical log).
