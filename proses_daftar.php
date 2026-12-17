<?php
/**
 * Registration handler. Public registration always creates a `mahasiswa` account (rule 1);
 * Tim Media accounts are created from media/pengguna.php.
 */

declare(strict_types=1);

require_once __DIR__ . '/konfigurasi/fungsi.php';

wajib_post('daftar.php');

$nama       = input('nama_lengkap');
$nim        = input('nomor_identitas');
$surel      = mb_strtolower(input('surel'));
$kata_sandi = input_kata_sandi('kata_sandi');
$konfirmasi = input_kata_sandi('konfirmasi_kata_sandi');

$galat = [];

if ($nama === '') {
    $galat[] = 'Nama lengkap wajib diisi.';
} elseif (!panjang_maks($nama, 150)) {
    $galat[] = 'Nama lengkap maksimal 150 karakter.';
}

if ($nim === '') {
    $galat[] = 'NIM wajib diisi.';
} elseif (!nim_valid($nim)) {
    $galat[] = 'NIM hanya boleh berisi huruf dan angka, 5–30 karakter.';
}

if ($surel === '') {
    $galat[] = 'Surel wajib diisi.';
} elseif (!surel_valid($surel)) {
    $galat[] = 'Format surel tidak valid.';
} elseif (!surel_kampus($surel)) {
    $galat[] = galat_surel_kampus();
}

if (($galat_sandi = galat_kata_sandi_baru($kata_sandi, $konfirmasi)) !== null) {
    $galat[] = $galat_sandi;
}

if ($galat === []) {
    $cek = db()->prepare('SELECT surel, nomor_identitas FROM pengguna WHERE surel = ? OR nomor_identitas = ?');
    $cek->bind_param('ss', $surel, $nim);
    $cek->execute();
    foreach ($cek->get_result() as $baris) {
        if (mb_strtolower($baris['surel']) === $surel) {
            $galat[] = 'Surel sudah terdaftar. Gunakan surel lain, atau masuk dengan akun tersebut.';
        }
        if ($baris['nomor_identitas'] !== null && strcasecmp($baris['nomor_identitas'], $nim) === 0) {
            $galat[] = 'NIM sudah terdaftar. Satu NIM hanya dapat memiliki satu akun.';
        }
    }
}

if ($galat !== []) {
    simpan_input_lama(['kata_sandi', 'konfirmasi_kata_sandi']);
    set_flash('danger', array_values(array_unique($galat)));
    alihkan('daftar.php');
}

$hash  = password_hash($kata_sandi, PASSWORD_DEFAULT);
$peran = 'mahasiswa';

try {
    $simpan = db()->prepare(
        'INSERT INTO pengguna (nama_lengkap, nomor_identitas, surel, kata_sandi, peran) VALUES (?, ?, ?, ?, ?)'
    );
    $simpan->bind_param('sssss', $nama, $nim, $surel, $hash, $peran);
    $simpan->execute();
} catch (mysqli_sql_exception $galat_db) {
    // 1062 = duplicate key: another registration with the same e-mail/NIM won the race.
    if ($galat_db->getCode() !== 1062) {
        throw $galat_db;
    }
    simpan_input_lama(['kata_sandi', 'konfirmasi_kata_sandi']);
    set_flash('danger', 'Surel atau NIM sudah terdaftar.');
    alihkan('daftar.php');
}

set_flash('success', 'Registrasi berhasil. Silakan masuk dengan surel dan kata sandi Anda.');
alihkan('masuk.php');
