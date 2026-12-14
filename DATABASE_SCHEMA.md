# Database and Backend Schema

Database: MySQL 8, charset `utf8mb4`, collation `utf8mb4_unicode_ci`. Timezone IST.
Full migration code for tables 1-10 is in `DB_MIGRATIONS.md`. Table 11 (`slot_proposals`) is new and its migration is at the end of this file. Create it as an extra migration after `appointments`.

## 1. ERD

```mermaid
erDiagram
    users ||--o{ appointments : assigned_by
    users ||--o{ audit_logs : acts
    users ||--o{ blocked_dates : created_by
    purposes ||--o{ appointment_requests : has
    appointment_requests ||--|{ request_preferences : has
    appointment_requests ||--o| appointments : becomes
    appointment_requests ||--o{ slot_proposals : receives
    appointment_requests ||--o{ audit_logs : logs
    request_preferences ||--o| appointments : chosen_as
```

## 2. Tables

| # | Table | Purpose |
|---|---|---|
| 1 | `users` (+ `role`, `is_active`) | Admin and staff (Filament) |
| 2 | `purposes` | Reasons for meeting (Hindi and English names) |
| 3 | `email_otps` | Hashed email OTPs |
| 4 | `slot_rules` | When slots are open, per weekday and meeting type |
| 5 | `blocked_dates` | Leave, tour, meetings |
| 6 | `appointment_requests` | The citizen's request |
| 7 | `request_preferences` | Preference 1, 2, 3 (date + time) |
| 8 | `appointments` | The confirmed slot |
| 9 | `audit_logs` | Who did what |
| 10 | `site_settings` | Landing page content (key/value) |
| 11 | `slot_proposals` | Admin's suggested alternative slot and citizen's response |

## 3. Key columns and constraints

**appointment_requests**
- `ref_no` unique, format `DCD-YYYY-NNNNN` (yearly counter).
- `meeting_type`: `in_person` | `video`.
- `status`: `pending`, `approved`, `reschedule_suggested`, `rejected`, `cancelled`, `completed`, `no_show`.
- `email`, `mobile`, `name` required. `email_verified_at` set when OTP verified.
- `is_priority`, `priority_note`, `admin_remark`.
- Index `(status, created_at)`, index `(email, mobile)`.

**request_preferences**
- `priority` 1-3. Unique `(appointment_request_id, priority)`.
- Unique `(appointment_request_id, preferred_date)` so dates differ.
- `preferred_start` required. `preferred_end` derived from slot.
- `state`: `open` | `accepted` | `released`.
- Application rule: priority 1 and 2 rows must exist for every request.

**appointments**
- `appointment_request_id` unique (one appointment per request).
- **Unique `(slot_date, start_time)`**: DC has one calendar, so no two appointments may start at the same time.
- Overlap beyond the same start is prevented by `SlotAvailabilityService` in a locked transaction.
- `meeting_link`, `google_event_id`, `link_expires_at` for video. `location`, `token_no` for in person.
- `is_override`, `assigned_by`, `reminded_1d_at`, `reminded_2h_at`.

**slot_rules**: `meeting_type`, `weekday` (0 Sunday to 6 Saturday), `start_time`, `end_time`, `duration_min`, `buffer_min`, `max_per_day`, `is_active`. Several rows may exist for one weekday and type.

**blocked_dates**: `block_date`, optional `from_time`/`to_time` (both null means full day), optional `meeting_type` (null means both).

**email_otps**: `email`, `otp_hash`, `attempts`, `expires_at`, `verified_at`, `ip_address`.

**audit_logs**: `user_id` nullable (null for system or citizen), `appointment_request_id`, `action`, `old_values`, `new_values`, `ip_address`, `created_at`.

## 4. Enums (PHP backed enums)

