<?php
/** Save a new submission. New submissions always start as `terkirim` (rule 2). */

declare(strict_types=1);

require_once __DIR__ . '/../pemeriksaan/cek_mahasiswa.php';
require_once __DIR__ . '/../konfigurasi/pengajuan.php';

wajib_post('mahasiswa/tambah_pengajuan.php');

[$data, $galat] = validasi_pengajuan();

if ($galat !== []) {
    simpan_input_lama();
    set_flash('danger', $galat);
    alihkan('mahasiswa/tambah_pengajuan.php');
}

$stmt = db()->prepare(
    "INSERT INTO pengajuan (id_pengguna, kategori, subkategori, judul, nama_kegiatan, penyelenggara,
        tanggal_kegiatan, lokasi, tingkat_kegiatan, capaian, deskripsi, tautan_bukti, status)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'terkirim')"
);
$stmt->bind_param(
    'isssssssssss',
    $pengguna['id'],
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
    $data['tautan_bukti']
);
$stmt->execute();
$id_baru = $stmt->insert_id;

set_flash('success', 'Pengajuan berhasil dikirim dan menunggu pemeriksaan Tim Media.');
alihkan('mahasiswa/detail_pengajuan.php?id=' . $id_baru);
