<?php
/** Student dashboard: counts and latest updates of the student's own submissions (spec §6.4). */

declare(strict_types=1);

require_once __DIR__ . '/../pemeriksaan/cek_mahasiswa.php';

$statistik = hitung_status($pengguna['id']);

$stmt = db()->prepare(
    'SELECT id_pengajuan, judul, subkategori, capaian, status, diubah_pada
     FROM pengajuan WHERE id_pengguna = ?
     ORDER BY diubah_pada DESC, id_pengajuan DESC LIMIT 5'
);
$stmt->bind_param('i', $pengguna['id']);
$stmt->execute();
$terbaru = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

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

<?php if ($statistik['tolak'] > 0): ?>
			<div class="alert alert-warning d-flex justify-content-between align-items-center">
				<span><?= (int) $statistik['tolak'] ?> pengajuan ditolak dan perlu diperbaiki.</span>
				<a class="btn btn-sm btn-warning" href="<?= e(url('mahasiswa/pengajuan.php?status=tolak')) ?>">Lihat</a>
			</div>
<?php endif; ?>

<?php require __DIR__ . '/../komponen/kartu_statistik.php'; ?>

			<div class="card">
				<div class="card-header d-flex justify-content-between align-items-center">
					<h5 class="card-title mb-0">Pengajuan Terbaru</h5>
					<a class="small" href="<?= e(url('mahasiswa/pengajuan.php')) ?>">Lihat semua</a>
				</div>
				<div class="card-body">
<?php if ($terbaru === []): ?>
					<p class="text-muted mb-0">Belum ada pengajuan.
						<a href="<?= e(url('mahasiswa/tambah_pengajuan.php')) ?>">Kirim pengajuan pertama Anda</a>.</p>
<?php else: ?>
					<ul class="list-group list-group-flush">
<?php foreach ($terbaru as $baris): ?>
						<li class="list-group-item px-0 d-flex justify-content-between align-items-center gap-3">
							<div>
								<a class="fw-semibold" href="<?= e(url('mahasiswa/detail_pengajuan.php?id=' . (int) $baris['id_pengajuan'])) ?>"><?= e($baris['judul']) ?></a>
								<div class="small text-muted"><?= e($baris['subkategori']) ?> · <?= e($baris['capaian']) ?> · diperbarui <?= e(format_tanggal($baris['diubah_pada'], true)) ?></div>
							</div>
							<?= badge_status($baris['status']) ?>
						</li>
<?php endforeach; ?>
					</ul>
<?php endif; ?>
				</div>
			</div>
<?php require __DIR__ . '/../komponen/kaki.php'; ?>
