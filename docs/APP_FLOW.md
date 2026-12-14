# App Flow and User Flows

Mermaid diagrams render in most Markdown viewers. Each flow lists the screens, validations and outcomes.

## 1. Status model

```mermaid
stateDiagram-v2
    [*] --> pending: citizen submits
    pending --> approved: admin approves a slot
    pending --> reschedule_suggested: admin suggests another slot
    pending --> rejected: admin rejects (reason)
    pending --> cancelled: citizen cancels
    reschedule_suggested --> approved: citizen accepts
    reschedule_suggested --> pending: citizen declines or link expires
    approved --> cancelled: citizen or admin cancels
    approved --> completed: meeting held
    approved --> no_show: citizen absent
    rejected --> [*]
    cancelled --> [*]
    completed --> [*]
    no_show --> [*]
```

## 2. Flow A: Citizen books an appointment

```mermaid
flowchart TD
    A[Landing page] --> B[Press Book Appointment]
    B --> C[Choose In-Person or Video]
    C --> D[Enter email and press Send OTP]
    D --> E{OTP correct?}
    E -- No, under 3 tries --> D
    E -- No, 3 tries --> D2[Request new OTP after 60 s]
    D2 --> D
    E -- Yes --> F[Enter name, mobile, purpose, description]
    F --> G[Pick Preference 1: date then time]
    G --> H[Pick Preference 2: date then time]
    H --> I[Optional Preference 3 and document]
    I --> J{Validation passes?}
    J -- No --> K[Show inline errors in Hindi/English]
    K --> F
    J -- Yes --> L[Create request, status pending]
    L --> M[Show Request ID and send email]
```

Rules on this flow:
- The time dropdown loads only after a date is chosen. It lists real slots for the chosen meeting type with status. Taken or blocked slots are disabled with a reason.
- Preferences 1 and 2 are required. All chosen dates must differ.
- If the citizen changes the meeting type after choosing preferences, preferences are cleared and a notice is shown.
- OTP verification state is kept in a signed token valid for 10 minutes. If it expires the citizen verifies again and the form data is kept.
- More than 2 active requests for one email: show a friendly message with the existing Request IDs sent to that email.

## 3. Flow B: Citizen tracks status

```mermaid
flowchart TD
    A[Status page] --> B[Enter Request ID and email]
    B --> C{Match found?}
    C -- No --> D[Generic error: details do not match]
    C -- Yes --> E[Show timeline and details]
    E --> F{Status}
    F -- pending --> G[Under review. Show preferences]
    F -- approved --> H[Show date, time, place or Join button]
    F -- reschedule_suggested --> I[Show suggested slot with Accept and Decline]
    F -- rejected --> J[Show reason]
    F -- other --> K[Show final state]
    H --> L[Cancel button until 2 hours before]
```

Timeline steps shown: Submitted, Under review, Slot confirmed, Completed. The Join button for video becomes active 10 minutes before the slot.

## 4. Flow C: Admin reviews and approves

```mermaid
flowchart TD
    A[Admin logs in] --> B[Dashboard]
    B --> C[Pending requests list, priority first]
    C --> D[Open request detail]
    D --> E[See citizen info, purpose, documents, preferences with live status]
    E --> F{Decision}
    F -- Approve preference --> G[Select preference 1, 2 or 3 if free]
    F -- Approve other slot --> H[Pick any free slot from calendar]
    F -- Suggest alternative --> I[Pick slot and write reason]
    F -- Reject --> J[Write reason]
    G --> K{Video?}
    H --> K
    K -- Yes --> L[Paste Meet link]
    K -- No --> M[Set location and token]
    L --> N[Confirm]
    M --> N
    N --> O{Slot still free?}
    O -- No --> P[Show slot just taken, choose again]
    P --> E
    O -- Yes --> Q[Save appointment, release other preferences, send email, write audit log]
```

Admin detail screen shows for each preference: date, time, a coloured status (free, taken, blocked) and "N other requests prefer this slot".

## 5. Flow D: Suggest alternative and citizen response

```mermaid
sequenceDiagram
    participant Admin
    participant System
    participant Citizen
    Admin->>System: Suggest slot + reason
    System->>Citizen: Email with signed link (valid 48 h)
    Citizen->>System: Open link
    alt Accept
        System->>System: Re-check slot, create appointment
        System->>Citizen: Confirmation email
    else Decline
        System->>Admin: Request back to pending with note
    else No response in 48 h
        System->>Admin: Request back to pending, proposal expired
    end
```

## 6. Flow E: Reminders and meeting day

```mermaid
flowchart LR
    A[Approved appointment] --> B[17:00 the day before: reminder 1]
    B --> C[2 hours before: reminder 2]
    C --> D{Type}
    D -- In-Person --> E[Citizen comes with ID and Request ID]
    D -- Video --> F[Join button active 10 min before]
    E --> G[Admin marks Completed or No-show]
    F --> G
```

No-show: admin may mark it after 10 minutes past the start time.

## 7. Flow F: Admin configuration

- Slot rules: choose weekday, meeting type, start and end time, duration, buffer, optional daily cap. Multiple rules per weekday allowed (for example 11:00-13:00 and 17:00-18:00 for in person).
- Blocked dates: pick date (or range), optional time range, optional meeting type, reason.
- Purposes: add, rename, reorder, deactivate.
- Site settings: DC photo, name, designation, introduction (Hindi and English), office address, contact.
- Users: create staff and super admin accounts.
- Existing approved appointments that fall into a newly blocked time are listed with a warning so the admin can reschedule them.

## 8. Edge cases

| Case | Behaviour |
|---|---|
| Two admins approve same slot | Second gets "slot just taken" (unique key) |
| Citizen submits after slot became unavailable | Server re-validates, returns inline error on that preference |
| Admin blocks a day with approved appointments | Warning with list; no silent cancel |
| Email bounces | Request still created; admin sees a "mail failed" flag from failed jobs |
| Citizen tries to cancel after cut-off | Message to call the office |
| Citizen loses Request ID | "Resend my Request IDs" sends to the email on record (generic response) |
| Link expired | Friendly page with office contact |
| Language switch mid-form | Form data preserved |
| Priority request | Marked by admin; shown with a badge and sorted first |

## 9. Screen inventory

Public: Landing, Booking form (single page), Confirmation, Status lookup, Status detail, Proposal response, Error pages (404, 419, 429, 500).
Admin (Filament): Login, Dashboard, Requests list, Request detail with decision actions, Calendar, Slot rules, Blocked dates, Purposes, Site settings, Users, Audit log, Reports.
