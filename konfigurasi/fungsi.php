<?php
/**
 * Shared helpers: reference lists, CSRF, form input, validation, labels and session handling.
 * Public pages require this file; protected pages require a guard in pemeriksaan/ instead.
 */

declare(strict_types=1);

require_once __DIR__ . '/aplikasi.php';
require_once __DIR__ . '/basis_data.php';

// ---------------------------------------------------------------------------
// Reference lists (spec §4, §6.2, §8). The form and the server use the same lists.
// ---------------------------------------------------------------------------

const KATEGORI = [
    'akademik' => [
        'label'       => 'Akademik',
        'subkategori' => [
            'Kompetisi pemrograman',
            'Karya tulis ilmiah',
            'Olimpiade',
            'Desain UI/UX',
            'Penghargaan makalah terbaik',
            'Inovasi',
        ],
    ],
    'nonakademik' => [
        'label'       => 'Nonakademik',
        'subkategori' => [
            'Olahraga',
            'Seni dan budaya',
            'Kewirausahaan',
            'Kepemimpinan',
            'Minat dan bakat',
        ],
    ],
];

const TINGKAT = [
    'institusi'      => 'Institusi',
    'kabupaten_kota' => 'Kabupaten/Kota',
    'provinsi'       => 'Provinsi',
    'nasional'       => 'Nasional',
    'internasional'  => 'Internasional',
];

const STATUS = [
    'terkirim' => 'Terkirim',
    'tolak'    => 'Tolak',
    'terbit'   => 'Terbit',
];

const MEDIA_PUBLIKASI = [
    'instagram' => 'Instagram',
    'situs_web' => 'Situs Web',
    'facebook'  => 'Facebook',
    'lainnya'   => 'Lainnya',
];

const PERAN = [
    'mahasiswa' => 'Mahasiswa',
    'media'     => 'Tim Media',
];

const NAMA_BULAN = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli',
    'Agustus', 'September', 'Oktober', 'November', 'Desember'];

/**
 * Passwords of the sample accounts in basis_data/rams.sql (public in the repository). Logging in
 * with one asks the user to change it, and none of them is accepted as a new password.
 */
const KATA_SANDI_CONTOH = ['Media#2026', 'Mahasiswa#2026'];

/**
 * Mahasiswa accounts use the campus e-mail domain. Checked whenever a mahasiswa e-mail is set or
 * changed (sign-up, profile, users page); existing addresses (e.g. the sample @rams.test accounts)
 * stay valid until they are changed.
 */
const DOMAIN_SUREL_MAHASISWA = 'student.undiksha.ac.id';

/** Log a user out after this many seconds without a request (20 minutes). */
const BATAS_DIAM_SESI = 1200;

// ---------------------------------------------------------------------------
// CSRF
// ---------------------------------------------------------------------------

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

/** Hidden input to place inside every POST form. */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

/**
 * Allow only a POST request with a valid CSRF token; otherwise go back to $kembali.
 * Every handler in aksi/ and every form handler starts with this call.
 */
function wajib_post(string $kembali): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        alihkan($kembali);
    }
    $token = $_POST['csrf'] ?? '';
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        set_flash('danger', 'Sesi formulir sudah kedaluwarsa. Silakan coba lagi.');
        alihkan($kembali);
    }
}

// ---------------------------------------------------------------------------
// Form input
// ---------------------------------------------------------------------------

/** Trimmed string from $_POST ('' when missing or not a string). */
function input(string $nama): string
{
    $nilai = $_POST[$nama] ?? '';
    return is_string($nilai) ? trim($nilai) : '';
}

/** Trimmed string from $_GET ('' when missing or not a string). */
function kueri(string $nama): string
{
    $nilai = $_GET[$nama] ?? '';
    return is_string($nilai) ? trim($nilai) : '';
}

/** Keep the submitted values (except the listed fields) to refill the form after a redirect. */
function simpan_input_lama(array $kecuali = []): void
{
    $data = [];
    foreach ($_POST as $kunci => $nilai) {
        if (is_string($nilai) && $kunci !== 'csrf' && !in_array($kunci, $kecuali, true)) {
            $data[$kunci] = $nilai;
        }
    }
    $_SESSION['input_lama'] = $data;
}

/** Return and clear the values kept by simpan_input_lama(). */
function ambil_input_lama(): array
{
    $data = $_SESSION['input_lama'] ?? [];
    unset($_SESSION['input_lama']);
    return $data;
}

// ---------------------------------------------------------------------------
// Validation
// ---------------------------------------------------------------------------

function panjang_maks(string $nilai, int $maks): bool
{
    return mb_strlen($nilai) <= $maks;
}

/** Absolute http(s) URL of at most 500 characters. */
function url_valid(string $nilai): bool
{
    return strlen($nilai) <= 500
        && filter_var($nilai, FILTER_VALIDATE_URL) !== false
        && preg_match('#^https?://#i', $nilai) === 1;
}

/** Real calendar date in Y-m-d format. */
function tanggal_valid(string $nilai): bool
{
    $tanggal = DateTime::createFromFormat('!Y-m-d', $nilai);
    return $tanggal !== false && $tanggal->format('Y-m-d') === $nilai;
}

