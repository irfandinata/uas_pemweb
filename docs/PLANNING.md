# RAMS — Implementation Plan

Recognition and Achievement Management System (final project, Pemrograman Web).
Source spec: `../RAMS_Final_Project (1).pdf`. UI base: BVite template
(`../Template/html/html/src`). This file is the plan only; nothing is scaffolded yet.

## 1. Scope summary

- Two roles: **mahasiswa** (self-registers, submits achievements) and **media** (Tim Media:
  reviews, rejects with reason, publishes with links, manages users, reports).
- Three statuses only: `terkirim` → `tolak` (reason required) or `terbit` (≥1 publication URL).
  `tolak` → fixed and resubmitted → `terkirim`. "Layak" is not a status: it stays `terkirim`
  until a publication link is saved.
- Stack (fixed by the spec): HTML5, CSS3, JavaScript, native PHP (no framework), MySQL via
  **MySQLi**, PHP sessions. No file upload, no social-media API. Bootstrap allowed → BVite.
- Database `rams`, exactly four tables: `pengguna`, `pengajuan`, `riwayat_verifikasi`,
  `publikasi` (schema in spec §9, used as-is).

## 2. Environment

| Item | Value |
|---|---|
| PHP | 8.3 (Laragon, `C:\laragon\bin\php\php-8.3.30…`) |
| MySQL | 8.4 (Laragon) |
| Dev server | `php -S localhost:8000 server_lokal.php` from the project root (no need to move into `C:\laragon\www`); the router keeps internal files private like `.htaccess` does under Apache |
| DB config | `konfigurasi/basis_data.php` (committed) connects with Laragon/XAMPP defaults (127.0.0.1:3306, root, no password); override in `konfigurasi/basis_data.lokal.php` (gitignored, copy from `basis_data.lokal.contoh.php`) |

## 3. Template usage (BVite)

The template ships prebuilt assets, so **no npm/Vite build** is needed. Only the files we use
are copied into `aset/vendor/bvite/`:

