<?php
/**
 * Submission (pengajuan) rules shared by the student pages and the aksi/ handlers.
 */

declare(strict_types=1);

require_once __DIR__ . '/fungsi.php';

/** Form fields of a submission, in form order. */
const KOLOM_PENGAJUAN = [
    'judul', 'kategori', 'subkategori', 'nama_kegiatan', 'penyelenggara', 'tanggal_kegiatan',
    'lokasi', 'tingkat_kegiatan', 'capaian', 'deskripsi', 'tautan_bukti',
];

/**
 * Read and validate the submission form from $_POST (spec §6.2, rule 10).
 * Returns [$data, $galat]: $data holds clean values (optional fields as null), $galat the
 * error messages in Indonesian.
 */
function validasi_pengajuan(): array
{
    $data = [];
    foreach (KOLOM_PENGAJUAN as $kolom) {
        $data[$kolom] = input($kolom);
    }
    $galat = [];

    $wajib = [
        'judul'            => ['Judul prestasi', 255],
        'nama_kegiatan'    => ['Nama kegiatan', 255],
        'penyelenggara'    => ['Penyelenggara', 150],
        'capaian'          => ['Capaian', 150],
        'deskripsi'        => ['Deskripsi', 5000],
    ];
    foreach ($wajib as $kolom => [$label, $maks]) {
        if ($data[$kolom] === '') {
            $galat[] = "$label wajib diisi.";
        } elseif (!panjang_maks($data[$kolom], $maks)) {
            $galat[] = "$label maksimal $maks karakter.";
        }
    }

    if (!isset(KATEGORI[$data['kategori']])) {
        $galat[] = 'Pilih kategori yang tersedia.';
    } elseif (!pasangan_kategori_valid($data['kategori'], $data['subkategori'])) {
        $galat[] = 'Subkategori tidak sesuai dengan kategori yang dipilih.';
    }

    if (!tanggal_valid($data['tanggal_kegiatan'])) {
        $galat[] = 'Tanggal kegiatan tidak valid.';
    } elseif ($data['tanggal_kegiatan'] > date('Y-m-d')) {
        $galat[] = 'Tanggal kegiatan tidak boleh melewati hari ini.';
    }

    if (!isset(TINGKAT[$data['tingkat_kegiatan']])) {
        $galat[] = 'Pilih tingkat kegiatan yang tersedia.';
    }

    if (!panjang_maks($data['lokasi'], 150)) {
        $galat[] = 'Lokasi maksimal 150 karakter.';
    }

    if ($data['tautan_bukti'] !== '' && !url_valid($data['tautan_bukti'])) {
        $galat[] = 'Tautan bukti harus berupa URL lengkap yang diawali http:// atau https://.';
    }

    $data['lokasi']       = $data['lokasi'] === '' ? null : $data['lokasi'];
    $data['tautan_bukti'] = $data['tautan_bukti'] === '' ? null : $data['tautan_bukti'];

    return [$data, $galat];
}

/**
 * What the owning student may still do with a submission (rules 4 and 8):
 *  - ubah:  Terkirim without any decision yet, or Tolak (fix and resubmit);
 *  - hapus: Terkirim without any decision yet.
 */
function hak_mahasiswa(string $status, int $jumlah_riwayat): array
{
    $belum_diputuskan = $status === 'terkirim' && $jumlah_riwayat === 0;
    return [
        'ubah'  => $belum_diputuskan || $status === 'tolak',
        'hapus' => $belum_diputuskan,
    ];
}

/**
 * A student's own submission plus its decision count, or null when it does not exist or
 * belongs to someone else. With $kunci the row is locked (SELECT … FOR UPDATE); call it
 * inside a transaction so the status checked is the status that gets changed (rule 9).
 */
