<?php
/**
 * Guard: the visitor must be logged in. Include at the top of every protected page/action.
 * Afterwards $pengguna holds the current user (id, nama, surel, peran), re-read from the DB.
 */

declare(strict_types=1);

require_once __DIR__ . '/../konfigurasi/fungsi.php';

if (pengguna_masuk() === null) {
    set_flash('warning', 'Silakan masuk terlebih dahulu.');
    alihkan('masuk.php');
}

// Idle timeout.
if (time() - (int) ($_SESSION['aktivitas_terakhir'] ?? 0) > BATAS_DIAM_SESI) {
    akhiri_sesi();
    set_flash('warning', 'Sesi Anda berakhir karena tidak aktif. Silakan masuk kembali.');
    alihkan('masuk.php');
}
$_SESSION['aktivitas_terakhir'] = time();

// Re-read the account so a deleted account or changed name/role takes effect immediately.
$stmt = db()->prepare('SELECT id_pengguna, nama_lengkap, surel, peran FROM pengguna WHERE id_pengguna = ?');
$id_sesi = (int) $_SESSION['pengguna']['id'];
$stmt->bind_param('i', $id_sesi);
$stmt->execute();
$baris_pengguna = $stmt->get_result()->fetch_assoc();

if ($baris_pengguna === null) {
    akhiri_sesi();
    set_flash('warning', 'Akun Anda tidak ditemukan. Silakan masuk kembali.');
    alihkan('masuk.php');
}

$_SESSION['pengguna'] = [
    'id'    => (int) $baris_pengguna['id_pengguna'],
    'nama'  => $baris_pengguna['nama_lengkap'],
    'surel' => $baris_pengguna['surel'],
    'peran' => $baris_pengguna['peran'],
];
$pengguna = $_SESSION['pengguna'];
unset($stmt, $id_sesi, $baris_pengguna);
