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
   php -S localhost:8000
   ```

4. Open http://localhost:8000.

## Test accounts (seed data)

See the header comment of `basis_data/rams.sql`. These accounts are for local testing only.

## Documentation

- Implementation plan and progress: `docs/PLANNING.md`
