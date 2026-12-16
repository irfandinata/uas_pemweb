<?php
/**
 * Reject a submission (rules 5, 6, 9): only Tim Media, only from Terkirim, a reason is required.
 * The status change and the history row are written in one transaction on a locked row.
 */

declare(strict_types=1);

require_once __DIR__ . '/../pemeriksaan/cek_media.php';
require_once __DIR__ . '/../konfigurasi/pengajuan.php';

$id = id_dari(input('id_pengajuan'));
$kembali = $id > 0 ? 'media/detail_pengajuan.php?id=' . $id : 'media/pengajuan.php';
wajib_post($kembali);

$catatan = input('catatan');
if ($catatan === '') {
    simpan_input_lama();
    set_flash('danger', 'Alasan penolakan wajib diisi.');
    alihkan($kembali);
}
if (!panjang_maks($catatan, 2000)) {
    simpan_input_lama();
    set_flash('danger', 'Alasan penolakan maksimal 2000 karakter.');
    alihkan($kembali);
}

$db = db();
$db->begin_transaction();
try {
    $sekarang = ambil_pengajuan($id, true);
    if ($sekarang === null) {
        $db->rollback();
        set_flash('danger', 'Pengajuan tidak ditemukan.');
        alihkan('media/pengajuan.php');
    }
    if ($sekarang['status'] !== 'terkirim') {
        $db->rollback();
        set_flash('warning', 'Pengajuan tidak dapat ditolak karena statusnya sudah ' . STATUS[$sekarang['status']] . '.');
        alihkan($kembali);
    }

    $ubah = $db->prepare("UPDATE pengajuan SET status = 'tolak' WHERE id_pengajuan = ?");
    $ubah->bind_param('i', $id);
    $ubah->execute();

    $riwayat = $db->prepare(
        "INSERT INTO riwayat_verifikasi (id_pengajuan, id_pemeriksa, keputusan, catatan) VALUES (?, ?, 'tolak', ?)"
    );
    $riwayat->bind_param('iis', $id, $pengguna['id'], $catatan);
    $riwayat->execute();

    $db->commit();
} catch (Throwable $galat_db) {
    $db->rollback();
    throw $galat_db;
}

set_flash('success', 'Pengajuan "' . $sekarang['judul'] . '" ditolak. Alasan penolakan sudah tercatat.');
alihkan($kembali);
