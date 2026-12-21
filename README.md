# Doko Ina Mafita

A community engagement platform connecting members with the
Chairman — suggestions, complaints, replies, notifications, now with
a bilingual (English/Hausa) experience, automated email
notifications, and a searchable FAQ. Built with PHP (mysqli) + MySQL.

This README documents everything added/changed in this update, on
top of the existing platform.

---

## A. Summary of what changed

**New features:**
1. Professional FAQ system — accordion + live search, bilingual,
   database-driven, fully manageable from the Chairman dashboard.
2. Automated email notifications via PHPMailer: welcome email on
   registration, admin/chairman notification on every new
   suggestion/complaint, and member notification when the chairman
   replies. Every send attempt is logged; failures never break the
   page.
3. Full English/Hausa language system — a centralized translation
   file per language, a language switcher on every page, and
   persistence via the database (logged-in users) or a cookie
   (visitors).
4. A real "Forgot password" flow (didn't exist before) — token-based,
   single-use, expiring links, emailed to the user.
5. CSRF protection added to every form that changes data.
6. Database credentials moved out of `includes/db.php` into a
   protected `.env` file (see Security Review below — this was a real
   live-credential exposure I found and fixed).

**Nothing existing was removed.** Registration, login, profile
photos, the suggestion/complaint flow, in-app notifications, and the
Chairman's reply flow all work exactly as before — the new features
are additive.

---

## B. Files created

```
.env                        Real config (blocked from web access — see below)
.env.example                 Template showing every config value
.htaccess                    Blocks .env, .sql, composer files from direct access
.gitignore
config/config.php             Loads .env, exposes constants
config/.htaccess               Blocks the whole config/ folder too
languages/en.php               English translations
languages/ha.php               Hausa translations
includes/lang.php               Resolves + loads the active language
includes/EmailService.php        PHPMailer wrapper (welcome/admin/reply/reset emails)
language_switch.php             Handles the language toggle
faq.php                          Public FAQ page (accordion + search)
faq_manage.php                   Chairman-only FAQ CRUD
forgot_password.php              Request a password reset
reset_password.php               Complete a password reset
assets/js/faq.js                 FAQ accordion + search behavior
migration.sql                    Additive-only SQL for your EXISTING database
```

## C. Files modified

```
includes/db.php          Credentials now come from .env, not hardcoded
includes/functions.php    Added CSRF helper functions (csrfToken/csrfField/csrfCheck)
includes/dash_header.php   Added language switcher, FAQ link, translated labels
index.php                 Fixed a stray extra </div>, added the 3 unused gallery
                            images that were uploaded but never wired in, added
                            the language switcher, wrapped every string in $lang[]
login.php                 CSRF protection, welcome email on registration, translated
dashboard.php              CSRF protection, admin email notification on new message, translated
chairman.php                CSRF protection, reply email notification, translated,
                              added a link to the new FAQ management page
notifications.php            Translated
setup_chairman.php            Added CSRF protection (left in English — see Known Issues)
database.sql                Added language_preference column + email_logs/faqs/
                              password_resets tables for fresh installs
assets/css/style.css        Added styles for the language switcher, FAQ accordion,
                              admin forms/tables — and removed a broken, unused CSS
                              block (a conic-gradient photo ring referencing a CSS
                              variable, --accent, that was never defined anywhere in
                              this file — dead code left over from copy-pasting)
```

**Deleted:** `index.html` — a second, near-duplicate homepage that
existed alongside `index.php`. It still contained raw `<?php ?>` tags
in what should have been a static file, and having two homepages
drifting apart independently was a real risk. Its useful additions
(the developer-credit section, extra gallery images) were merged into
`index.php`.

---

## D. Database changes

**If you already have a live database (e.g. on InfinityFree):** run
`migration.sql`. It only adds new columns/tables — it never touches
existing data, and is safe to re-run.

**If you're setting up fresh:** `database.sql` now includes
everything in one file. Import that, then also run `migration.sql`
right after (it seeds the 25 FAQ entries — safe to run on a fresh DB
too, since it only inserts if the `faqs` table is currently empty).

```sql
ALTER TABLE users ADD COLUMN language_preference ENUM('en','ha') NOT NULL DEFAULT 'en';

CREATE TABLE email_logs (...);      -- see migration.sql for full definition
CREATE TABLE faqs (...);
CREATE TABLE password_resets (...);
```

---

## E. SMTP setup

Open `.env` in the project root (create it from `.env.example` if it
doesn't exist) and fill in:

```
SMTP_HOST=smtp.gmail.com
SMTP_USERNAME=your-email@gmail.com
SMTP_PASSWORD=your-app-password
SMTP_PORT=587
SMTP_ENCRYPTION=tls
MAIL_FROM_ADDRESS=dokoinamafita@gmail.com
MAIL_FROM_NAME="Doko Ina Mafita"
```

Gmail is **not required** — any standard SMTP provider works (Outlook/
Office365, your web host's own mail server, SendGrid, Mailgun, etc.).
If using Gmail, you need an **App Password** (Google Account → Security
→ 2-Step Verification → App Passwords), not your regular Gmail
password.

**Until SMTP is configured, the site works completely normally** —
registration, messaging, and replies all still work; email sending is
simply skipped and logged as "failed" with a clear reason in
`email_logs`, nothing crashes or blocks the user.

### Installing PHPMailer

Recommended (on your real server/local machine — not needed in an
environment without internet access):
```bash
composer require phpmailer/phpmailer
```
This creates a `vendor/` folder; `EmailService.php` auto-detects and
uses `vendor/autoload.php`.

**No Composer available?** Manual install works too:
1. Download the latest release from
   `https://github.com/PHPMailer/PHPMailer/releases` (the "Source
   code" zip).
2. From inside it, copy the `src/` folder's three files
   (`PHPMailer.php`, `SMTP.php`, `Exception.php`) into this project at:
   ```
   vendor/PHPMailer/src/PHPMailer.php
   vendor/PHPMailer/src/SMTP.php
   vendor/PHPMailer/src/Exception.php
   ```
3. That's it — `EmailService.php` checks for this exact path if
   Composer's `vendor/autoload.php` isn't found.

**Note on my own testing:** I don't have a PHP interpreter or
internet access in the environment I used to build this, so I
couldn't literally execute the app or send a real test email myself.
Every file was written and reviewed carefully by hand, and I ran
structural checks (brace/paren balance, every include path resolving,
every translation key existing in both languages, CSRF coverage on
every form) — but you should still run through the testing steps
below on your actual XAMPP/live setup before considering this done.

---

## F. How to test

1. **Database**: import/run `database.sql` (fresh) or `migration.sql`
   (existing install) in phpMyAdmin.
2. **Config**: confirm `.env` has your real DB credentials (already
   pre-filled with your existing InfinityFree ones — see Security
   Review) and, when ready, your SMTP details.
3. **Registration + welcome email**: register a new account → check
   you're redirected to your dashboard → check `email_logs` table (or
   your inbox, if SMTP is configured) for a `welcome` row.
4. **Login**: log out, log back in with the same account.
5. **Language**: click "HA" in the nav → confirm the whole page
   switches to Hausa → navigate to another page → confirm it stays in
   Hausa → log in → confirm the dashboard is in Hausa too → switch
   back to "EN".
6. **Submit a suggestion/complaint**: from the member dashboard, send
   one of each → check `email_logs` for an `admin_notification` row.
7. **Chairman reply**: log in as chairman, reply to a message → check
   `email_logs` for a `reply_notification` row → log back in as the
   member and confirm the reply shows on the dashboard.
8. **FAQ**: visit `faq.php` → click a few questions to expand/collapse
   → type in the search box and confirm it filters live → switch
   language and confirm FAQ content changes too.
9. **FAQ management**: as chairman, go to Chairman Dashboard → "Manage
   FAQ" → add a new FAQ with both English and Hausa text → confirm it
   appears on the public FAQ page → edit it → disable it → confirm it
   disappears from the public page → re-enable → delete a test entry.
10. **Forgot password**: on the login page, click "Forgot your
    password?" → enter a registered email → check `email_logs` for a
    `password_reset` row → open the link from the email (or copy the
    token from the `password_resets` table for a quick manual test) →
    set a new password → log in with it.
11. **Invalid/expired token**: try visiting `reset_password.php` with
    a made-up token → confirm you see a friendly "invalid link"
    message, not an error.
12. **Mobile**: resize your browser (or use real Android/iPhone) and
    confirm the hamburger menu, language switcher, and FAQ accordion
    all work on a small screen.
13. **Unauthorized access**: while logged out, try visiting
    `dashboard.php`, `chairman.php`, or `faq_manage.php` directly —
    confirm you're redirected to login each time.
14. **CSRF**: open browser dev tools, delete the hidden `csrf_token`
    field from a form before submitting → confirm you get a "session
    expired" message instead of the action silently succeeding.

---

## G. Where the Admin/Chairman notification email comes from

By default, **every user with `role='chairman'` in the database**
receives admin notification emails (there can be more than one — the
system emails all of them). If you'd rather route notifications to a
single fixed inbox instead (e.g. a shared organizational email),
set `ADMIN_NOTIFICATION_EMAIL` in `.env` and that address will be used
instead of querying the chairman list.

---

## H. How the language system works

- **Storage**: `languages/en.php` and `languages/ha.php` each define a
  `$lang` array of translation keys → strings. Pages read
  `$lang['some_key']` instead of hardcoding text.
- **Selection**: clicking a language link hits `language_switch.php`,
  which (a) updates `users.language_preference` in the database if
  you're logged in, and (b) always sets a `doko_lang` cookie (so it
  works for logged-out visitors too, and as a fallback).
- **Resolution** (`includes/lang.php`, loaded on every page): checks
  the logged-in session's cached preference first, then the cookie,
  then defaults to English.
- **FAQ content** specifically lives in the database (`faqs` table,
  with separate `question_en`/`answer_en`/`question_ha`/`answer_ha`
  columns) rather than the language files, since it needs to be
  editable by the Chairman without touching code.

---

## I. Security review

Improvements made in this pass:
- **Moved live database credentials out of a public PHP file** into
  `.env`, blocked from direct web access by `.htaccess`. This was a
  real, live exposure — `includes/db.php` had a real hostname,
  username, and password for your InfinityFree database sitting in
  plain text in a file that could be shared or committed anywhere.
  **I'd recommend rotating that database password with your host now
  that it's been centralized**, as routine hygiene after any
  credential has been visible outside a properly protected location.
- **CSRF protection** added to every POST form (registration, login,
  photo upload, message submission, chairman reply, FAQ management,
  password reset) via a per-session token checked on submission.
- **SMTP credentials** are never exposed to the browser, never logged
  to `email_logs`, and the "From" address always comes from server
  configuration — never from user input — so the mail system can't be
  used to spoof outgoing headers.
- **Password reset tokens** are generated with `random_bytes(32)`
  (256 bits of entropy), never stored in plain text (only a SHA-256
  hash is stored), expire after 1 hour, and are single-use.
- **Email enumeration prevention**: the "forgot password" form always
  shows the same success message whether or not the email is actually
  registered, so it can't be used to discover which emails have
  accounts.
- Existing protections were preserved and not touched: prepared
  statements throughout, `password_hash()`/`password_verify()`,
  `session_regenerate_id()` on login, output escaping via the existing
  `e()` helper, and file-upload validation on profile photos.

---

## J. Known issues / scope notes

- **`setup_chairman.php` was not translated.** It's a one-time
  bootstrap page explicitly meant to be deleted after first use (the
  chairman account already exists on your live site, so visiting it
  now just shows a "already exists" message) — I added CSRF protection
  to it for consistency, but didn't spend translation effort on a page
  that isn't part of the ongoing user experience.
- **`faq_manage.php`'s delete/toggle actions use GET links with a
  JavaScript confirmation**, matching the pattern already used
  elsewhere in this codebase, rather than being converted to
  CSRF-protected POST forms. This is gated by chairman-only
  authentication either way, but state-changing GET requests are a
  minor best-practice gap worth tightening in a future pass if you
  want to be thorough.
- **I could not run or execute this code myself** — no PHP interpreter
  or internet access was available in my working environment. I
  reviewed everything carefully and ran what structural checks I
  could (syntax balance, every include resolving, every translation
  key present in both languages, CSRF coverage), but please work
  through the testing steps in section F on your real setup before
  treating this as fully verified.
- **Hausa translations** were written to be natural and professional
  rather than literal/machine-translated, but I'm not a certified
  Hausa translator — a native-speaker review before a wide public
  launch is a sensible precaution, as it would be for any new
  translation.

---

## Update: login redirects, APP_URL and dark mode

### InfinityFree deployment structure
Upload the *contents* of the `doko_initiative/` folder straight into `htdocs/`
(so `htdocs/index.php`, `htdocs/login.php`, `htdocs/config/` ...). Do not
create an extra nested folder unless you also include it in `APP_URL`.
Keep the hidden files (`.htaccess`, `.env`) - enable "show hidden files" in
your FTP client.

### APP_URL
`APP_URL` in `.env` is the public base URL with no trailing slash and is used
for every absolute link in emails (`appUrl()` in `includes/functions.php`).
It must match where the files are served:

| Where the files live      | APP_URL                         |
|---------------------------|---------------------------------|
| `htdocs/` (domain root)   | `https://yourdomain.example`    |
| `htdocs/doko/` (sub-folder)| `https://yourdomain.example/doko` |

If it is left blank the app detects it from the request. A wrong `APP_URL`
(for example pointing to the root while the files are in a sub-folder) makes
every email button open a 404 page. Prefer `https://` if your domain has SSL.
In-app redirects are relative, so they keep working even if `APP_URL` is wrong;
only email links depend on it.

### .env, database and PHPMailer
No change: copy `.env.example` to `.env`, fill in the database and SMTP values,
never commit or share `.env` (it is blocked from the web by `.htaccess`).
No database change is required for this update.

### Login redirect behaviour
Email buttons now point to `login.php?redirect=dashboard.php` (member
"View Response") and `login.php?redirect=chairman.php` (chairman "Open Chairman
Dashboard").

* Not logged in -> login page remembers the destination (also through the form
  POST) -> after a successful login the user lands on it.
* Already logged in -> `login.php` skips the form and goes straight to it.
* `?redirect=` accepts only an exact whitelist (`dashboard.php`, `chairman.php`,
  `notifications.php`, `faq_manage.php`). External URLs and any other value are
  ignored, so there is no open redirect.
* Role rules still win: a member asking for `chairman.php` goes to
  `dashboard.php`; the chairman asking for `dashboard.php` goes to `chairman.php`.
* The session id is regenerated at login (unchanged).
* Private pages use `requireAuth()`, which sends visitors to
  `login.php?redirect=<page>`.

### Member and Chairman flow
Member: email -> login (if needed) -> `dashboard.php` -> message history with the
Chairman's reply. Chairman: email -> login (if needed) -> `chairman.php` -> reply.

### Dark mode
The public pages (home, FAQ) now have a full dark palette (header, About,
How to Get Involved, Contact, FAQ) and a theme toggle button in the menu. The
dashboards received contrast fixes (pending tags, links, notifications,
back links, select lists). Login/reset pages stay light on purpose. All rules
are scoped to `body.dark-mode`, so light mode is unchanged.

### Security notes
* FAQ delete/enable/disable links now require a CSRF token.
* `language_switch.php` only returns to the same host (exact host match).
* `assets/uploads/` cannot execute scripts; `includes/`, `languages/`,
  `vendor/` cannot be requested directly.
* After creating the first Chairman, delete `setup_chairman.php`.
