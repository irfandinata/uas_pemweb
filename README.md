# RAMS — Recognition and Achievement Management System

Sistem Pengelolaan Rekognisi dan Prestasi — final project, Pemrograman Web, Program Studi
Sistem Informasi.

Students submit achievements; Tim Media reviews them, rejects with a reason, or publishes them
with one or more publication links. Built with native PHP, MySQLi, PHP sessions and the BVite
Bootstrap 5 template.

## Requirements

- PHP 8.1+ with the `mysqli` extension
- MySQL 8 / MariaDB 10.4+

## Setup

1. Import the schema and seed data (this creates the database `rams_5_b_sgr`):

   ```
   mysql -u root -p < basis_data/rams.sql
   ```

2. Copy `konfigurasi/basis_data.lokal.contoh.php` to `konfigurasi/basis_data.lokal.php` (that
   file is not committed). It already sets `'nama' => 'rams_5_b_sgr'`; this is required, because
   without it the app looks for a database named `rams` and fails to connect. Change the other
   values if your MySQL is not `root` without a password on `127.0.0.1:3306` (Laragon/XAMPP
   default).
3. Start the app from the project root:

   ```
   php -S localhost:8000 server_lokal.php
   ```

   `server_lokal.php` keeps internal files (configuration, components, the SQL dump, docs,
   `.git`) private. Under Apache (Laragon/XAMPP, e.g. `http://localhost/project_rams/`) the
   `.htaccess` file does the same.

4. Open http://localhost:8000.

## Features

- **Public landing page** (`index.php`, no login): a recap of published achievements, how RAMS
  works (three-step timeline) and a gallery of published achievements with a filter panel
  (keyword, category, achievement type, level; each option shows its count). Only the student's
  name and the publication link are shown, never the NIM or e-mail. Sign-up / login buttons, or a
  dashboard button when signed in.
- **Mahasiswa**: register (NIM and a campus e-mail @student.undiksha.ac.id required), dashboard with own counts and latest submissions,
  add / list / search / view submissions, edit or delete while still unreviewed, fix and resubmit
  rejected ones, see publication links, profile (name, e-mail, password).
- **Tim Media**: dashboard with counts, charts and the waiting queue; all submissions with filters
  (category, level, activity date, status, text); review page to reject with a reason or publish
  with one or more links, and correct a recorded link (media, URL, date); publication list; user management; printable recap by category,
  level and month.

## Security

Passwords are hashed with `password_hash()` (bcrypt); all queries are prepared statements; all
output is escaped; every form carries a CSRF token; status changes run in transactions on locked
rows; sessions use HttpOnly + SameSite cookies, are renewed on login and expire after 20 minutes
idle; role, ownership and every business rule are checked on the server.

Also built in:

- **Login throttling**: 5 failed logins for one e-mail from one address, or 20 from one address,
  lock further attempts for 15 minutes (`konfigurasi/batas_percobaan.php`, counters in the system
  temp folder, no extra table).
- **Sample passwords**: logging in with a password from the seed data shows a warning and opens
  the password form; those passwords are refused as new passwords.
- **Response headers**: Content-Security-Policy (scripts only from the app, inline blocks need the
  per-request nonce), `X-Frame-Options: DENY`, `nosniff`, `Referrer-Policy`, `Permissions-Policy`;
  HSTS and the `Secure` cookie flag when the request is HTTPS.
- **Errors**: shown only to requests from the same machine (development); everywhere else they go
  to the PHP error log and the visitor sees a generic message.
- **Private files**: `.htaccess` / `server_lokal.php` answer 404 for internal folders, docs,
  dotfiles and the SQL dump.
- **CSV export** of the recap neutralises cells that start with `= + - @` (formula injection).

## Before going live

1. **Change the sample passwords** (or start from a database without the sample students): log in
   as `media@rams.test`, the app sends you to the password form. Create real Tim Media accounts
   from the Pengguna page.
2. **Use a dedicated MySQL user** instead of `root`, with rights on the `rams` database only:

   ```sql
   CREATE USER 'rams'@'localhost' IDENTIFIED BY '<a long random password>';
   GRANT SELECT, INSERT, UPDATE, DELETE ON rams_5_b_sgr.* TO 'rams'@'localhost';
   ```

   Put `'pengguna' => 'rams'` and its password in `konfigurasi/basis_data.lokal.php`.
3. **Serve over HTTPS** (a certificate from the host or Let's Encrypt). The app then marks the
   session cookie `Secure` and sends HSTS by itself. Redirect plain HTTP to HTTPS in the web server.
4. Ideally make only the public files reachable (pages, `aksi/`, `aset/`); `.htaccess` covers the
   rest when the host runs Apache with `AllowOverride All`.

## Test accounts (seed data)

See the header comment of `basis_data/rams.sql`. These accounts are for local testing only.

## Documentation

- Implementation plan and progress: `docs/PLANNING.md`
