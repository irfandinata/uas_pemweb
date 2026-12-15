<?php
/** New submission form (spec §6.2). Submits to aksi/simpan_pengajuan.php. */

declare(strict_types=1);

require_once __DIR__ . '/../pemeriksaan/cek_mahasiswa.php';
require_once __DIR__ . '/../konfigurasi/pengajuan.php';

$nilai        = ambil_input_lama();
$aksi_form    = 'aksi/simpan_pengajuan.php';
$id_pengajuan = null;
$label_tombol = 'Kirim Pengajuan';
$batal        = 'mahasiswa/pengajuan.php';

$judul_halaman = 'Pengajuan Baru';
$menu_aktif    = 'tambah';
$remah         = [['Pengajuan Saya', 'mahasiswa/pengajuan.php'], ['Pengajuan Baru', null]];
require __DIR__ . '/../komponen/kepala.php';
require __DIR__ . '/../komponen/navigasi.php';
?>
			<div class="mb-3">
				<h2 class="fw-bold mb-1">Pengajuan Prestasi Baru</h2>
				<p class="text-muted mb-0">Isi data prestasi Anda. Tim Media akan memeriksa lalu memublikasikannya melalui media resmi program studi.</p>
			</div>

<?php require __DIR__ . '/../komponen/form_pengajuan.php'; ?>
<?php require __DIR__ . '/../komponen/kaki.php'; ?>
