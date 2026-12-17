# Git commits

Separated Conventional Commits: one commit = one module / one backlog item.

```
<type>(<scope>): <summary>
```

- Summary in English, imperative, lower case, no trailing period, max ~72 chars.
- Never one big "initial commit". Shared changes (`feat(core)`, `feat(ui)`) are committed
  first, then the module that uses them.
- Keep docs (`docs/PLANNING.md`, `README.md`) current in the same commit as the change.
- Never commit `konfigurasi/basis_data.php` or any SQL dump other than `basis_data/rams.sql`.
- Push only when the user says so.

## Types

`feat`, `fix`, `refactor`, `style`, `docs`, `test`, `chore`, `build`

## Scopes

| Scope | Files |
|---|---|
| `repo` | `.gitignore`, `.claude/`, `CLAUDE.md`, `README.md` |
| `db` | `basis_data/rams.sql` |
| `core` | `konfigurasi/`, `pemeriksaan/`, `.htaccess`, `server_lokal.php` |
| `ui` | `komponen/`, `aset/` |
| `auth` | `masuk.php`, `daftar.php`, `autentikasi.php`, `proses_daftar.php`, `keluar.php`, `index.php` |
| `pengajuan` | `konfigurasi/pengajuan.php`, `komponen/form_pengajuan.php`, `komponen/rincian_pengajuan.php`, `mahasiswa/*pengajuan*`, `aksi/simpan_pengajuan.php`, `aksi/ubah_pengajuan.php`, `aksi/hapus_pengajuan.php` |
| `mahasiswa` | `mahasiswa/dasbor.php`, `mahasiswa/profil.php`, `aksi/ubah_profil.php` |
| `verifikasi` | `media/pengajuan.php`, `media/detail_pengajuan.php`, `aksi/tolak_pengajuan.php` |
| `publikasi` | `komponen/form_publikasi.php`, `media/publikasi.php`, `aksi/simpan_publikasi.php`, `aksi/ubah_publikasi.php` |
| `pengguna` | `media/pengguna.php`, `aksi/simpan_pengguna.php` |
| `laporan` | `konfigurasi/laporan.php`, `media/dasbor.php`, `media/laporan.php`, `media/ekspor_laporan.php` |
| `planning` | `docs/PLANNING.md` |

## Splitting

If a change touches two scopes, split it: stage per scope (`git add <paths>`) and commit the
shared scope first.
