<?php
/**
 * User management by Tim Media (spec §3 "Mengelola pengguna", §6.1).
 *   aksi=tambah : create a mahasiswa or media account (NIM required for mahasiswa, rule 1);
 *   aksi=ubah   : name, identity number, e-mail (the role never changes, so ownership and
 *                 decision history stay consistent);
 *   aksi=sandi  : set a new password; the acting Tim Media confirms with their own password;
 *   aksi=hapus  : delete an account that owns no data and is not the acting user.
 */

declare(strict_types=1);

require_once __DIR__ . '/../pemeriksaan/cek_media.php';

$aksi = input('aksi');
$id   = (int) input('id_pengguna');

$halaman_daftar = 'media/pengguna.php';
$halaman_ubah   = 'media/pengguna.php?ubah=' . $id;
$kembali        = match ($aksi) {
    'tambah' => 'media/pengguna.php?tambah=1',
    'ubah', 'sandi', 'hapus' => $id > 0 ? $halaman_ubah : $halaman_daftar,
    default  => $halaman_daftar,
};
wajib_post($kembali);

$db = db();

/** @return array<string, mixed>|null */
function ambil_akun(int $id): ?array
{
    $stmt = db()->prepare(
        'SELECT id_pengguna, nama_lengkap, nomor_identitas, surel, peran FROM pengguna WHERE id_pengguna = ?'
    );
    $stmt->bind_param('i', $id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc() ?: null;
}

/**
 * Validate name, identity number and e-mail, including uniqueness against other accounts.
 *
 * @return array{0: array{nama: string, nim: ?string, surel: string}, 1: list<string>}
 */
function validasi_data_akun(string $peran, ?int $kecuali_id, ?string $surel_lama = null): array
{
    $nama  = input('nama_lengkap');
    $nim   = input('nomor_identitas');
    $surel = mb_strtolower(input('surel'));
    $galat = [];

    if ($nama === '') {
        $galat[] = 'Nama lengkap wajib diisi.';
    } elseif (!panjang_maks($nama, 150)) {
        $galat[] = 'Nama lengkap maksimal 150 karakter.';
    }

    if ($nim === '') {
        if ($peran === 'mahasiswa') {
            $galat[] = 'NIM wajib diisi untuk mahasiswa.';
        }
    } elseif (!nim_valid($nim)) {
        $galat[] = 'NIM/nomor identitas hanya boleh berisi huruf dan angka, 5–30 karakter.';
    }

    if (!surel_valid($surel)) {
        $galat[] = 'Format email tidak valid.';
    } elseif ($peran === 'mahasiswa' && $surel !== mb_strtolower((string) $surel_lama) && !surel_kampus($surel)) {
        $galat[] = galat_surel_kampus();
    }

    if ($galat === []) {
        $lain = $kecuali_id ?? 0;
        $cek  = db()->prepare(
            'SELECT surel, nomor_identitas FROM pengguna WHERE (surel = ? OR nomor_identitas = ?) AND id_pengguna <> ?'
        );
        $cek->bind_param('ssi', $surel, $nim, $lain);
        $cek->execute();
        foreach ($cek->get_result() as $baris) {
            if (mb_strtolower($baris['surel']) === $surel) {
                $galat[] = 'Email sudah dipakai akun lain.';
            }
            if ($nim !== '' && $baris['nomor_identitas'] !== null && strcasecmp($baris['nomor_identitas'], $nim) === 0) {
                $galat[] = 'NIM/nomor identitas sudah dipakai akun lain.';
            }
        }
    }

    return [['nama' => $nama, 'nim' => $nim === '' ? null : $nim, 'surel' => $surel], array_values(array_unique($galat))];
}

/** Stop with the given errors, keeping the form input (never the passwords). */
function gagal(array|string $galat, string $kembali): never
{
    simpan_input_lama(['kata_sandi', 'konfirmasi_kata_sandi', 'kata_sandi_anda']);
    set_flash('danger', $galat);
    alihkan($kembali);
}

switch ($aksi) {
    case 'tambah':
        $peran = input('peran');
        if (!isset(PERAN[$peran])) {
            gagal('Pilih peran pengguna.', $kembali);
        }
        [$data, $galat] = validasi_data_akun($peran, null);
        $kata_sandi = input_kata_sandi('kata_sandi');
        if (($galat_sandi = galat_kata_sandi_baru($kata_sandi, input_kata_sandi('konfirmasi_kata_sandi'))) !== null) {
            $galat[] = $galat_sandi;
        }
        if ($galat !== []) {
            gagal($galat, $kembali);
        }

        $hash = password_hash($kata_sandi, PASSWORD_DEFAULT);
        try {
            $simpan = $db->prepare(
                'INSERT INTO pengguna (nama_lengkap, nomor_identitas, surel, kata_sandi, peran) VALUES (?, ?, ?, ?, ?)'
            );
            $simpan->bind_param('sssss', $data['nama'], $data['nim'], $data['surel'], $hash, $peran);
            $simpan->execute();
        } catch (mysqli_sql_exception $galat_db) {
            if ($galat_db->getCode() !== 1062) {
                throw $galat_db;
            }
            gagal('Email atau NIM/nomor identitas sudah dipakai akun lain.', $kembali);
        }

        set_flash('success', 'Akun ' . PERAN[$peran] . ' "' . $data['nama'] . '" berhasil dibuat.');
        alihkan($halaman_daftar);

    case 'ubah':
        $akun = ambil_akun($id);
        if ($akun === null) {
            set_flash('danger', 'Pengguna tidak ditemukan.');
            alihkan($halaman_daftar);
        }
        [$data, $galat] = validasi_data_akun($akun['peran'], $id, $akun['surel']);
        if ($galat !== []) {
            gagal($galat, $kembali);
        }

        try {
            $ubah = $db->prepare(
                'UPDATE pengguna SET nama_lengkap = ?, nomor_identitas = ?, surel = ? WHERE id_pengguna = ?'
            );
            $ubah->bind_param('sssi', $data['nama'], $data['nim'], $data['surel'], $id);
            $ubah->execute();
        } catch (mysqli_sql_exception $galat_db) {
            if ($galat_db->getCode() !== 1062) {
                throw $galat_db;
            }
            gagal('Email atau NIM/nomor identitas sudah dipakai akun lain.', $kembali);
        }

        set_flash('success', 'Data akun "' . $data['nama'] . '" berhasil disimpan.');
        alihkan($kembali);

    case 'sandi':
        $akun = ambil_akun($id);
        if ($akun === null) {
            set_flash('danger', 'Pengguna tidak ditemukan.');
            alihkan($halaman_daftar);
        }

        $stmt = $db->prepare('SELECT kata_sandi FROM pengguna WHERE id_pengguna = ?');
        $stmt->bind_param('i', $pengguna['id']);
        $stmt->execute();
        $hash_petugas = (string) $stmt->get_result()->fetch_column();

        $galat = [];
        if (!password_verify(input_kata_sandi('kata_sandi_anda'), $hash_petugas)) {
            $galat[] = 'Kata sandi Anda salah. Masukkan kata sandi akun Anda sendiri untuk mengonfirmasi.';
        }
        $baru = input_kata_sandi('kata_sandi');
        if (($galat_sandi = galat_kata_sandi_baru($baru, input_kata_sandi('konfirmasi_kata_sandi'))) !== null) {
            $galat[] = $galat_sandi;
        }
        if ($galat !== []) {
            gagal($galat, $kembali);
        }

        $hash = password_hash($baru, PASSWORD_DEFAULT);
        $ubah = $db->prepare('UPDATE pengguna SET kata_sandi = ? WHERE id_pengguna = ?');
        $ubah->bind_param('si', $hash, $id);
        $ubah->execute();

        if ($id === $pengguna['id']) {
            session_regenerate_id(true);
        }
        set_flash('success', 'Kata sandi akun "' . $akun['nama_lengkap'] . '" berhasil diganti. Sampaikan kata sandi baru kepada pemilik akun secara langsung.');
        alihkan($kembali);

    case 'hapus':
        if ($id === $pengguna['id']) {
            set_flash('warning', 'Anda tidak dapat menghapus akun yang sedang Anda pakai.');
            alihkan($kembali);
        }

        $db->begin_transaction();
        try {
            $kunci = $db->prepare('SELECT nama_lengkap FROM pengguna WHERE id_pengguna = ? FOR UPDATE');
            $kunci->bind_param('i', $id);
            $kunci->execute();
            $nama = $kunci->get_result()->fetch_column();
            if ($nama === false || $nama === null) {
                $db->rollback();
                set_flash('danger', 'Pengguna tidak ditemukan.');
                alihkan($halaman_daftar);
            }

            $hitung = $db->prepare(
                'SELECT (SELECT COUNT(*) FROM pengajuan WHERE id_pengguna = ?)
                      + (SELECT COUNT(*) FROM riwayat_verifikasi WHERE id_pemeriksa = ?)
                      + (SELECT COUNT(*) FROM publikasi WHERE id_penerbit = ?)'
            );
            $hitung->bind_param('iii', $id, $id, $id);
            $hitung->execute();
            if ((int) $hitung->get_result()->fetch_column() > 0) {
                $db->rollback();
                set_flash('warning', 'Akun ini sudah memiliki data (pengajuan, keputusan, atau publikasi) sehingga tidak dapat dihapus.');
                alihkan($kembali);
            }

            $hapus = $db->prepare('DELETE FROM pengguna WHERE id_pengguna = ?');
            $hapus->bind_param('i', $id);
            $hapus->execute();
            $db->commit();
        } catch (mysqli_sql_exception $galat_db) {
            $db->rollback();
            // 1451 = a row referencing this user was added after the check.
            if ($galat_db->getCode() !== 1451) {
                throw $galat_db;
            }
            set_flash('warning', 'Akun ini sudah memiliki data sehingga tidak dapat dihapus.');
            alihkan($kembali);
        }

        set_flash('success', 'Akun "' . $nama . '" berhasil dihapus.');
        alihkan($halaman_daftar);

    default:
        set_flash('danger', 'Aksi tidak dikenal.');
        alihkan($halaman_daftar);
}
