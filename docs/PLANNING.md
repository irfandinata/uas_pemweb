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
| Dev server | `php -S localhost:8000` from the project root (no need to move into `C:\laragon\www`) |
| DB config | `konfigurasi/basis_data.php` reads host/user/pass/name; a `konfigurasi/basis_data.contoh.php` is committed, the real one is gitignored |

## 3. Template usage (BVite)

The template ships prebuilt assets, so **no npm/Vite build** is needed. Only the files we use
are copied into `aset/vendor/bvite/`:

| From template `src/assets/` | Used for |
|---|---|
| `css/style.min.css` | Whole theme (layout, sidebar, cards, forms) |
| `bundles/libscripts.bundle.js` | Bootstrap + jQuery base |
| `js/main.js` | Sidebar toggle, theme switch |
| `bundles/dataTables.bundle.js`, `css/dataTables.min.css` | Lists (pengajuan, pengguna) |
| `bundles/apexcharts.bundle.js` | Dashboard / report charts |
| `bundles/sweetalert2.bundle.js`, `css/sweetalert2.min.css` | Delete / reject confirmations |
| `fonts/`, needed `images/` (favicon, logo, login image) | Branding |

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
index.php                      redirect by role / to masuk.php
masuk.php  daftar.php  keluar.php
autentikasi.php                login handler
proses_daftar.php              registration handler
konfigurasi/basis_data.php     mysqli connection (gitignored)
konfigurasi/basis_data.contoh.php (+)
konfigurasi/fungsi.php (+)     helpers: e(), csrf, flash, redirect, category list, validators
pemeriksaan/cek_autentikasi.php  pemeriksaan/cek_media.php
pemeriksaan/cek_mahasiswa.php (+)
mahasiswa/ dasbor, pengajuan, tambah_pengajuan, ubah_pengajuan, detail_pengajuan, profil (+)
media/     dasbor, pengajuan, detail_pengajuan, publikasi, pengguna, laporan
aksi/      simpan_pengajuan, ubah_pengajuan, hapus_pengajuan, tolak_pengajuan, simpan_publikasi,
           ubah_profil (+), simpan_pengguna (+)
komponen/  kepala, navigasi, kaki
aset/css/gaya.css  aset/js/skrip.js  aset/vendor/bvite/ (+)
basis_data/rams.sql            schema + seed (one media account, sample mahasiswa)
docs/PLANNING.md  README.md
```

## 5. Business rules → where they are enforced

| # | Rule | Enforcement |
|---|---|---|
| 1 | Public registration = `mahasiswa` only; NIM required | `proses_daftar.php` hardcodes `peran='mahasiswa'`, validates NIM, unique `surel`/`nomor_identitas` |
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
- Spec has no "aktif" column, so users are not deleted when they own data (FK); the user page
  lists users and adds media accounts.

## 8. Work phases (one commit per item)

| Phase | Deliverable | Commit |
|---|---|---|
| 0 | `git init`, `.gitignore`, `.claude/rules/git-commits.md`, README | `chore(repo): …` |
| 1 | `basis_data/rams.sql` (spec schema + seed) | `feat(db): …` |
| 2 | Copy BVite assets, `komponen/` layout, `gaya.css`, branding | `feat(ui): …` |
| 3 | Config, helpers, guards (`konfigurasi/`, `pemeriksaan/`) | `feat(core): …` |
| 4 | Register, login, logout, `index.php` redirect | `feat(auth): …` |
| 5 | Mahasiswa: add, list + search, detail, edit/resubmit, delete | `feat(pengajuan): …` |
| 6 | Mahasiswa dashboard + profile | `feat(mahasiswa): …` |
| 7 | Media: list + filters (kategori, tingkat, tanggal, status), detail, reject | `feat(verifikasi): …` |
| 8 | Media: publish + add links, `publikasi.php` list | `feat(publikasi): …` |
| 9 | Media: users page (list, add media account) | `feat(pengguna): …` |
| 10 | Media dashboard + `laporan.php` (by kategori, tingkat, periode; printable) | `feat(laporan): …` |
| 11 | Manual test pass (checklist below), docs update | `test/docs: …` |

## 9. Test checklist (manual, in browser)

- Register without NIM / duplicate email → rejected with Indonesian message.
- Mahasiswa opens another user's `detail_pengajuan.php?id=…` → denied.
- Mahasiswa opens any `media/*` page → denied; media opens `mahasiswa/*` → denied.
- Wrong subcategory posted for a category (edited via devtools) → rejected.
- Edit/delete a `terkirim` that has riwayat (resubmitted) → refused.
- Reject with empty reason → refused; with reason → `tolak` + riwayat row.
- Resubmit `tolak` → `terkirim`, old riwayat still visible in detail.
- Publish with invalid URL → refused; valid → `terbit` + riwayat + publikasi; add 2nd link.
- Mahasiswa edit/delete on `terbit` → refused.
- Dashboard counts match the table for both roles; report filters by period.

## 10. Open points / spec notes

- Spec §8.1.4 renders `situs_web` garbled; the SQL in §9 (`'situs_web'`) is used.
- Spec shows "Tim Media → Melihat pengajuan sendiri: –": media has no own submissions.
- "Pengelola" creating media accounts is handled by the seed account plus the users page.