| From template `src/assets/` | Used for |
|---|---|
| `css/style.min.css` | Whole theme (layout, sidebar, cards, forms) |
| `bundles/libscripts.bundle.js` | Bootstrap + jQuery + ApexCharts + PureCounter |
| `bundles/dataTables.bundle.js`, `css/dataTables.min.css` | Lists (pengajuan, pengguna) |
| `bundles/sweetalert2.bundle.js`, `css/sweetalert2.min.css` | Delete confirmations |
| `fonts/fontawesome-webfont.*` | Icon font referenced by the CSS (the template's stock-photo login image is replaced by an own panel in `kepala.php`) |

The template's `js/main.js` is **not** used: it throws when the demo settings panel is absent.
Its useful parts (sidebar toggle, light/dark theme, tooltips, `initApexChart`) live in
`aset/js/skrip.js`. Icons are inline SVG (`komponen/ikon.php`).
Logos are transparent 160 px PNGs in `aset/gambar/`: the Sistem Informasi logo (`logo-si.png`,
`logo_si()`) is the brand mark (header, sidebar, favicon, printed letterhead of
`media/laporan.php`); the Undiksha logo (`logo-undiksha.png`, `logo_undiksha()`) appears only on
the login / sign-up pages (charcoal panel, or above the form below `lg`).

Brand colour: one teal on every page, set in `gaya.css` over the template's CeruleanBlue theme —
`#007a63` (5.3:1 with white) in light mode, `#2dd4aa` with dark text on fills in dark mode; the
active sidebar item uses a lighter tint with `#00664f` text. Status badges and messages keep their
own colours. The two colours of the Sistem Informasi logo, charcoal `#242424` and amber `#f7b012`
(`--arang`, `--amber`), are identity accents only: the top bar (brand cell + header, one band from
`xl` because the brand cell no longer spans the breadcrumb row) is charcoal with an amber bottom
line, the active sidebar item has an amber marker, and the login panel is charcoal with amber step
numbers and edge. Nothing clickable is amber, so it never reads as a warning.

Login / sign-up layout (`$tata_letak = 'auth'`, `main.halaman-masuk`): one centred card. Left, a
charcoal panel with the Undiksha logo, the tagline and the three steps (lg and up); right, the Sistem
Informasi logo and the form with Bootstrap floating labels, in the same brand teal. Registration refuses an e-mail or NIM that is already
registered (case-insensitive), with a message that says what to do.

Layout contract — a page sets these before including the components:

| Variable | Used by | Meaning |
|---|---|---|
| `$judul_halaman` | `kepala.php` | Browser tab title |
| `$tata_letak` | `kepala.php`, `kaki.php` | `'aplikasi'` (default) or `'auth'` |
| `$css_tambahan` / `$js_tambahan` | `kepala.php` / `kaki.php` | `'datatables'`, `'sweetalert2'` |
| `$menu_aktif` | `navigasi.php` | Active sidebar key |
| `$remah` | `navigasi.php` | Breadcrumb `[['Label', 'path.php' or null], …]` |
| `$aksi_header` | `navigasi.php` | Trusted HTML on the right of the page header |
| `$skrip_halaman` | `kaki.php` | Trusted inline JS for the page |

Order: `require konfigurasi/aplikasi.php` → guards → `kepala.php` → `navigasi.php` (not on
auth pages) → content → `kaki.php`. The logged-in user is `$_SESSION['pengguna']` with keys
`id`, `nama`, `surel`, `peran` (`pengguna_masuk()`). `<form data-konfirmasi="…">` asks for
confirmation (SweetAlert2 when loaded, otherwise `confirm()`). `<form novalidate data-validasi>`
runs the browser check first and shows the Bootstrap `.invalid-feedback` texts. `[data-lihat-sandi]`
toggles a password field. The Tim Media review page shows the data first (a resubmission opens with
the last rejection reason) and keeps two buttons (Tolak / Terima) in the page header, which stays
visible while scrolling; they open Bootstrap dialogs; a decision refused by the server reopens its dialog
(`data-buka="1"`) with the messages inside (`$daftar_flash` for `komponen/pesan.php`).

Page mapping (template page → RAMS page):

| Template | RAMS |
|---|---|
| `signin.html` | `masuk.php` |
| `signup.html` | `daftar.php` |
| `index.html` header + sidebar + footer | `komponen/kepala.php`, `navigasi.php`, `kaki.php` |
| `index.html` / `analytics.html` stat cards + charts | `mahasiswa/dasbor.php`, `media/dasbor.php` |
| `table.html` / `docs/datatables.html` | `mahasiswa/pengajuan.php`, `media/pengajuan.php`, `media/pengguna.php` |
| `form.html` / `new-project.html` | `tambah_pengajuan.php`, `ubah_pengajuan.php` |
| `project-details.html` | `detail_pengajuan.php` (both roles) |
| `my-profile.html` / `account-settings.html` | `mahasiswa/profil.php` |
| `404.html` | access denied / not found |

Branding: replace "BVite" with "RAMS", strip demo menus (chat, wallet, calendar…), keep one
theme. RAMS-specific styling goes in `aset/css/gaya.css`, behaviour in `aset/js/skrip.js`.

## 4. Directory layout

Follows spec §11, with the project root as `rams/`. Additions marked **(+)**.

```
index.php                      public landing page (layout 'publik')
masuk.php  daftar.php  keluar.php
autentikasi.php                login handler
proses_daftar.php              registration handler
konfigurasi/aplikasi.php (+)   bootstrap: session, base url, url()/aset()/e(), flash
konfigurasi/basis_data.php     db(): shared mysqli connection, exceptions on error
konfigurasi/basis_data.lokal.contoh.php (+)  template for gitignored local credentials
konfigurasi/fungsi.php (+)     helpers: csrf, input, validators, reference lists, labels, session
konfigurasi/pengajuan.php (+)  validasi_pengajuan(), hak_mahasiswa(), ambil_pengajuan_milik(), ambil_pengajuan(), riwayat/publikasi queries,
                               periksa_isian_publikasi() (shared publication-link checks)
konfigurasi/laporan.php (+)    recap filters and aggregates (by kategori, tingkat, month × status), chart data
konfigurasi/batas_percobaan.php (+)  login throttling
pemeriksaan/cek_autentikasi.php  pemeriksaan/cek_media.php
pemeriksaan/cek_mahasiswa.php (+)   (guards also enforce a 20-minute idle timeout and re-read the account)
mahasiswa/ dasbor, pengajuan, tambah_pengajuan, ubah_pengajuan, detail_pengajuan, profil (+)
media/     dasbor, pengajuan, detail_pengajuan, publikasi, pengguna, laporan, ekspor_laporan (+ CSV)
aksi/      simpan_pengajuan, ubah_pengajuan, hapus_pengajuan, tolak_pengajuan, simpan_publikasi,
           ubah_publikasi (+ correct a link), ubah_profil (+), simpan_pengguna (+)
komponen/  kepala, navigasi, kaki, pesan (+ flash), ikon (+ inline SVG), kartu_statistik (+), form_publikasi (+),
           form_pengajuan (+ shared add/edit form), rincian_pengajuan (+ shared detail view)
aset/css/gaya.css  aset/js/skrip.js  aset/vendor/bvite/ (+)
basis_data/rams.sql            schema + seed (one media account, sample mahasiswa)
docs/PLANNING.md  README.md
.htaccess (+)  server_lokal.php (+)   keep internal folders, dotfiles, docs and the SQL dump private (Apache / php -S)
```

## 5. Business rules → where they are enforced

| # | Rule | Enforcement |
|---|---|---|
| 1 | Public registration = `mahasiswa` only; NIM required | `proses_daftar.php` hardcodes `peran='mahasiswa'`, validates NIM, unique `surel`/`nomor_identitas` |
| — | Mahasiswa e-mail = campus domain (project decision, not in the spec) | `surel_kampus()` / `DOMAIN_SUREL_MAHASISWA` (`student.undiksha.ac.id`) checked whenever a mahasiswa e-mail is set or changed: `proses_daftar.php`, `aksi/ubah_profil.php`, `aksi/simpan_pengguna.php`; unchanged existing addresses (sample `@rams.test`) stay valid; Tim Media e-mails are free |
| 2 | New submission = `terkirim` | `simpan_pengajuan.php` (and DB default) |
| 3 | Mahasiswa sees/edits only own data | every query filters `id_pengguna = $_SESSION` |
| 4 | Edit/delete `terkirim` only if no `riwayat_verifikasi`; `tolak` can be fixed & resubmitted | `ubah_pengajuan.php` / `hapus_pengajuan.php` re-check status **and** riwayat count inside a transaction (`SELECT … FOR UPDATE`) |
| 5 | Only media changes `terkirim` → `tolak`/`terbit` | `cek_media.php` + status check in `tolak_pengajuan.php` / `simpan_publikasi.php` |
| 6 | Rejection requires reason | server-side non-empty `catatan` |
| 7 | `terbit` needs ≥1 valid URL; extra links allowed | `filter_var(FILTER_VALIDATE_URL)` + http/https only |
| 8 | `terbit` cannot be edited/deleted by mahasiswa | same check as rule 4 |
| 9 | Status change + riwayat/publikasi in one transaction | `begin_transaction()` / `commit()` / `rollback()` |
| 10 | Role, ownership, input, category pair, transitions validated server-side | shared validators in `fungsi.php` |

Status transitions (server-side whitelist):

| Action | From | To | Writes |
|---|---|---|---|
| Submit | — | `terkirim` | `pengajuan` |
| Edit / delete | `terkirim` with no riwayat | `terkirim` / deleted | `pengajuan` |
| Fix & resubmit | `tolak` | `terkirim` | `pengajuan` (riwayat kept) |
| Reject | `terkirim` | `tolak` | `pengajuan.status` + `riwayat_verifikasi(tolak, catatan)` |
| Publish | `terkirim` | `terbit` | `pengajuan.status` + `riwayat_verifikasi(terbit)` + `publikasi` |
| Add link | `terbit` | `terbit` | `publikasi` only |
| Edit link (media, URL, date; same checks as publish, no duplicate URL) | `terbit` | `terbit` | that `publikasi` row only (publisher and riwayat unchanged) |

## 6. Categories (fixed in form, validated in PHP)

Single PHP array in `fungsi.php`, emitted to JS as JSON so form and server cannot drift:

- **akademik**: Kompetisi pemrograman, Karya tulis ilmiah, Olimpiade, Desain UI/UX,
  Penghargaan makalah terbaik, Inovasi
- **nonakademik**: Olahraga, Seni dan budaya, Kewirausahaan, Kepemimpinan, Minat dan bakat

`skrip.js` fills the subcategory `<select>` on category change. Levels:
`institusi, kabupaten_kota, provinsi, nasional, internasional`.

## 7. Security baseline

- `password_hash()` / `password_verify()`; `session_regenerate_id(true)` on login.
- Prepared statements only (`mysqli::prepare` + `bind_param`).
- Output escaped with `htmlspecialchars` helper `e()`.
- CSRF token on every POST form; actions accept POST only.
- Session cookie `httponly`, `samesite=Lax`.
- Time zone: `ZONA_WAKTU` in `konfigurasi/aplikasi.php` (Asia/Makassar, WITA); the MySQL session gets the same offset so `NOW()` and PHP times agree.
- Response headers (`konfigurasi/aplikasi.php`): CSP with a per-request nonce for the two inline
  scripts (`csp_nonce()`; no inline event handlers — print buttons use `data-cetak`), frame,
  nosniff, referrer and permissions headers; HSTS + `Secure` cookie on HTTPS. No third-party origin:
  the template's DM Sans / Jost are self-hosted (`aset/css/huruf.css`, `aset/vendor/fonts/`, latin
  + latin-ext variable woff2, SIL OFL 1.1), and every CDN `@import` was removed from
  `aset/vendor/bvite/css/style.min.css`.
