<?php
/**
 * Record a publication link (rules 5, 7, 9).
 *  - Terkirim: first link publishes the submission: status -> Terbit, history row `terbit`,
 *    publication row — all in one transaction on a locked row.
 *  - Terbit: adds another link (publication row only).
 *  - Tolak: refused.
 */

declare(strict_types=1);

require_once __DIR__ . '/../pemeriksaan/cek_media.php';
require_once __DIR__ . '/../konfigurasi/pengajuan.php';

$id      = id_dari(input('id_pengajuan'));
$kembali = $id > 0 ? 'media/detail_pengajuan.php?id=' . $id : 'media/pengajuan.php';
wajib_post($kembali);

$media   = input('media_publikasi');
$tautan  = input('tautan_publikasi');
$waktu   = input('diterbitkan_pada');
$catatan = input('catatan_terbit');

$galat = [];
if (!isset(MEDIA_PUBLIKASI[$media])) {
    $galat[] = 'Pilih media publikasi yang tersedia.';
}
if (!url_valid($tautan)) {
    $galat[] = 'URL publikasi harus berupa URL lengkap yang diawali http:// atau https:// (maks. 500 karakter).';
}
$waktu_terbit = DateTime::createFromFormat('!Y-m-d\TH:i', $waktu);
if ($waktu_terbit === false || $waktu_terbit->format('Y-m-d\TH:i') !== $waktu) {
    $galat[] = 'Tanggal publikasi tidak valid.';
} elseif ($waktu_terbit > new DateTime('+5 minutes')) {
    $galat[] = 'Tanggal publikasi tidak boleh di masa depan. Catat tautan setelah konten benar-benar terbit.';
}
if (!panjang_maks($catatan, 2000)) {
    $galat[] = 'Catatan maksimal 2000 karakter.';
}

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
    if ($sekarang['status'] === 'tolak') {
        $db->rollback();
        set_flash('warning', 'Pengajuan berstatus Tolak tidak dapat dipublikasikan. Tunggu perbaikan dari mahasiswa.');
        alihkan($kembali);
    }
    if ($waktu_terbit->format('Y-m-d') < $sekarang['tanggal_kegiatan']) {
        $db->rollback();
        simpan_input_lama();
        set_flash('danger', 'Tanggal publikasi tidak boleh sebelum tanggal kegiatan (' . format_tanggal($sekarang['tanggal_kegiatan']) . ').');
        alihkan($kembali);
    }

    $cek = $db->prepare('SELECT 1 FROM publikasi WHERE id_pengajuan = ? AND tautan_publikasi = ?');
    $cek->bind_param('is', $id, $tautan);
    $cek->execute();
    if ($cek->get_result()->fetch_row() !== null) {
        $db->rollback();
        simpan_input_lama();
        set_flash('warning', 'Tautan tersebut sudah tercatat untuk pengajuan ini.');
        alihkan($kembali);
    }

    $terbit_pertama = $sekarang['status'] === 'terkirim';
    $waktu_sql      = $waktu_terbit->format('Y-m-d H:i:s');

    $simpan = $db->prepare(
        'INSERT INTO publikasi (id_pengajuan, id_penerbit, media_publikasi, tautan_publikasi, diterbitkan_pada)
         VALUES (?, ?, ?, ?, ?)'
    );
    $simpan->bind_param('iisss', $id, $pengguna['id'], $media, $tautan, $waktu_sql);
    $simpan->execute();

    if ($terbit_pertama) {
        $ubah = $db->prepare("UPDATE pengajuan SET status = 'terbit' WHERE id_pengajuan = ?");
        $ubah->bind_param('i', $id);
        $ubah->execute();

        $isi_catatan = $catatan === '' ? null : $catatan;
        $riwayat = $db->prepare(
            "INSERT INTO riwayat_verifikasi (id_pengajuan, id_pemeriksa, keputusan, catatan) VALUES (?, ?, 'terbit', ?)"
        );
        $riwayat->bind_param('iis', $id, $pengguna['id'], $isi_catatan);
        $riwayat->execute();
    }

    $db->commit();
} catch (Throwable $galat_db) {
    $db->rollback();
    throw $galat_db;
}

set_flash('success', $terbit_pertama
    ? 'Pengajuan "' . $sekarang['judul'] . '" diterbitkan. Status berubah menjadi Terbit.'
    : 'Tautan publikasi tambahan berhasil dicatat.');
alihkan($kembali);
