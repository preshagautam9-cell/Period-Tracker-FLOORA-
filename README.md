# Floora — Your Cycle Companion 🌸

A complete, animated period-tracking web app built with plain PHP 8, MySQL and vanilla JavaScript.
No frameworks, no paid APIs, no build step — just drop it into XAMPP and go.

Floora helps you log periods, check in daily, spot symptom patterns, read gentle insights and
set reminders. Every prediction is clearly labelled as an **estimate**, and your data stays in
your own database.

---

## Highlights

- **Dashboard** — animated cycle ring, phase-aware greeting, upcoming-period card, today's check-in and cycle charts.
- **My Calendar** — month view with actual and predicted period days, ovulation and fertile-window hints, click any day to open the quick-log modal.
- **Cycle Tracking** — start/end periods, flow level, notes, edit and delete with confirmation.
- **Symptoms & Mood** — mood picker, symptom chips, energy and pain meters, optional notes, per-day history.
- **Cycle History** — a timeline of every period with duration, cycle length and phase badges.
- **Insights & Analytics** — Chart.js bar, line, doughnut charts, symptom frequency bars and flow balance.
- **Reminders** — period, ovulation and custom reminders with browser notifications while the app is open.
- **Settings & Profile** — cycle defaults, reminder preferences, password change, data export (JSON), erase data, delete account.
- **Design** — fixed teal sidebar, mint background, pastel pink/lavender accents, Fraunces + Plus Jakarta Sans, rounded cards, motion throughout.
- **Responsive** — collapsible mobile sidebar, stacked cards, touch-friendly controls.

---

## Tech stack

| Layer      | Choice                                                   |
| ---------- | -------------------------------------------------------- |
| Server     | PHP 8.1+ (tested on PHP 8.5 / XAMPP)                     |
| Database   | MySQL / MariaDB via PDO, prepared statements only        |
| Front end  | Server-rendered PHP, custom CSS, vanilla JS              |
| Charts     | Chart.js 4 (CDN)                                         |
| Icons      | Lucide (CDN)                                             |
| Fonts      | Fraunces + Plus Jakarta Sans (Google Fonts)              |
| Auth       | PHP sessions, `password_hash()` / `password_verify()`    |

Only free, open resources are used. The app works fully offline once fonts and libraries are cached.

---

## Requirements

- XAMPP (or any PHP 8.1+ + MySQL 5.7+/MariaDB 10.4+ stack)
- PHP extensions: `pdo_mysql`, `mbstring`, `json`, `session` (all enabled by default in XAMPP)
- A modern browser

---

## Setup (XAMPP)

1. **Copy the project** into your web root, e.g. `C:\xampp\htdocs\floora`.
2. **Start MySQL** from the XAMPP Control Panel (Apache is optional — see step 5).
3. **Import the database**
   - Open <http://localhost/phpmyadmin>
   - Go to **Import**, choose `database/floora_db.sql`, press **Go**.
   - The script creates the `floora_db` database, all tables, reference data, a demo user and sample history.
   - Prefer the command line? Run:
     ```bat
     C:\xampp\mysql\bin\mysql.exe -u root < database\floora_db.sql
     ```
4. **Check credentials** in `config/config.php`.
   The defaults match a stock XAMPP install (`root`, empty password, `127.0.0.1:3306`).
   You can also override them with environment variables: `FLOORA_DB_HOST`, `FLOORA_DB_PORT`,
   `FLOORA_DB_NAME`, `FLOORA_DB_USER`, `FLOORA_DB_PASS`.
5. **Open the app**
   - With Apache: <http://localhost/floora/>
   - Or double-click `start.bat` to launch PHP's built-in server on <http://127.0.0.1:8000/>
     (it uses `C:\xampp\php\php.exe` when present, otherwise `php` from your PATH).

### Demo account

```
Email:    demo@floora.app
Password: Floora123!
```

The demo data is seeded relative to `CURDATE()`, so the dashboard always shows an active cycle
(cycle day 27 of 28, luteal phase, next period in 2 days). Register your own account to start fresh.

---

## Using Floora

1. **Log your first period** — *Cycle Tracking → Log a period*. Pick a start date; the end date is optional and can be added later.
2. **Check in daily** — *Symptoms & Mood*, or click any day in *My Calendar*. Mood, symptoms, energy, pain and notes are all optional.
3. **Watch predictions settle** — with two or more periods, Floora uses your real average cycle and period length instead of the defaults in *Settings*.
4. **Explore insights** — charts and frequency bars update automatically as you log.
5. **Set reminders** — choose period/ovulation reminders or a custom date. Allow browser notifications to be nudged while the tab is open.

