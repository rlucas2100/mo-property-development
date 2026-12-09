# MoLiving — Property Management & Booking Platform

A bespoke web application for managing residential lettings and short-term
accommodation. Combines property listings, interactive maps and live
availability with a private dashboard for tenant communications, maintenance,
rent tracking, regulatory compliance and Airbnb calendar synchronisation.
Includes integrated accessibility tools, analytics and an app-like mobile
experience.

Live address, once uploaded: https://www.ryanlucas.co.uk/mohit

## What it does

### The public website

- Homes and rooms with photos, virtual tours, prices and availability. A home
  can be let room by room, as a whole by the month, for short stays, or both
  by the month and for short stays.
- London and Surrey area pages with maps, transport links and places nearby.
- Enquiries, viewing requests and short-stay requests, with spam filtering.
- A page for landlords who'd like their own homes let or looked after for a
  fee. It asks them to register their interest until the fees and the redress
  scheme are filled in under Settings, then shows both and takes enquiries.
- Search-engine friendly addresses, structured data and a sitemap. Search
  engines are kept away until the content is approved (`SITE_NOINDEX`).
- A private page for each tenant: their rent, their repairs, reporting a
  problem and sending a message.
- Installs on a phone like an app, and takes card payments through Stripe
  (optional).

### The admin (`/mohit/admin`)

- **Today:** what needs doing, at a glance.
- **Messages** from tenants, with a short version of long ones and read aloud.
- **Repairs and complaints** with photos, updates and priorities.
- **Letting:** enquiries, viewings, short-stay bookings and a calendar, with
  Airbnb and Booking.com calendar sync and London's 90-night short-let limit.
- **Homes, rooms, tenants and tenancies**, with deposit and paperwork checks.
- **Safety checks** (gas, electrics, EPC, licences), with reminders before
  they run out.
- **Money:** rent owed, payments, spending, and a tax-year download for the
  accountant with Making Tax Digital categories.
- **Statistics:** website visitors, enquiries through to tenancies, income,
  occupancy and repairs, with CSV and PDF downloads.
- **Landlord guide:** the Renters' Rights Act, what lodgers can and can't
  expect, and other rules in plain English, with links to GOV.UK (checked
  December 2026).
- **Agent guide:** what it takes to let and manage other people's homes, and
  to sell homes: redress and client money schemes, publishing fees, terms of
  business, opening a shop as an office, and money laundering checks (checked
  December 2026).
- **People:** owner, manager, helper and viewer roles, two-factor sign-in and
  passkeys.
- **Alerts** by email and text message, with quiet hours and a morning summary.

### Easy to read

- Reading settings on every page: text size, the Lexend or Atkinson
  Hyperlegible font, wider spacing, a soft cream page colour, dark mode and
  less movement.
- Read aloud, plain English, large buttons, and keyboard and screen reader
  support. The target is WCAG 2.2 AA.

### Privacy

- Visitor statistics are only collected after a yes in the cookie banner. No
  IP addresses or exact locations are stored.
- Old data is deleted automatically: each visit's details after 180 days
  (adjustable), daily totals after 3 years, enquiries after 12 months, and text
  message records after 6 months.

## Built with

Laravel 13, PHP 8.3+, MySQL 8, Vue 3 with TypeScript and Inertia, Tailwind CSS
4 and shadcn-vue, Vite, Laravel Fortify, Spatie Laravel Permission, Laravel
queues and scheduler, FullCalendar, Leaflet with OpenStreetMap, Chart.js,
Stripe, Pest and Docker (Laravel Sail).

## Working on it

### With Laragon or any PHP set-up

You need PHP 8.3 or newer, Composer, Node 22 and MySQL 8.

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
# make an empty MySQL database called mohit, then:
php artisan migrate
npm run build        # or npm run dev while changing the pages
php artisan serve
```

Open http://localhost:8000/mohit. The first visit goes to the setup page,
which makes the first account and can add made-up sample homes, tenants and
statistics to try things out. Settings has a button to remove the sample data.

### With Docker

```bash
composer install
docker compose up -d
```

Open http://localhost:8080/mohit. Emails the site sends appear in Mailpit at
http://localhost:8025. The first start builds the PHP image, which takes a few
minutes.

### Checks

```bash
php artisan test        # the Pest tests
vendor/bin/pint --test  # PHP style
npm run types:check     # TypeScript
npm run check           # lint and formatting
```

## Putting it live

The site runs on IONOS shared hosting at www.ryanlucas.co.uk/mohit. The
hosting has no command line, so everything is prepared on the laptop:

```bash
php tools/deploy.php
```

This builds the pages and copies the app to `.deploy/stage/`, with only the PHP
packages the live site needs. It also makes the live settings file (once) and
lists the sftp lines to paste. On the server the files go here:

```text
mohit-app/      the app, next to mysite/ so the web can't reach it
mysite/mohit/   the public files: www.ryanlucas.co.uk/mohit
```

After uploading, run `php tools/deploy.php --uploaded`. Next time, only the
files that changed are listed.

### The first time

1. Make a MySQL database in the IONOS panel and put its details in
   `.deploy/production.env`.
2. Upload with the lines the script prints. They include `production.env`,
   which goes up as `mohit-app/.env`.
3. Open https://www.ryanlucas.co.uk/mohit/setup, enter the `SETUP_CODE` from
   `production.env`, and make the first account. The database tables are made
   automatically on the first visit.
4. At a free cron service such as cron-job.org, add
   `https://www.ryanlucas.co.uk/mohit/cron/<CRON_TOKEN>` to run every 15
   minutes. It adds rent charges, sends reminders, texts and the morning email,
   syncs Airbnb calendars, adds up statistics and deletes old enquiries. The
   jobs also run after admin pages load, so nothing waits long.

### Optional services

They all stay off until their keys are in the live settings. See
`.env.production.example`.

- **Email:** an IONOS mailbox, over SMTP.
- **Card payments:** Stripe, with a restricted key and the webhook
  `https://www.ryanlucas.co.uk/mohit/stripe/webhook`.
- **Text alerts:** Twilio.
- **Short versions of long messages by Claude.** The built-in short version
  works without it.
- **Visitors' towns:** the free DB-IP database, fetched from the Settings page.

## Author

Made by Ryan Lucas ([rlucas2100](https://github.com/rlucas2100)).
