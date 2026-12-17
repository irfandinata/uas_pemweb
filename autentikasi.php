<?php
/**
 * Login handler: checks e-mail + password and starts the session. Repeated failures are
 * throttled (konfigurasi/batas_percobaan.php); a sample-data password must be changed.
 */

declare(strict_types=1);

require_once __DIR__ . '/konfigurasi/fungsi.php';
require_once __DIR__ . '/konfigurasi/batas_percobaan.php';

wajib_post('masuk.php');

$surel      = mb_strtolower(input('surel'));
$kata_sandi = is_string($_POST['kata_sandi'] ?? null) ? $_POST['kata_sandi'] : '';

if ($surel === '' || $kata_sandi === '') {
    simpan_input_lama(['kata_sandi']);
    set_flash('danger', 'Username dan kata sandi wajib diisi.');
    alihkan('masuk.php');
}

$tunggu = sisa_tunggu_masuk($surel);
if ($tunggu > 0) {
    simpan_input_lama(['kata_sandi']);
    set_flash('danger', 'Terlalu banyak percobaan masuk yang gagal. Coba lagi dalam ' . (int) ceil($tunggu / 60) . ' menit.');
    alihkan('masuk.php');
}

$stmt = db()->prepare(
    'SELECT id_pengguna, nama_lengkap, surel, kata_sandi, peran FROM pengguna WHERE surel = ?'
);
$stmt->bind_param('s', $surel);
$stmt->execute();
$akun = $stmt->get_result()->fetch_assoc();

// Verify against a dummy hash when the account does not exist, so both cases take equal time.
$hash   = $akun['kata_sandi'] ?? '$2y$10$x3tmYcvJoni6sAgXZp6LVONcv7CMP/26JtNA8jjfzDal8PwsPmiyC';
$cocok  = password_verify($kata_sandi, $hash);

if ($akun === null || !$cocok) {
    catat_gagal_masuk($surel);
    simpan_input_lama(['kata_sandi']);
    set_flash('danger', 'Username atau kata sandi salah.');
    alihkan('masuk.php');
}

hapus_gagal_masuk($surel);

if (password_needs_rehash($akun['kata_sandi'], PASSWORD_DEFAULT)) {
    $hash_baru = password_hash($kata_sandi, PASSWORD_DEFAULT);
    $id        = (int) $akun['id_pengguna'];
    $ubah      = db()->prepare('UPDATE pengguna SET kata_sandi = ? WHERE id_pengguna = ?');
    $ubah->bind_param('si', $hash_baru, $id);
    $ubah->execute();
}

mulai_sesi_pengguna($akun);

if (in_array($kata_sandi, KATA_SANDI_CONTOH, true)) {
    set_flash('warning', 'Anda masuk dengan kata sandi contoh dari data awal, yang diketahui semua orang. Segera ganti kata sandi Anda.');
    alihkan($akun['peran'] === 'media'
        ? 'media/pengguna.php?ubah=' . (int) $akun['id_pengguna']
        : 'mahasiswa/profil.php');
}

set_flash('success', 'Selamat datang, ' . $akun['nama_lengkap'] . '.');
alihkan(beranda_peran($akun['peran']));