function ambil_pengajuan_milik(int $id_pengajuan, int $id_pengguna, bool $kunci = false): ?array
{
    $sql = 'SELECT p.*, (SELECT COUNT(*) FROM riwayat_verifikasi r WHERE r.id_pengajuan = p.id_pengajuan) AS jumlah_riwayat
            FROM pengajuan p
            WHERE p.id_pengajuan = ? AND p.id_pengguna = ?' . ($kunci ? ' FOR UPDATE' : '');
    $stmt = db()->prepare($sql);
    $stmt->bind_param('ii', $id_pengajuan, $id_pengguna);
    $stmt->execute();
    $baris = $stmt->get_result()->fetch_assoc();
    if ($baris === null) {
        return null;
    }
    $baris['jumlah_riwayat'] = (int) $baris['jumlah_riwayat'];
    return $baris;
}

/**
 * Any submission with the submitting student's name, NIM and e-mail (Tim Media view), or null.
 * With $kunci the submission row is locked; call it inside a transaction.
 */
function ambil_pengajuan(int $id_pengajuan, bool $kunci = false): ?array
{
    $sql = 'SELECT p.*, u.nama_lengkap AS nama_pengusul, u.nomor_identitas AS nim_pengusul, u.surel AS surel_pengusul
            FROM pengajuan p JOIN pengguna u ON u.id_pengguna = p.id_pengguna
            WHERE p.id_pengajuan = ?' . ($kunci ? ' FOR UPDATE' : '');
    $stmt = db()->prepare($sql);
    $stmt->bind_param('i', $id_pengajuan);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

/** Decision history of a submission, newest first, with the reviewer's name. */
function ambil_riwayat(int $id_pengajuan): array
{
    $stmt = db()->prepare(
        'SELECT r.keputusan, r.catatan, r.diperiksa_pada, u.nama_lengkap AS pemeriksa
         FROM riwayat_verifikasi r JOIN pengguna u ON u.id_pengguna = r.id_pemeriksa
         WHERE r.id_pengajuan = ?
         ORDER BY r.diperiksa_pada DESC, r.id_verifikasi DESC'
    );
    $stmt->bind_param('i', $id_pengajuan);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/** Publication links of a submission, oldest first, with the publisher's name. */
function ambil_publikasi(int $id_pengajuan): array
{
    $stmt = db()->prepare(
        'SELECT p.id_publikasi, p.media_publikasi, p.tautan_publikasi, p.diterbitkan_pada, u.nama_lengkap AS penerbit
         FROM publikasi p JOIN pengguna u ON u.id_pengguna = p.id_penerbit
         WHERE p.id_pengajuan = ?
         ORDER BY p.diterbitkan_pada, p.id_publikasi'
    );
    $stmt->bind_param('i', $id_pengajuan);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/**
 * Check the posted publication fields (rule 7): media from the list, a full http(s) URL and a
 * real date that is not in the future. Returns [errors, date or null]. The check against the
 * activity date needs the locked submission row and stays in the handler.
 */
function periksa_isian_publikasi(string $media, string $tautan, string $waktu): array
{
    $galat = [];
    if (!isset(MEDIA_PUBLIKASI[$media])) {
        $galat[] = 'Pilih media publikasi yang tersedia.';
    }
    if (!url_valid($tautan)) {
        $galat[] = 'URL publikasi harus berupa URL lengkap yang diawali http:// atau https:// (maks. 500 karakter).';
    }
    $waktu_terbit = DateTime::createFromFormat('!Y-m-d\TH:i', $waktu);
    if ($waktu_terbit === false || $waktu_terbit->format('Y-m-d\TH:i') !== $waktu) {
        $galat[]      = 'Tanggal publikasi tidak valid.';
        $waktu_terbit = null;
    } elseif ($waktu_terbit > new DateTime('+5 minutes')) {
        $galat[] = 'Tanggal publikasi tidak boleh di masa depan. Catat tautan setelah konten benar-benar terbit.';
    }
    return [$galat, $waktu_terbit];
}

/** Positive integer id from a query/form value, or 0. */
function id_dari(string $nilai): int
{
    return ctype_digit($nilai) ? (int) $nilai : 0;
}
