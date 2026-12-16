# RAMS — Recognition and Achievement Management System

Final project (Pemrograman Web). Spec: `../RAMS_Final_Project (1).pdf`. Plan and phase status:
`docs/PLANNING.md` — read it first.

## Hard constraints (from the spec)

- Native PHP (no framework), MySQL through **MySQLi** (prepared statements), PHP sessions.
- No file upload, no social-media API.
- Database `rams` with exactly four tables; schema in `basis_data/rams.sql` follows spec §9.
- Only three statuses: `terkirim`, `tolak`, `terbit`. All rules in spec §10 are validated
  server-side; status changes run in a DB transaction.
- File and identifier names follow the spec's Indonesian names (spec §11).

## Conventions

- Text shown to users (UI, validation messages) in Indonesian; code comments and docs in English.
- UI is the BVite Bootstrap 5 template, prebuilt assets in `aset/vendor/bvite/` (no npm build).
  Fonts are self-hosted (`aset/css/huruf.css` → `aset/vendor/fonts/`); the CSP allows no
  third-party origin, so never add CDN links.
  Custom CSS in `aset/css/gaya.css`, custom JS in `aset/js/skrip.js`. The template's `main.js`
  is not used.
- Pages include `komponen/kepala.php`, `komponen/navigasi.php`, `komponen/kaki.php`; links and
  assets go through `url()` / `aset()` from `konfigurasi/aplikasi.php`.
- Commits: `.claude/rules/git-commits.md`.

## Run locally

```
php -S localhost:8000 server_lokal.php
```

Laragon provides PHP 8.3 and MySQL 8.4. Import `basis_data/rams.sql`. Credentials default to
root/no password; local overrides go in `konfigurasi/basis_data.lokal.php` (gitignored, never
read or print it).

Page skeleton: protected pages `require_once` a guard (`pemeriksaan/cek_mahasiswa.php` or
`cek_media.php`, which define `$pengguna`); public pages `require_once konfigurasi/fungsi.php`.
Handlers start with `wajib_post('<page to return to>')`; forms include `csrf_field()`.
