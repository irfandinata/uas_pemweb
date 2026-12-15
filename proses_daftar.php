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
$kata_sandi = is_string($_POST['kata_sandi'] ?? null) ? $_POST['kata_sandi'] : '';
$konfirmasi = is_string($_POST['konfirmasi_kata_sandi'] ?? null) ? $_POST['konfirmasi_kata_sandi'] : '';

$galat = [];

if ($nama === '') {
    $galat[] = 'Nama lengkap wajib diisi.';
} elseif (!panjang_maks($nama, 150)) {
    $galat[] = 'Nama lengkap maksimal 150 karakter.';
}

if ($nim === '') {
    $galat[] = 'NIM wajib diisi.';
} elseif (preg_match('/^[A-Za-z0-9]{5,30}$/', $nim) !== 1) {
    $galat[] = 'NIM hanya boleh berisi huruf dan angka, 5–30 karakter.';
}

if ($surel === '') {
    $galat[] = 'Surel wajib diisi.';
} elseif (!panjang_maks($surel, 150) || filter_var($surel, FILTER_VALIDATE_EMAIL) === false) {
    $galat[] = 'Format surel tidak valid.';
}

if (strlen($kata_sandi) < 8) {
    $galat[] = 'Kata sandi minimal 8 karakter.';
} elseif (strlen($kata_sandi) > 72) {
    $galat[] = 'Kata sandi maksimal 72 karakter.';
} elseif ($kata_sandi !== $konfirmasi) {
    $galat[] = 'Konfirmasi kata sandi tidak sama.';
}

if ($galat === []) {
    $cek = db()->prepare('SELECT surel, nomor_identitas FROM pengguna WHERE surel = ? OR nomor_identitas = ?');
    $cek->bind_param('ss', $surel, $nim);
    $cek->execute();
    foreach ($cek->get_result() as $baris) {
        if (mb_strtolower($baris['surel']) === $surel) {
            $galat[] = 'Surel sudah terdaftar.';
        }
        if ($baris['nomor_identitas'] !== null && strcasecmp($baris['nomor_identitas'], $nim) === 0) {
            $galat[] = 'NIM sudah terdaftar.';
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
