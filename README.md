# DC Dhanbad Appointment Booking System

A full-stack Laravel 13 + Filament 5 + Livewire 4 application for citizens of Dhanbad district to request in-person or video call appointments with the Deputy Commissioner (DC), track status in Hindi or English, and allow the DC office to review, approve, suggest alternatives, and manage schedules.

## Stack

- **PHP 8.4** / **Laravel 13**
- **Admin Panel:** Filament 5 (`/admin`)
- **Public Frontend:** Blade + Livewire 4 + Alpine.js + Tailwind CSS v4 (with self-hosted Inter & Noto Sans Devanagari fonts)
- **Database:** MySQL 8+ (`utf8mb4_unicode_ci`), timezone `Asia/Kolkata`
- **Queue:** Database queue driver
- **Testing & Quality:** Pest 4, Laravel Pint, Larastan (PHPStan level 5)

## Local Setup

1. Install PHP and Node dependencies:
   ```bash
   composer install
   npm install
   npm run build
   ```
2. Copy `.env.example` to `.env`, set database and mail settings, and generate app key:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
3. Run migrations, seeders, and storage link:
   ```bash
   php artisan migrate --seed
   php artisan storage:link
   ```
4. Default seeded credentials (configured via `ADMIN_EMAIL` and `ADMIN_PASSWORD` in `.env`):
   - Super Admin: `admin@dhanbad.gov.in` / `ChangeMe@2026`
   - Local Staff (local env only): `staff@dhanbad.gov.in` / `Staff@2026`

## Running Services

- Web server: `php artisan serve`
- Queue worker (emails & reminders): `php artisan queue:work --tries=3 --backoff=60`
- Scheduler (cron `* * * * *`): `php artisan schedule:run`
  - `reminders:send-1d` — daily at 17:00 IST
  - `reminders:send-2h` — every 15 minutes
  - `otp:prune` — daily
  - `proposals:expire` — hourly

## Verification

- Tests: `composer test`
- Code style: `composer lint` (`vendor/bin/pint`)
- Static analysis: `composer analyse` (`vendor/bin/phpstan analyse`)

## Deploying to Render

This repository includes [Dockerfile](Dockerfile), [render.yaml](render.yaml), and `docker/` startup scripts ready for Render:

1. Push the repository to GitHub/GitLab (make sure `.env` is not committed).
2. In Render Dashboard, click **New + -> Blueprint** and select this repository (or create a **Web Service** with **Docker** runtime).
3. Set the required secret/URL environment variables in Render:
   - `APP_URL=https://<your-service>.onrender.com`
   - `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS` (Gmail SMTP app password or NIC/SMTP relay)
   - `ADMIN_EMAIL` and `ADMIN_PASSWORD` (strong production password)
   - `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URI=https://<your-service>.onrender.com/google/callback`
4. In **Google Cloud Console -> OAuth Client ID**, add `https://<your-service>.onrender.com/google/callback` to **Authorized redirect URIs**.
5. *(Recommended for persistent uploads & DC photo)* Attach a Render **Disk** mounted at `/var/www/html/storage` on paid plans so uploaded documents and the DC portrait survive container restarts.
6. After first deploy, log in at `https://<your-service>.onrender.com/admin/site-settings` and click **Connect Google Calendar**.