### A note on predictions

All cycle, ovulation and fertile-window dates are **estimates** based on the dates you log.
They are for self-awareness only and are **not** birth control or medical advice. Stress, travel,
illness and many other things can shift a cycle. If something feels wrong, talk to a clinician.

---

## Privacy & security

- Passwords are hashed with bcrypt; the plain text is never stored.
- Every query uses PDO prepared statements.
- All state-changing forms and AJAX calls require a CSRF token.
- Every page requires a session and scopes queries to the signed-in user's ID.
- Sessions expire after 12 hours of inactivity.
- Data export gives you a full JSON copy; you can erase cycle data or delete your account at any time.
- No analytics, trackers or third-party data sharing. Fonts, Chart.js and Lucide load from CDNs;
  everything else is served by your own machine.

---

## Project structure

```
floora/
├── index.php                 → redirects to dashboard or login
├── login.php / register.php  → auth screens
├── logout.php                → POST-only sign out
├── dashboard.php             → cycle ring, stats, charts, today's check-in
├── calendar.php              → month calendar + day modal
├── tracking.php              → period CRUD
├── symptoms.php              → daily log editor
├── history.php               → period timeline
├── insights.php              → analytics & charts
├── reminders.php             → reminder cards + editor modal
├── settings.php              → preferences, password, privacy, danger zone
├── profile.php               → account details & quick actions
├── start.bat                 → one-click local PHP server
├── actions/                  → JSON + form handlers (auth-guarded)
│   ├── get_day.php           ├── save_log.php
│   ├── period_save.php       ├── period_delete.php
│   ├── reminder_save.php     ├── reminder_toggle.php
│   ├── reminder_delete.php   ├── settings_save.php
│   ├── profile_save.php      ├── password_change.php
│   ├── export.php            ├── delete_data.php
│   └── delete_account.php
├── includes/
│   ├── bootstrap.php         → config, timezone, session, PDO
│   ├── db.php / db_error.php → connection + friendly DB errors
│   ├── auth.php              → register, login, guards
│   ├── csrf.php              → token helpers
│   ├── helpers.php           → escaping, dates, flash, JSON
│   ├── cycle.php             → phase, stats, predictions
│   ├── data.php              → logs, reminders, aggregates
│   ├── header.php / footer.php / sidebar.php / topbar.php
│   ├── auth_header.php / auth_footer.php
│   └── day_modal.php         → shared quick-log modal
├── assets/
│   ├── css/                  → base, components, pages, pages2, auth, responsive
│   ├── js/                   → app, calendar, symptoms, reminders, auth
│   └── favicon.svg
├── config/config.php         → app + DB settings
└── database/floora_db.sql    → schema, reference data, demo seed
```

---

## Database overview

| Table                 | Purpose                                                     |
| --------------------- | ----------------------------------------------------------- |
| `users`               | account name, email, bcrypt hash, timestamps                |
| `periods`             | period start/end, flow, notes (one row per period)          |
| `daily_logs`          | one row per user per day: mood, energy, pain, notes         |
| `symptoms`            | reference list of symptoms with emoji icons                 |
| `moods`               | reference list of moods with emoji + chart colour           |
| `daily_log_symptoms`  | join table between daily logs and symptoms                  |
| `cycle_settings`      | per-user cycle/period defaults and reminder preferences     |
| `reminders`           | period, ovulation or custom reminders, enabled flag, time   |

All user-owned tables cascade on account deletion. The SQL file is idempotent: it drops and
recreates `floora_db`, so re-importing resets the demo to a clean state.

---

## Troubleshooting

**"We couldn't reach the database"**
Start MySQL in the XAMPP Control Panel, and confirm the credentials in `config/config.php`.
On a fresh XAMPP install the user is `root` with an empty password.

**Blank page or 500 error**
Check that PHP 8.1+ is active and that `pdo_mysql` is enabled (`php -m`). Set
`'debug' => true` in `config/config.php` to see details while developing.

**Charts or icons don't appear**
They load from CDNs. Check your internet connection or allow `cdn.jsdelivr.net` and
`unpkg.com` in any content blocker.

**Styles look stale**
Hard-refresh (`Ctrl+F5`). The CSS files are plain static assets with no build step.

**Port 8000 already in use**
Run `C:\xampp\php\php.exe -S 127.0.0.1:8080 -t .` and open <http://127.0.0.1:8080/>.

---

Made with care for calmer cycles. 🌷
