<?php
/**
 * CSV download of the recap list (same filters as media/laporan.php). Semicolon-separated with a
 * UTF-8 BOM so Excel with Indonesian regional settings opens it in columns. Cells that start with
 * a formula character are prefixed with an apostrophe (CSV formula injection).
 */

declare(strict_types=1);

require_once __DIR__ . '/../pemeriksaan/cek_media.php';
require_once __DIR__ . '/../konfigurasi/laporan.php';

/** Neutralise spreadsheet formulas in user-supplied text. */
function sel_csv(?string $nilai): string
{
    $nilai = (string) $nilai;
    return preg_match('/^[=+\-@\t\r]/', $nilai) === 1 ? "'" . $nilai : $nilai;
}

$filter = filter_laporan();
[$where, $tipe, $param] = kondisi_laporan($filter);
$daftar = ambil_semua(
    'SELECT p.id_pengajuan, p.tanggal_kegiatan, p.judul, p.capaian, p.nama_kegiatan, p.penyelenggara, p.kategori,
            p.subkategori, p.tingkat_kegiatan, p.status, p.dibuat_pada, u.nama_lengkap, u.nomor_identitas,
            (SELECT COUNT(*) FROM publikasi pb WHERE pb.id_pengajuan = p.id_pengajuan) AS jumlah_publikasi
     FROM pengajuan p JOIN pengguna u ON u.id_pengguna = p.id_pengguna' . $where . '
     ORDER BY p.tanggal_kegiatan, p.id_pengajuan',
    $tipe,
    $param
);

$nama_berkas = 'rekap_prestasi_' . date('Ymd_His') . '.csv';
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $nama_berkas . '"');
header('Cache-Control: no-store');

$keluaran = fopen('php://output', 'wb');
fwrite($keluaran, "\xEF\xBB\xBF");
$tulis = static fn (array $baris) => fputcsv($keluaran, $baris, ';', '"', '');

$tulis(['No', 'ID', 'Tanggal kegiatan', 'Judul prestasi', 'Capaian', 'Nama kegiatan', 'Penyelenggara',
    'Kategori', 'Subkategori', 'Tingkat', 'Status', 'Jumlah tautan publikasi', 'Mahasiswa', 'NIM', 'Dikirim pada']);
foreach ($daftar as $nomor => $baris) {
    $tulis([
        $nomor + 1,
        (int) $baris['id_pengajuan'],
        $baris['tanggal_kegiatan'],
        sel_csv($baris['judul']),
        sel_csv($baris['capaian']),
        sel_csv($baris['nama_kegiatan']),
        sel_csv($baris['penyelenggara']),
        KATEGORI[$baris['kategori']]['label'] ?? $baris['kategori'],
        $baris['subkategori'],
        TINGKAT[$baris['tingkat_kegiatan']] ?? $baris['tingkat_kegiatan'],
        STATUS[$baris['status']] ?? $baris['status'],
        (int) $baris['jumlah_publikasi'],
        sel_csv($baris['nama_lengkap']),
        sel_csv($baris['nomor_identitas']),
        $baris['dibuat_pada'],
    ]);
}
fclose($keluaran);
