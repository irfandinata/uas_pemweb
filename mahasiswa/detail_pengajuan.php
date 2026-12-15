<?php
/** Detail of one of the student's own submissions, with history and publication links. */

declare(strict_types=1);

require_once __DIR__ . '/../pemeriksaan/cek_mahasiswa.php';
require_once __DIR__ . '/../konfigurasi/pengajuan.php';

$data = ambil_pengajuan_milik(id_dari(kueri('id')), $pengguna['id']);
if ($data === null) {
    set_flash('danger', 'Pengajuan tidak ditemukan.');
    alihkan('mahasiswa/pengajuan.php');
}

$id        = (int) $data['id_pengajuan'];
$riwayat   = ambil_riwayat($id);
$publikasi = ambil_publikasi($id);
$hak       = hak_mahasiswa($data['status'], $data['jumlah_riwayat']);

$aksi_header = '';
if ($hak['ubah']) {
    $aksi_header .= '<a class="btn btn-primary btn-sm" href="' . e(url('mahasiswa/ubah_pengajuan.php?id=' . $id)) . '">'
        . ($data['status'] === 'tolak' ? 'Perbaiki &amp; Kirim Ulang' : 'Ubah') . '</a>';
}
if ($hak['hapus']) {
    $aksi_header .= '<form method="post" action="' . e(url('aksi/hapus_pengajuan.php')) . '" class="d-inline" '
        . 'data-konfirmasi="Hapus pengajuan ini? Tindakan ini tidak dapat dibatalkan.">'
        . csrf_field()
        . '<input type="hidden" name="id_pengajuan" value="' . $id . '">'
        . '<button type="submit" class="btn btn-outline-danger btn-sm">Hapus</button></form>';
}

$judul_halaman = 'Detail Pengajuan';
$menu_aktif    = 'pengajuan';
$remah         = [['Pengajuan Saya', 'mahasiswa/pengajuan.php'], ['Detail', null]];
$css_tambahan  = ['sweetalert2'];
$js_tambahan   = ['sweetalert2'];
require __DIR__ . '/../komponen/kepala.php';
require __DIR__ . '/../komponen/navigasi.php';
?>
<?php if ($data['status'] === 'tolak' && $riwayat !== []): ?>
			<div class="alert alert-danger">
				<strong>Pengajuan ditolak.</strong> Alasan: <?= e($riwayat[0]['catatan'] ?? '-') ?>
				<div class="small mt-1">Perbaiki data sesuai alasan di atas, lalu kirim ulang.</div>
			</div>
<?php elseif ($data['status'] === 'terkirim'): ?>
			<div class="alert alert-info">
				Pengajuan sedang menunggu pemeriksaan Tim Media.
<?php if (!$hak['ubah']): ?>
				Pengajuan yang sudah pernah diperiksa tidak dapat diubah atau dihapus.
<?php endif; ?>
			</div>
<?php endif; ?>

<?php require __DIR__ . '/../komponen/rincian_pengajuan.php'; ?>
<?php require __DIR__ . '/../komponen/kaki.php'; ?>