- Errors are displayed only in development (`mode_pengembangan()`: php -S, or a direct request
  from 127.0.0.1/::1); otherwise logged, with a generic 500 page.
- Login throttling (`konfigurasi/batas_percobaan.php`): 5 failures per e-mail + IP or 20 per IP in
  15 minutes; hashed counter files in the system temp folder (no fifth table).
- Seed passwords (`KATA_SANDI_CONTOH`) trigger a change-password warning on login and are refused
  as new passwords.
- Charts: `.grafik-batang[data-grafik]` (skrip.js, ApexCharts), one series in `--grafik-batang` —
  the brand teal (#007a63 light / #2dd4aa dark, >= 3:1 on the card surface); they re-render on a theme switch (`rams:tema`
  event). Reports always show the numbers as tables.
- Status badges (`badge_status()`): muted slate / brick / leaf tones per theme, text >= 5:1 on its
  tint, fixed minimum width so columns line up.
- Locks use plain `SELECT … FOR UPDATE` (no `FOR UPDATE OF`) so the app also runs on MariaDB/XAMPP.
- Spec has no "aktif" column, so an account that owns data (pengajuan, riwayat, publikasi) cannot
  be deleted (FK, checked in a transaction); nobody can delete their own account. The role is
  fixed after creation. A deleted account is logged out on its next request.

