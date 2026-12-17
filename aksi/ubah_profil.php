<?php
/**
 * Update the logged-in student's own account.
 *   bagian=data  : name and e-mail (current password required when the e-mail changes);
 *   bagian=sandi : password (current password always required).
 * NIM and role cannot be changed here.
 */

declare(strict_types=1);

require_once __DIR__ . '/../pemeriksaan/cek_mahasiswa.php';

wajib_post('mahasiswa/profil.php');

$stmt = db()->prepare('SELECT surel, kata_sandi FROM pengguna WHERE id_pengguna = ?');
$stmt->bind_param('i', $pengguna['id']);
$stmt->execute();
$akun = $stmt->get_result()->fetch_assoc();

$sandi_sekarang = input_kata_sandi('kata_sandi_sekarang');

if (input('bagian') === 'sandi') {
    $baru       = input_kata_sandi('kata_sandi_baru');
    $konfirmasi = input_kata_sandi('konfirmasi_kata_sandi');

    $galat = [];
    if (!password_verify($sandi_sekarang, $akun['kata_sandi'])) {
        $galat[] = 'Kata sandi saat ini salah.';
    }
    if (($galat_sandi = galat_kata_sandi_baru($baru, $konfirmasi)) !== null) {
        $galat[] = $galat_sandi;
    }
    if ($galat !== []) {
        set_flash('danger', $galat);
        alihkan('mahasiswa/profil.php');
    }

    $hash = password_hash($baru, PASSWORD_DEFAULT);
    $ubah = db()->prepare('UPDATE pengguna SET kata_sandi = ? WHERE id_pengguna = ?');
    $ubah->bind_param('si', $hash, $pengguna['id']);
    $ubah->execute();

    session_regenerate_id(true);
    set_flash('success', 'Kata sandi berhasil diubah.');
    alihkan('mahasiswa/profil.php');
}

// bagian=data
$nama  = input('nama_lengkap');
$surel = mb_strtolower(input('surel'));
$galat = [];

if ($nama === '') {
    $galat[] = 'Nama lengkap wajib diisi.';
} elseif (!panjang_maks($nama, 150)) {
    $galat[] = 'Nama lengkap maksimal 150 karakter.';
}

$surel_berubah = $surel !== mb_strtolower($akun['surel']);
if (!surel_valid($surel)) {
    $galat[] = 'Format surel tidak valid.';
} elseif ($surel_berubah && $pengguna['peran'] === 'mahasiswa' && !surel_kampus($surel)) {
    $galat[] = galat_surel_kampus();
} elseif ($surel_berubah) {
    if (!password_verify($sandi_sekarang, $akun['kata_sandi'])) {
        $galat[] = 'Masukkan kata sandi saat ini untuk mengubah surel.';
    }
    $cek = db()->prepare('SELECT 1 FROM pengguna WHERE surel = ? AND id_pengguna <> ?');
    $cek->bind_param('si', $surel, $pengguna['id']);
    $cek->execute();
    if ($cek->get_result()->fetch_row() !== null) {
        $galat[] = 'Surel sudah dipakai akun lain.';
    }
}

if ($galat !== []) {
    simpan_input_lama(['kata_sandi_sekarang']);
    set_flash('danger', $galat);
    alihkan('mahasiswa/profil.php');
}

try {
    $ubah = db()->prepare('UPDATE pengguna SET nama_lengkap = ?, surel = ? WHERE id_pengguna = ?');
    $ubah->bind_param('ssi', $nama, $surel, $pengguna['id']);
    $ubah->execute();
} catch (mysqli_sql_exception $galat_db) {
    if ($galat_db->getCode() !== 1062) {
        throw $galat_db;
    }
    simpan_input_lama(['kata_sandi_sekarang']);
    set_flash('danger', 'Surel sudah dipakai akun lain.');
    alihkan('mahasiswa/profil.php');
}

set_flash('success', 'Data akun berhasil disimpan.');
alihkan('mahasiswa/profil.php');
