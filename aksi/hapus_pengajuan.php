<?php
/**
 * Delete a submission. Allowed only for the owner while it is Terkirim and has no decision
 * yet (rules 4 and 8); the status is re-checked on a locked row inside a transaction.
 */

declare(strict_types=1);

require_once __DIR__ . '/../pemeriksaan/cek_mahasiswa.php';
require_once __DIR__ . '/../konfigurasi/pengajuan.php';

wajib_post('mahasiswa/pengajuan.php');

$id = id_dari(input('id_pengajuan'));

$db = db();
$db->begin_transaction();
try {
    $sekarang = ambil_pengajuan_milik($id, $pengguna['id'], true);
    if ($sekarang === null) {
        $db->rollback();
        set_flash('danger', 'Pengajuan tidak ditemukan.');
        alihkan('mahasiswa/pengajuan.php');
    }
    if (!hak_mahasiswa($sekarang['status'], $sekarang['jumlah_riwayat'])['hapus']) {
        $db->rollback();
        set_flash('warning', 'Pengajuan tidak dapat dihapus karena sudah diperiksa atau diterbitkan Tim Media.');
        alihkan('mahasiswa/detail_pengajuan.php?id=' . $id);
    }

    $stmt = $db->prepare('DELETE FROM pengajuan WHERE id_pengajuan = ? AND id_pengguna = ?');
    $stmt->bind_param('ii', $id, $pengguna['id']);
    $stmt->execute();
    $db->commit();
} catch (Throwable $galat_db) {
    $db->rollback();
    throw $galat_db;
}

set_flash('success', 'Pengajuan "' . $sekarang['judul'] . '" berhasil dihapus.');
alihkan('mahasiswa/pengajuan.php');
