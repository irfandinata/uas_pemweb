<?php
/**
 * Save an edited submission (rule 4):
 *  - Terkirim without a decision: fields are updated, status stays Terkirim;
 *  - Tolak: fields are updated and the submission is resubmitted (status -> Terkirim),
 *    the rejection stays in riwayat_verifikasi.
 * The row is locked and its status re-checked inside a transaction (rule 9).
 */

declare(strict_types=1);

require_once __DIR__ . '/../pemeriksaan/cek_mahasiswa.php';
require_once __DIR__ . '/../konfigurasi/pengajuan.php';

$id = id_dari(input('id_pengajuan'));
wajib_post($id > 0 ? 'mahasiswa/ubah_pengajuan.php?id=' . $id : 'mahasiswa/pengajuan.php');

[$data, $galat] = validasi_pengajuan();
if ($galat !== []) {
    simpan_input_lama();
    set_flash('danger', $galat);
    alihkan('mahasiswa/ubah_pengajuan.php?id=' . $id);
}

$db = db();
$db->begin_transaction();
try {
    $sekarang = ambil_pengajuan_milik($id, $pengguna['id'], true);
    if ($sekarang === null) {
        $db->rollback();
        set_flash('danger', 'Pengajuan tidak ditemukan.');
        alihkan('mahasiswa/pengajuan.php');
    }
    if (!hak_mahasiswa($sekarang['status'], $sekarang['jumlah_riwayat'])['ubah']) {
        $db->rollback();
        set_flash('warning', 'Perubahan tidak disimpan: pengajuan sudah diperiksa atau diterbitkan Tim Media.');
        alihkan('mahasiswa/detail_pengajuan.php?id=' . $id);
    }

    $stmt = $db->prepare(
        "UPDATE pengajuan SET kategori = ?, subkategori = ?, judul = ?, nama_kegiatan = ?, penyelenggara = ?,
            tanggal_kegiatan = ?, lokasi = ?, tingkat_kegiatan = ?, capaian = ?, deskripsi = ?, tautan_bukti = ?,
            status = 'terkirim', diubah_pada = NOW()
         WHERE id_pengajuan = ? AND id_pengguna = ?"
    );
    $stmt->bind_param(
        'sssssssssssii',
        $data['kategori'],
        $data['subkategori'],
        $data['judul'],
        $data['nama_kegiatan'],
        $data['penyelenggara'],
        $data['tanggal_kegiatan'],
        $data['lokasi'],
        $data['tingkat_kegiatan'],
        $data['capaian'],
        $data['deskripsi'],
        $data['tautan_bukti'],
        $id,
        $pengguna['id']
    );
    $stmt->execute();
    $db->commit();
} catch (Throwable $galat_db) {
    $db->rollback();
    throw $galat_db;
}

set_flash('success', $sekarang['status'] === 'tolak'
    ? 'Pengajuan berhasil diperbaiki dan dikirim ulang ke Tim Media.'
    : 'Perubahan pengajuan berhasil disimpan.');
alihkan('mahasiswa/detail_pengajuan.php?id=' . $id);
