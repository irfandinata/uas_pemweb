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

1. Import the schema and seed data:

   ```
   mysql -u root -p < basis_data/rams.sql
   ```

2. The app connects as `root` without a password on `127.0.0.1:3306` (Laragon/XAMPP default).
   If your MySQL differs, copy `konfigurasi/basis_data.lokal.contoh.php` to
   `konfigurasi/basis_data.lokal.php` and change the values there (that file is not committed).
3. Start the app from the project root:

   ```
   php -S localhost:8000 server_lokal.php
   ```

   `server_lokal.php` keeps internal files (configuration, components, the SQL dump, docs,
   `.git`) private. Under Apache (Laragon/XAMPP, e.g. `http://localhost/project_rams/`) the
   `.htaccess` file does the same.

4. Open http://localhost:8000.

## Features

- **Mahasiswa**: register (NIM required), dashboard with own counts and latest submissions,
  add / list / search / view submissions, edit or delete while still unreviewed, fix and resubmit
  rejected ones, see publication links, profile (name, e-mail, password).
- **Tim Media**: dashboard with counts, charts and the waiting queue; all submissions with filters
  (category, level, activity date, status, text); review page to reject with a reason or publish
  with one or more links; publication list; user management; printable recap by category,
  level and month.

## Security

Passwords are hashed with `password_hash()` (bcrypt); all queries are prepared statements; all
output is escaped; every form carries a CSRF token; status changes run in transactions on locked
rows; sessions use HttpOnly + SameSite cookies, are renewed on login and expire after 2 hours
idle; role, ownership and every business rule are checked on the server.

## Test accounts (seed data)

See the header comment of `basis_data/rams.sql`. These accounts are for local testing only.

## Documentation

- Implementation plan and progress: `docs/PLANNING.md`