/** Error message for a new password and its confirmation, or null when both are fine. */
function galat_kata_sandi_baru(string $kata_sandi, string $konfirmasi): ?string
{
    if (strlen($kata_sandi) < 8) {
        return 'Kata sandi minimal 8 karakter.';
    }
    if (strlen($kata_sandi) > 72) {
        return 'Kata sandi maksimal 72 karakter.';
    }
    if ($kata_sandi !== $konfirmasi) {
        return 'Konfirmasi kata sandi tidak sama.';
    }
    if (in_array($kata_sandi, KATA_SANDI_CONTOH, true)) {
        return 'Kata sandi tersebut adalah kata sandi contoh yang tercantum di data awal. Pilih kata sandi lain.';
    }
    return null;
}

/** Raw (untrimmed) password field from $_POST. */
function input_kata_sandi(string $nama): string
{
    $nilai = $_POST[$nama] ?? '';
    return is_string($nilai) ? $nilai : '';
}

/** NIM / identity number: letters and digits only, 5–30 characters. */
function nim_valid(string $nim): bool
{
    return preg_match('/^[A-Za-z0-9]{5,30}$/', $nim) === 1;
}

/** The e-mail is well-formed and fits the column. */
function surel_valid(string $surel): bool
{
    return $surel !== '' && panjang_maks($surel, 150) && filter_var($surel, FILTER_VALIDATE_EMAIL) !== false;
}

/** The e-mail ends with the campus domain for mahasiswa (DOMAIN_SUREL_MAHASISWA). */
function surel_kampus(string $surel): bool
{
    return str_ends_with(mb_strtolower($surel), '@' . DOMAIN_SUREL_MAHASISWA);
}

/** Error shown when a mahasiswa e-mail is not a campus address. */
function galat_surel_kampus(): string
{
    return 'Gunakan email kampus yang berakhiran @' . DOMAIN_SUREL_MAHASISWA . '.';
}

/** The subcategory belongs to the category (spec §4, rule 10). */
function pasangan_kategori_valid(string $kategori, string $subkategori): bool
{
    return isset(KATEGORI[$kategori])
        && in_array($subkategori, KATEGORI[$kategori]['subkategori'], true);
}

// ---------------------------------------------------------------------------
// Labels and formatting
// ---------------------------------------------------------------------------

function badge_status(string $status): string
{
    $label = STATUS[$status] ?? $status;
    return '<span class="badge-status status-' . e($status) . '">' . e($label) . '</span>';
}

/** Indonesian date, e.g. "12 Oktober 2026" (with time when $dengan_jam). */
function format_tanggal(?string $nilai, bool $dengan_jam = false): string
{
    if ($nilai === null || $nilai === '') {
        return '-';
    }
    $waktu = strtotime($nilai);
    if ($waktu === false) {
        return '-';
    }
    $hasil = date('j', $waktu) . ' ' . NAMA_BULAN[(int) date('n', $waktu)] . ' ' . date('Y', $waktu);
    return $dengan_jam ? $hasil . ', ' . date('H:i', $waktu) : $hasil;
}

/** Month label from "YYYY-MM": "Oktober 2026", or "Okt 2026" when $singkat. */
function format_bulan(string $tahun_bulan, bool $singkat = false): string
{
    [$tahun, $bulan] = array_map('intval', explode('-', $tahun_bulan) + [1 => 0]);
    if (!isset(NAMA_BULAN[$bulan])) {
        return $tahun_bulan;
    }
    $nama = NAMA_BULAN[$bulan];
    return ($singkat ? mb_substr($nama, 0, 3) : $nama) . ' ' . $tahun;
}

// ---------------------------------------------------------------------------
// Session and access
// ---------------------------------------------------------------------------

/** Home page of a role. */
function beranda_peran(string $peran): string
{
    return $peran === 'media' ? 'media/dasbor.php' : 'mahasiswa/dasbor.php';
}

/** Store the authenticated user in a fresh session id. */
function mulai_sesi_pengguna(array $baris): void
{
    session_regenerate_id(true);
    $_SESSION['pengguna'] = [
        'id'    => (int) $baris['id_pengguna'],
        'nama'  => $baris['nama_lengkap'],
        'surel' => $baris['surel'],
        'peran' => $baris['peran'],
    ];
    $_SESSION['aktivitas_terakhir'] = time();
    unset($_SESSION['csrf']);
}

/** Destroy the session and start an empty one (so a flash message can still be shown). */
function akhiri_sesi(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
    session_start();
    session_regenerate_id(true);
}

/** Send a user who opened a page outside their role back to their own home page. */
function tolak_akses(): never
{
    set_flash('danger', 'Anda tidak memiliki akses ke halaman tersebut.');
    $pengguna = pengguna_masuk();
    alihkan($pengguna ? beranda_peran($pengguna['peran']) : 'masuk.php');
}

// ---------------------------------------------------------------------------
// Statistics
// ---------------------------------------------------------------------------

/**
 * Submission counts per status. With $id_pengguna only that student's submissions.
 * Returns ['total' => n, 'terkirim' => n, 'tolak' => n, 'terbit' => n].
 */
function hitung_status(?int $id_pengguna = null): array
{
    $hasil = ['total' => 0, 'terkirim' => 0, 'tolak' => 0, 'terbit' => 0];

    if ($id_pengguna === null) {
        $stmt = db()->prepare('SELECT status, COUNT(*) AS jumlah FROM pengajuan GROUP BY status');
    } else {
        $stmt = db()->prepare('SELECT status, COUNT(*) AS jumlah FROM pengajuan WHERE id_pengguna = ? GROUP BY status');
        $stmt->bind_param('i', $id_pengguna);
    }
    $stmt->execute();
    foreach ($stmt->get_result() as $baris) {
        $hasil[$baris['status']] = (int) $baris['jumlah'];
        $hasil['total'] += (int) $baris['jumlah'];
    }
    return $hasil;
}
