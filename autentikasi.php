<?php
/** Login handler: checks e-mail + password and starts the session. */

declare(strict_types=1);

require_once __DIR__ . '/konfigurasi/fungsi.php';

wajib_post('masuk.php');

$surel      = mb_strtolower(input('surel'));
$kata_sandi = is_string($_POST['kata_sandi'] ?? null) ? $_POST['kata_sandi'] : '';

if ($surel === '' || $kata_sandi === '') {
    simpan_input_lama(['kata_sandi']);
    set_flash('danger', 'Surel dan kata sandi wajib diisi.');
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
    simpan_input_lama(['kata_sandi']);
    set_flash('danger', 'Surel atau kata sandi salah.');
    alihkan('masuk.php');
}

if (password_needs_rehash($akun['kata_sandi'], PASSWORD_DEFAULT)) {
    $hash_baru = password_hash($kata_sandi, PASSWORD_DEFAULT);
    $id        = (int) $akun['id_pengguna'];
    $ubah      = db()->prepare('UPDATE pengguna SET kata_sandi = ? WHERE id_pengguna = ?');
    $ubah->bind_param('si', $hash_baru, $id);
    $ubah->execute();
}

mulai_sesi_pengguna($akun);
set_flash('success', 'Selamat datang, ' . $akun['nama_lengkap'] . '.');
alihkan(beranda_peran($akun['peran']));
