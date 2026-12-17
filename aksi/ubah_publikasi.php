<?php
/**
 * Correct a recorded publication link (media, URL, date) of a Terbit submission, e.g. after a
 * typo. Same checks as aksi/simpan_publikasi.php (rule 7, no duplicate URL). The status, the
 * decision history and the publisher stay as they are.
 */

declare(strict_types=1);

require_once __DIR__ . '/../pemeriksaan/cek_media.php';
require_once __DIR__ . '/../konfigurasi/pengajuan.php';

$id      = id_dari(input('id_pengajuan'));
$id_pub  = id_dari(input('id_publikasi'));
$kembali = $id > 0 ? 'media/detail_pengajuan.php?id=' . $id : 'media/pengajuan.php';
wajib_post($kembali);

if ($id_pub === 0) {
    set_flash('danger', 'Tautan publikasi tidak ditemukan.');
    alihkan($kembali);
}

$media  = input('media_publikasi');
$tautan = input('tautan_publikasi');
$waktu  = input('diterbitkan_pada');

[$galat, $waktu_terbit] = periksa_isian_publikasi($media, $tautan, $waktu);
if ($galat !== []) {
    simpan_input_lama();
    set_flash('danger', $galat);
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
    if ($sekarang['status'] !== 'terbit') {
        $db->rollback();
        set_flash('warning', 'Tautan hanya dapat diubah pada pengajuan berstatus Terbit.');
        alihkan($kembali);
    }

    $cari = $db->prepare(
        'SELECT media_publikasi, tautan_publikasi, diterbitkan_pada FROM publikasi
         WHERE id_publikasi = ? AND id_pengajuan = ? FOR UPDATE'
    );
    $cari->bind_param('ii', $id_pub, $id);
    $cari->execute();
    $lama_pub = $cari->get_result()->fetch_assoc();
    if ($lama_pub === null) {
        $db->rollback();
        set_flash('danger', 'Tautan publikasi tidak ditemukan.');
        alihkan($kembali);
    }

    if ($waktu_terbit->format('Y-m-d') < $sekarang['tanggal_kegiatan']) {
        $db->rollback();
        simpan_input_lama();
        set_flash('danger', 'Tanggal publikasi tidak boleh sebelum tanggal kegiatan (' . format_tanggal($sekarang['tanggal_kegiatan']) . ').');
        alihkan($kembali);
    }

    $cek = $db->prepare('SELECT 1 FROM publikasi WHERE id_pengajuan = ? AND tautan_publikasi = ? AND id_publikasi <> ?');
    $cek->bind_param('isi', $id, $tautan, $id_pub);
    $cek->execute();
    if ($cek->get_result()->fetch_row() !== null) {
        $db->rollback();
        simpan_input_lama();
        set_flash('warning', 'Tautan tersebut sudah tercatat untuk pengajuan ini.');
        alihkan($kembali);
    }

    // The form works in minutes: an unchanged minute keeps the stored seconds.
    $waktu_sql = substr($lama_pub['diterbitkan_pada'], 0, 16) === $waktu_terbit->format('Y-m-d H:i')
        ? $lama_pub['diterbitkan_pada']
        : $waktu_terbit->format('Y-m-d H:i:s');

    if ($media === $lama_pub['media_publikasi'] && $tautan === $lama_pub['tautan_publikasi']
        && $waktu_sql === $lama_pub['diterbitkan_pada']) {
        $db->rollback();
        set_flash('info', 'Tidak ada perubahan pada tautan publikasi.');
        alihkan($kembali);
    }

    $ubah = $db->prepare(
        'UPDATE publikasi SET media_publikasi = ?, tautan_publikasi = ?, diterbitkan_pada = ? WHERE id_publikasi = ?'
    );
    $ubah->bind_param('sssi', $media, $tautan, $waktu_sql, $id_pub);
    $ubah->execute();

    $db->commit();
} catch (Throwable $galat_db) {
    $db->rollback();
    throw $galat_db;
}

set_flash('success', 'Tautan publikasi diperbarui.');
alihkan($kembali);
