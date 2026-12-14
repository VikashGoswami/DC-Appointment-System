# UI/UX Design Brief

Visual reference: the clickable mockup of the landing page and mobile form (Design canvas) shared earlier. When the mockup and this brief differ, this brief wins.

## 1. Audience

- Citizens of Dhanbad district: wide range of age, digital comfort and devices. Most on a mobile phone with a mid-range Android.
- Office staff and DC's PA: desktop, daily repeated use, need speed and clarity.

## 2. Design principles

1. **Hindi first.** Default language is Hindi, with a visible English switch. Never mix languages inside one sentence.
2. **One thing per step.** Plain words, short labels, one primary action per screen.
3. **Trust and authority.** Calm, official look. Nothing playful.
4. **Mobile first.** Design at 390 px, scale up.
5. **Admin speed.** One-click approve, free/taken visible without opening anything.
6. **Never leave the user guessing.** Disabled options always explain why. Every state has a message.

## 3. Visual style

| Token | Value | Use |
|---|---|---|
| Navy | `#12305A` | Headers, headings, primary links |
| Navy dark | `#0B1F3A` | Hover |
| Saffron | `#E07B00` | Primary action buttons (text `#1B2433`) |
| Page background | `#F7F5F0` | App background |
| Card | `#FFFFFF` with border `#D9DEE7` | Cards, forms |
| Text | `#1B2433` | Body |
| Muted text | `#36445C` | Secondary text (meets 4.5:1 on white) |
| Selected tint | `#E8EEF7` | Selected options |
| Success | `#1E7B4A` | Approved, free slot |
| Warning | `#8A4B00` on `#FFF1DC` | Pending, notices |
| Danger | `#B3261E` | Rejected, errors, taken slot |

- Status colours must also use an icon or text label, never colour alone.
- Corner radius 8 px inputs, 10-12 px cards.
- No gradients, no emoji in UI, no decorative illustrations. Use simple inline stroke icons.

Typography:
- Inter for Latin, Noto Sans Devanagari for Hindi, with system sans-serif fallback.
- Base 16 px, line height 1.6 for body. H1 28 px mobile / 46 px desktop. H2 22-26 px.
- Minimum tap target 44 px. Inputs 48 px high with 16 px font (prevents mobile zoom).

## 4. Screens

### 4.1 Landing (public)

Header bar (navy): office name in Hindi with English below; links "Status देखें" and language switch.
Hero: left text, right DC photo card.
- Eyebrow: "ऑनलाइन अपॉइंटमेंट"
- H1: "उपायुक्त से मिलने का समय, घर बैठे बुक करें"
- Short paragraph (2 lines)
- Primary button "Appointment बुक करें" (saffron). Secondary outline button "Request ID से Status देखें".
- Photo with name and designation below. Photo and text come from Site Settings.
"प्रक्रिया सिर्फ़ तीन चरणों में": three numbered cards (अनुरोध भेजें, कार्यालय समय तय करेगा, मुलाक़ात).
Footer: office name, email, phone, official website link.
On mobile the photo goes above the text, buttons stack full width.

### 4.2 Booking form (public, single page, mobile first)

Order of sections:
1. Meeting type: two large selectable cards (In-Person, Video Call). Card content: title and one line (DC कार्यालय में / Google Meet).
2. Email + "OTP भेजें" button, then OTP field (6 boxes or one numeric field), resend timer.
3. Name, mobile, purpose (select), description (textarea, 500 characters with counter).
4. "पसंदीदा तारीख़ और समय" with three cards:
   - पसंद 1 (ज़रूरी), पसंद 2 (ज़रूरी), पसंद 3 (वैकल्पिक, dashed border)
   - Each card: date picker and time select. Time select is empty and disabled until a date is chosen. Options show only real slots; unavailable ones are greyed with a reason such as "भरा हुआ" or "अवकाश".
5. Optional document upload (PDF/JPG/PNG, 5 MB).
6. Primary button "अनुरोध भेजें", helper text under it.

