# PRD: DC Dhanbad Appointment Booking System

Version 1.0 | Status: Ready for build | Owner: Vikash Goswami

## 1. Summary

A web system where citizens request an appointment with the Deputy Commissioner (DC) of Dhanbad, either in person or by video call. Each request carries two mandatory date+time preferences and one optional third. The DC office (admin) reviews requests and confirms one slot, suggests an alternative, or rejects with a reason. Citizens are notified by email and can track the request with a Request ID.

## 2. Problem

- Citizens have no clear, trackable way to ask for time with the DC.
- Offices handle requests through phone, paper and walk-ins, so slots collide and nothing is recorded.
- A single requested date often fails because the DC's schedule changes. Citizens then get no answer or must start again.

## 3. Goals

1. One simple online path to request a meeting (in person or video).
2. Admin can review all requests and assign a slot in one or two clicks.
3. Fewer failed requests, because every request offers at least two alternative date+time options.
4. No double-booking. The DC is one person, so one appointment per time.
5. Easy for non-technical users: Hindi first, English available, works well on a phone.
6. Every decision is logged (who approved, rescheduled, rejected, and why).

## 4. Non-goals (v1)

- Payments, document verification, case management.
- SMS and WhatsApp notifications (email only in v1; design must allow adding SMS later).
- Multiple officers' calendars (only the DC in v1; schema keeps the door open).
- Native mobile apps.
- Auto-generated Google Meet links (v1: admin pastes the link; v1.1: Calendar API).

## 5. Users and roles

| Role | Who | Can do |
|---|---|---|
| Citizen | Anyone, no account | Submit request, verify email by OTP, track status, cancel, accept or decline a suggested slot |
| Staff | Office clerk | View requests, add notes, suggest slots, mark attendance (cannot reject or override) |
| Super Admin | DC / PA | Everything: approve, reject, reschedule, override rules, manage slot rules, blocked dates, purposes, site settings, users |

## 6. User stories

**Citizen**
- C1: I can see the DC's photo and a short introduction on a landing page and press "Book Appointment".
- C2: I choose In-Person or Video Call first.
- C3: I verify my email with a 6-digit OTP so the office knows the request is real.
- C4: I give my name, mobile, purpose and a short description, and optionally upload a document.
- C5: I must give Preference 1 and Preference 2 (each a date and a time), and may give Preference 3.
- C6: I get a Request ID by email immediately.
- C7: I can check status with Request ID + email, without logging in.
- C8: When approved I receive date, time and place (in person) or the Meet link (video).
- C9: If the office suggests another time, I can accept or decline from the email link.
- C10: I can cancel before the appointment.
- C11: I get reminders one day and two hours before.

**Admin**
- A1: I see a dashboard: today's appointments, pending, approved, completed.
- A2: I open a request and see all preferences, each marked free, taken or blocked.
- A3: I approve a preference in one click, or choose any other free slot.
- A4: I can suggest an alternative slot with a reason, or reject with a reason.
- A5: For video, I add the Meet link when approving.
- A6: I can define slot rules per weekday and meeting type (for example, in person 11:00-13:00 and 17:00-18:00).
- A7: I can block dates or time ranges (leave, tour, meetings).
- A8: I can override rules for an urgent case. The override is logged.
- A9: I can mark a request as priority (elderly, disabled, urgent).
- A10: I can mark completed or no-show.
- A11: I can edit the landing page photo, name and introduction without code.

## 7. Functional requirements

| ID | Requirement |
|---|---|
| FR-01 | Landing page with DC photo, name, designation, introduction, "Book Appointment" and "Check Status" buttons. Content editable from admin. |
| FR-02 | Request form with: meeting type, email + OTP, name, mobile, purpose, description, preferences, optional document. |
| FR-03 | Email OTP: 6 digits, expires in 5 minutes, max 3 attempts, resend after 60 seconds, stored hashed. |
| FR-04 | Preference 1 and 2 require date and time. Preference 3 optional. All dates must be different. |
| FR-05 | Time choices come from real available slots for the chosen date and meeting type. Past, blocked and fully booked options are disabled with a reason. |
| FR-06 | Request ID format `DCD-YYYY-NNNNN`, sent by email and shown on screen. |
| FR-07 | Status tracking by Request ID + email. |
| FR-08 | Admin list with filters (status, type, date, priority) and search (Request ID, name, mobile). |
| FR-09 | Admin approval locks a slot, sets request to approved, releases other preferences and sends email. |
| FR-10 | Suggest alternative: admin picks a slot and writes a reason. Citizen gets a signed link to accept or decline. Acceptance creates the appointment. Decline returns the request to pending with a note. |
| FR-11 | Reject requires a reason, sent to the citizen. |
| FR-12 | Slot rules per weekday and meeting type: start, end, duration, buffer, optional per-day cap. |
| FR-13 | Blocked dates: full day or time range, optionally one meeting type. |
| FR-14 | One appointment per time (database-enforced). In-person and video share the same calendar. |
| FR-15 | Reminders: 1 day before and 2 hours before, by email. |
| FR-16 | Citizen cancel and admin cancel, both with email notice and slot release. |
| FR-17 | Calendar view (day, week) for admin. |
| FR-18 | Audit log for every admin action. |
| FR-19 | Hindi and English UI. |
| FR-20 | Basic reports: requests per day, by purpose, by status, no-show count (CSV export). |

## 8. Business rules

- Booking window: earliest 24 hours from now, latest 30 days ahead (configurable).
- A pending preference does not reserve a slot. Only approval does. Admin sees "N other requests prefer this slot".
- One email can have at most 2 active requests (pending or approved) at a time.
- Daily cap per meeting type is configurable in slot rules.
- Priority requests appear at the top of the pending list.
- Citizens can cancel up to 2 hours before the slot.
- Video link is shown to the citizen only 10 minutes before the slot on the status page, and is always in the approval email.
- Request statuses: `pending`, `approved`, `reschedule_suggested`, `rejected`, `cancelled`, `completed`, `no_show`.
- All times are IST (Asia/Kolkata).

## 9. Notifications (email, v1)

OTP, request received (with Request ID), approved, alternative suggested, rejected, cancelled, reminder 1 day, reminder 2 hours.

## 10. Success metrics

- 90% of requests get an admin decision within 2 working days.
- Zero double-booked slots.
- Less than 10% of requests end with "no preference available".
- Form completion rate above 70% on mobile.
- No-show rate trackable per month.

## 11. Open questions (confirm with the DC office before launch)

1. Working hours, slot length and daily cap for in-person and video.
2. Which email account or SMTP service will send mail. Is a government (nic.in) mail relay available?
3. Hosting: NIC data centre, state IT department, or private server?
4. Permission and an official photo and text for the landing page.
5. Who are the staff users and who may approve?
6. Document upload: allowed or not, and size limit.
7. Data retention period for requests and uploads.
8. SMS gateway availability (NIC SMS) for v1.1.

## 12. Risks

| Risk | Mitigation |
|---|---|
| Spam or fake requests | Email OTP, rate limits, honeypot field, max active requests per email |
| Impersonation of the DC online (fake accounts have been reported) | Clear official domain, official branding, no social login |
| Email lands in spam | SPF, DKIM, a proper sender domain |
| Admin overload | Filters, priority flag, one-click approve |
| Personal data exposure | Private file storage, access control, audit logs, retention policy |

## 13. Release scope

- **MVP (v1):** FR-01 to FR-19, email only, manual Meet link.
- **v1.1:** Auto Meet link via Google Calendar API, SMS OTP/notifications, QR check-in, reports polish.
