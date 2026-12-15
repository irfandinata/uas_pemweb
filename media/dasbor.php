<?php
/**
 * Tim Media dashboard (spec §6.4): counts of all submissions, submissions received per month,
 * submissions per level, and the oldest submissions waiting for a decision.
 */

declare(strict_types=1);

require_once __DIR__ . '/../pemeriksaan/cek_media.php';
require_once __DIR__ . '/../konfigurasi/laporan.php';

$statistik = hitung_status();

$per_bulan = [];
foreach (pengajuan_per_bulan(12) as $bulan => $jumlah) {
    $per_bulan[format_bulan($bulan, true)] = $jumlah;
}

$rekap_tingkat = rekap_per('tingkat', []);
$per_tingkat   = [];
foreach (TINGKAT as $kunci => $label) {
    $per_tingkat[$label] = $rekap_tingkat[$kunci]['total'] ?? 0;
}

$antrean = ambil_semua(
    "SELECT p.id_pengajuan, p.judul, p.dibuat_pada, p.diubah_pada, u.nama_lengkap,
            (SELECT COUNT(*) FROM riwayat_verifikasi r WHERE r.id_pengajuan = p.id_pengajuan) AS jumlah_riwayat
     FROM pengajuan p JOIN pengguna u ON u.id_pengguna = p.id_pengguna
     WHERE p.status = 'terkirim' ORDER BY p.diubah_pada, p.id_pengajuan LIMIT 5"
);

$judul_halaman = 'Dasbor';
$menu_aktif    = 'dasbor';
$remah         = [['Dasbor', null]];
$aksi_header   = '<a class="btn btn-outline-secondary btn-sm" href="' . e(url('media/laporan.php')) . '">Rekapitulasi</a>'
    . '<a class="btn btn-primary btn-sm" href="' . e(url('media/pengajuan.php?status=terkirim')) . '">Periksa Pengajuan</a>';
require __DIR__ . '/../komponen/kepala.php';
require __DIR__ . '/../komponen/navigasi.php';
?>
			<div class="mb-3">
				<span class="small text-muted">Selamat datang,</span>
				<h2 class="fw-bold mb-0"><?= e($pengguna['nama']) ?></h2>
			</div>

<?php require __DIR__ . '/../komponen/kartu_statistik.php'; ?>

			<div class="row g-3 mb-3">
				<div class="col-xl-7">
					<div class="card h-100">
						<div class="card-header">
							<h5 class="card-title mb-0">Pengajuan Masuk per Bulan</h5>
							<div class="small text-muted">12 bulan terakhir, menurut tanggal pengajuan dibuat</div>
						</div>
						<div class="card-body">
							<div class="grafik-batang" role="img"
								aria-label="Grafik jumlah pengajuan masuk per bulan selama 12 bulan terakhir"
								data-grafik="<?= e(data_grafik('Pengajuan', $per_bulan)) ?>"></div>
						</div>
					</div>
				</div>
				<div class="col-xl-5">
					<div class="card h-100">
						<div class="card-header">
							<h5 class="card-title mb-0">Pengajuan per Tingkat</h5>
							<div class="small text-muted">Semua pengajuan, semua status</div>
						</div>
						<div class="card-body">
							<div class="grafik-batang" data-horizontal="1" role="img"
								aria-label="Grafik jumlah pengajuan per tingkat kegiatan"
								data-grafik="<?= e(data_grafik('Pengajuan', $per_tingkat)) ?>"></div>
						</div>
					</div>
				</div>
			</div>

			<div class="card">
				<div class="card-header d-flex justify-content-between align-items-center">
					<h5 class="card-title mb-0">Menunggu Keputusan</h5>
					<a class="small" href="<?= e(url('media/pengajuan.php?status=terkirim')) ?>">Lihat semua</a>
				</div>
<?php if ($antrean === []): ?>
				<div class="card-body text-center text-muted py-4">Tidak ada pengajuan yang menunggu keputusan.</div>
<?php else: ?>
				<ul class="list-group list-group-flush">
<?php foreach ($antrean as $baris): ?>
					<li class="list-group-item d-flex justify-content-between align-items-center gap-3">
						<div>
							<a class="fw-semibold" href="<?= e(url('media/detail_pengajuan.php?id=' . (int) $baris['id_pengajuan'])) ?>"><?= e($baris['judul']) ?></a>
							<div class="small text-muted">
								<?= e($baris['nama_lengkap']) ?> · dikirim <?= e(format_tanggal($baris['diubah_pada'], true)) ?>
<?php if ((int) $baris['jumlah_riwayat'] > 0): ?>
								· kiriman ulang
<?php endif; ?>
							</div>
						</div>
						<a class="btn btn-sm btn-primary flex-shrink-0" href="<?= e(url('media/detail_pengajuan.php?id=' . (int) $baris['id_pengajuan'])) ?>">Periksa</a>
					</li>
<?php endforeach; ?>
				</ul>
<?php endif; ?>
			</div>
<?php require __DIR__ . '/../komponen/kaki.php'; ?>