## 8. Work phases (one commit per item)

| Phase | Deliverable | Commit | Status |
|---|---|---|---|
| 0 | `git init`, `.gitignore`, `.claude/rules/git-commits.md`, README | `chore(repo): …` | done |
| 1 | `basis_data/rams.sql` (spec schema + seed) | `feat(db): …` | done |
| 2 | `konfigurasi/aplikasi.php` (session, `url()`, `e()`, flash), BVite assets, `komponen/` layout, `gaya.css`, `skrip.js` | `feat(core)`, `feat(ui): …` | done |
| 3 | DB connection, CSRF, validators, categories, guards (`konfigurasi/`, `pemeriksaan/`) | `feat(core): …` | done |
| 4 | Register, login, logout (POST + CSRF), `index.php` redirect | `feat(auth): …` | done |
| 5 | Mahasiswa: add, list + search, detail, edit/resubmit, delete | `feat(pengajuan): …` | done |
| 6 | Mahasiswa dashboard (counts, rejected alert, latest 5) + profile (name, e-mail with password check, password) | `feat(mahasiswa): …` | done |
| 7 | Media: list + filters (kategori, tingkat, tanggal kegiatan range, status, search), detail, reject | `feat(verifikasi): …` | done |
| 8 | Media: publish (media, URL, date ≥ activity date, not in the future; first link -> Terbit + history), add links (no duplicates), `publikasi.php` list with filters | `feat(publikasi): …` | done |
| 9 | Media: users page (list + search/role filter, add media or mahasiswa account, edit name/identity/e-mail, set password with own-password confirmation, delete accounts without data) | `feat(pengguna): …` | done |
| 10 | Media dashboard (counts, submissions per month, per level, waiting queue) + `laporan.php` (filters: activity period, kategori, tingkat, status; recap by kategori/subkategori, tingkat, month × status; list; printable) | `feat(laporan): …` | done |
| 12 | Hardening: security headers + CSP, production error handling, login throttling, seed-password warning, CSV export, go-live guide (README) | `feat(core)`, `feat(auth)`, `feat(laporan)` | done (102 HTTP checks) |
| 14 | Public landing page at `index.php` (layout `'publik'` in `kepala.php` / `kaki.php`): hero with a recap of published achievements, three-step timeline, gallery (filter panel with counts + list), sign-up band; only status terbit, name but no NIM/e-mail | `feat(ui)`, `feat(auth)` | done |
| 13 | Media: correct a recorded publication link ("Ubah" per link on the detail page opens a dialog; `aksi/ubah_publikasi.php`) | `feat(pengajuan)`, `feat(publikasi)`, `feat(verifikasi)` | done |
| 11 | Full test pass (checklist below, 85 automated HTTP checks + browser), docs, login illustration, private internal files | `fix(core)`, `style(ui)`, `docs: …` | done |

