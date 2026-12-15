<?php
/** Student dashboard: counts of the student's own submissions (spec §6.4). */

declare(strict_types=1);

require_once __DIR__ . '/../pemeriksaan/cek_mahasiswa.php';

$statistik = hitung_status($pengguna['id']);

$judul_halaman = 'Dasbor';
$menu_aktif    = 'dasbor';
$remah         = [['Dasbor', null]];
$aksi_header   = '<a class="btn btn-primary btn-sm" href="' . e(url('mahasiswa/tambah_pengajuan.php')) . '">+ Pengajuan Baru</a>';
require __DIR__ . '/../komponen/kepala.php';
require __DIR__ . '/../komponen/navigasi.php';
?>
			<div class="mb-3">
				<span class="small text-muted">Selamat datang,</span>
				<h2 class="fw-bold mb-0"><?= e($pengguna['nama']) ?></h2>
			</div>

<?php require __DIR__ . '/../komponen/kartu_statistik.php'; ?>
<?php require __DIR__ . '/../komponen/kaki.php'; ?>