```php
enum MeetingType: string { case InPerson = 'in_person'; case Video = 'video'; }
enum RequestStatus: string {
    case Pending = 'pending'; case Approved = 'approved';
    case RescheduleSuggested = 'reschedule_suggested'; case Rejected = 'rejected';
    case Cancelled = 'cancelled'; case Completed = 'completed'; case NoShow = 'no_show';
}
enum PreferenceState: string { case Open = 'open'; case Accepted = 'accepted'; case Released = 'released'; }
enum UserRole: string { case SuperAdmin = 'super_admin'; case Staff = 'staff'; }
enum ProposalResponse: string { case Pending = 'pending'; case Accepted = 'accepted'; case Declined = 'declined'; case Expired = 'expired'; }
```

## 5. Allowed status transitions

| From | To |
|---|---|
| pending | approved, reschedule_suggested, rejected, cancelled |
| reschedule_suggested | approved, pending, cancelled |
| approved | cancelled, completed, no_show |
| rejected, cancelled, completed, no_show | none (final) |

Enforce in `AppointmentDecisionService` only. Do not set `status` directly elsewhere.

## 6. Reference number

`RefNumberService::next()`: inside a transaction, `SELECT MAX(...)` for the current year with `lockForUpdate`, increment, zero-pad to 5 digits. Alternative: a small `ref_counters(year, last_number)` table. Keep the unique index as the safety net.

## 7. Seed data

- Purposes: शिकायत / Complaint, भूमि संबंधी / Land matter, प्रमाणपत्र / Certificate, अन्य / Other.
- Slot rules (sample, editable from admin): in person Monday-Friday 11:00-13:00 (15 min, 5 min buffer); video Monday-Friday 15:00-17:00 (10 min, 5 min buffer).
- Site settings keys: `dc_name`, `dc_designation`, `dc_photo`, `intro_hi`, `intro_en`, `office_address`, `office_email`, `office_phone`.
- One `super_admin` user created from env (`ADMIN_EMAIL`, `ADMIN_PASSWORD`) in a seeder; password never committed.

## 8. Retention and privacy

- Delete or anonymise requests and uploads after the agreed retention period (default 12 months, confirm with the office) using a scheduled command.
- `audit_logs` kept longer than request data but without document contents.
- Uploads stored on a private disk, never in `public/`.
- Do not store raw OTPs, passwords or Meet host credentials in the database.

## 9. Indexes summary

`appointment_requests(ref_no unique)`, `(status, created_at)`, `(email, mobile)`;
`request_preferences(unique request+priority)`, `(unique request+date)`, `(preferred_date)`;
`appointments(unique slot_date+start_time)`, `(slot_date, meeting_type)`;
`slot_rules(meeting_type, weekday, is_active)`; `blocked_dates(block_date)`;
`email_otps(email)`; `audit_logs(appointment_request_id, created_at)`;
`slot_proposals(token unique)`, `(appointment_request_id, response)`.

## 10. Migration for table 11: slot_proposals

```php
// 2026_12_15_000011_create_slot_proposals_table.php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('slot_proposals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('appointment_request_id')->constrained()->cascadeOnDelete();
            $table->string('meeting_type', 20);
            $table->date('slot_date');
            $table->time('start_time');
            $table->time('end_time');
            $table->text('reason')->nullable();
            $table->string('token', 64)->unique();
            $table->string('response', 20)->default('pending'); // pending|accepted|declined|expired
            $table->timestamp('expires_at');
            $table->timestamp('responded_at')->nullable();
            $table->foreignId('proposed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['appointment_request_id', 'response']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('slot_proposals');
    }
};
```

## 11. Model notes

- Cast enum columns to the enums above.
- `AppointmentRequest hasMany RequestPreference`, `hasOne Appointment`, `hasMany SlotProposal`, `belongsTo Purpose`.
- Scope helpers: `scopeActive()` (pending, approved, reschedule_suggested), `scopePriorityFirst()`.
- Never expose `id` publicly; route-bind on `ref_no` for public pages.
- Use `$fillable` explicitly. No `$guarded = []`.