Behaviour:
- Inline validation on blur and on submit. Error text below the field, red with an icon, plus a summary at the top on submit.
- A sticky progress hint is not required. The form is one page.
- Keep data when language is switched or OTP token expires.
- Submit button shows a loading state and disables to prevent double submit.

### 4.3 Confirmation (public)

Large success icon, "आपका अनुरोध भेज दिया गया है", Request ID in a copyable card, what happens next (3 lines), buttons: "Status देखें", "होम पर जाएँ". Note: confirmation also emailed.

### 4.4 Status lookup and detail (public)

Lookup: Request ID + email, one button. Detail: vertical timeline (Submitted, Under review, Slot confirmed, Completed) with the current step highlighted, summary card, the three preferences, and the decision card when available:
- Approved in person: date, time, address, token, "ID साथ लाएँ".
- Approved video: date, time, Join button (active 10 minutes before), "अच्छा इंटरनेट, कैमरा और माइक".
- Suggested: slot card with Accept and Decline.
- Rejected: reason.
Cancel link (text button, confirm dialog).

### 4.5 Admin (Filament)

Dashboard: four stat cards (आज के appointments, Pending, Approved, Completed), then Today's list and Pending requests (priority first).
Requests list: columns Ref, Name, Type icon, Purpose, Preference 1 date, Status badge, Priority badge, Created. Filters and search at top.
Request detail (two columns on desktop):
- Left: citizen details, description, documents, audit trail.
- Right: preference cards with live status chips (free / taken / blocked) and "N more prefer this slot", a mini calendar with free slots, and decision buttons: **Approve**, **Suggest alternative**, **Reject**.
- Meeting type tag: In-Person (blue) and Video (purple), also shown with icon.
Calendar page: day and week view, colour by status, click an empty slot to create a manual appointment (override flagged).
Config pages: Slot rules, Blocked dates, Purposes, Site settings (photo upload with preview), Users.
Customise Filament with navy primary colour, office logo and Hindi labels.

## 5. Copy (Hindi default, English alternative)

| Key | Hindi | English |
|---|---|---|
| Book button | Appointment बुक करें | Book Appointment |
| Send OTP | OTP भेजें | Send OTP |
| Pref 1 | पसंद 1 (ज़रूरी) | Preference 1 (required) |
| Pref 3 | पसंद 3 (वैकल्पिक) | Preference 3 (optional) |
| Slot full | भरा हुआ | Fully booked |
| Slot blocked | अवकाश / उपलब्ध नहीं | Not available |
| Submit | अनुरोध भेजें | Submit request |
| Success | आपका अनुरोध भेज दिया गया है | Your request has been submitted |
| Pending | समीक्षा में | Under review |
| Approved | समय तय हो गया | Slot confirmed |
| Rejected | अनुरोध स्वीकार नहीं हुआ | Request not approved |
| Form helper | आपकी कोई एक पसंद उपलब्ध होने पर समय तय किया जाएगा। | We will confirm one of your preferred options if available. |

Tone: polite, short, respectful (आप). Avoid bureaucratic jargon.

## 6. Accessibility (WCAG 2.1 AA target)

- Contrast 4.5:1 for text, 3:1 for large text and input borders.
- Real `<label>` for every field, `<button>` for actions, visible focus ring (2 px navy).
- Never rely on colour alone. Errors have icon and text.
- Keyboard operable everywhere. Date and time pickers must work with keyboard and screen reader.
- Language attribute set per page (`hi` or `en`).
- Respect `prefers-reduced-motion`. Use almost no animation.
- Text can scale to 200% without breaking layout.

## 7. States to design

Empty (no requests, no free slots on that day), loading (skeletons or spinners on slot load), error (OTP wrong, expired, rate limited, server error), disabled (time before date, submit while sending), success.

## 8. Performance

Page weight small, no heavy images (DC photo compressed, WebP, under 150 KB), fonts with `font-display: swap`, no client-side framework beyond Livewire and Alpine.

## 9. Responsive

| Width | Layout |
|---|---|
| under 640 px | Single column, stacked buttons |
| 640-1024 px | Single column form, 2-column cards |
| over 1024 px | Landing hero two columns, form centred max 640 px, admin two-column detail |