## 9. Test checklist

All items passed on 2026-12-16 (85 HTTP checks against a throwaway MySQL + the PHP server, plus a
browser pass in light and dark mode). Besides the list below the pass covered: CSRF on every
action, role guards for guests/mahasiswa/media on every page, XSS (`<script>` in a title is escaped
on all lists, details, dashboards and the report), SQL metacharacters in every search filter,
ownership of edit/delete, session cookie flags, and that internal files answer 404.


- Register without NIM / duplicate email → rejected with Indonesian message.
- Mahasiswa opens another user's `detail_pengajuan.php?id=…` → denied.
- Mahasiswa opens any `media/*` page → denied; media opens `mahasiswa/*` → denied.
- Wrong subcategory posted for a category (edited via devtools) → rejected.
- Edit/delete a `terkirim` that has riwayat (resubmitted) → refused.
- Reject with empty reason → refused; with reason → `tolak` + riwayat row.
- Resubmit `tolak` → `terkirim`, old riwayat still visible in detail.
- Publish with invalid URL → refused; valid → `terbit` + riwayat + publikasi; add 2nd link.
- Edit a link: invalid URL / future date / date before the activity / another link's URL / link of
  another submission / non-`terbit` submission / mahasiswa / no CSRF → refused; valid → that row
  only, status and riwayat unchanged; no change → info message.
- Mahasiswa edit/delete on `terbit` → refused.
- Dashboard counts match the table for both roles; report filters by period.

## 10. Open points / spec notes

- Spec §8.1.4 renders `situs_web` garbled; the SQL in §9 (`'situs_web'`) is used.
- Spec shows "Tim Media → Melihat pengajuan sendiri: –": media has no own submissions.
- "Pengelola" creating media accounts is handled by the seed account plus the users page.
