<?php
/**
 * Tim Media detail / review page (spec §6.3). For a Terkirim submission it shows the reject
 * form (aksi/tolak_pengajuan.php); publishing is added in phase 8.
 */

declare(strict_types=1);

require_once __DIR__ . '/../pemeriksaan/cek_media.php';
require_once __DIR__ . '/../konfigurasi/pengajuan.php';

$data = ambil_pengajuan(id_dari(kueri('id')));
if ($data === null) {
    set_flash('danger', 'Pengajuan tidak ditemukan.');
    alihkan('media/pengajuan.php');
}

$id        = (int) $data['id_pengajuan'];
$riwayat   = ambil_riwayat($id);
$publikasi = ambil_publikasi($id);
$pengusul  = [
    'nama'  => $data['nama_pengusul'],
    'nim'   => $data['nim_pengusul'],
    'surel' => $data['surel_pengusul'],
];
$lama = ambil_input_lama();

$judul_halaman = 'Pemeriksaan Pengajuan';
$menu_aktif    = 'pengajuan';
$remah         = [['Daftar Pengajuan', 'media/pengajuan.php'], ['Detail', null]];
$css_tambahan  = ['sweetalert2'];
$js_tambahan   = ['sweetalert2'];
require __DIR__ . '/../komponen/kepala.php';
require __DIR__ . '/../komponen/navigasi.php';
?>
<?php if ($data['status'] === 'terkirim'): ?>
			<div class="card mb-3 border-primary">
				<div class="card-header">
					<h5 class="card-title mb-0">Keputusan Pemeriksaan</h5>
				</div>
				<div class="card-body">
<?php if ($riwayat !== []): ?>
					<p class="small text-muted">Pengajuan ini kiriman ulang setelah ditolak. Periksa apakah alasan penolakan sebelumnya sudah diperbaiki.</p>
<?php endif; ?>
					<div class="row g-4">
						<div class="col-lg-6">
							<h6 class="fw-bold">Tolak</h6>
							<form method="post" action="<?= e(url('aksi/tolak_pengajuan.php')) ?>" novalidate
								data-konfirmasi="Tolak pengajuan ini? Mahasiswa akan melihat alasan penolakan dan dapat memperbaikinya.">
								<?= csrf_field() ?>
								<input type="hidden" name="id_pengajuan" value="<?= $id ?>">
								<label class="form-label" for="catatan">Alasan penolakan <span class="text-danger">*</span></label>
								<textarea class="form-control mb-2" id="catatan" name="catatan" rows="4" maxlength="2000" required
									placeholder="Jelaskan data yang kurang atau perlu diperbaiki."><?= e($lama['catatan'] ?? '') ?></textarea>
								<button type="submit" class="btn btn-danger">Tolak Pengajuan</button>
							</form>
						</div>
						<div class="col-lg-6">
							<h6 class="fw-bold">Layak</h6>
							<p class="text-muted mb-0">Pengajuan yang layak tetap berstatus <strong>Terkirim</strong> sampai dipublikasikan dan tautan publikasinya dicatat.</p>
						</div>
					</div>
				</div>
			</div>
<?php elseif ($data['status'] === 'tolak'): ?>
			<div class="alert alert-secondary">Pengajuan ditolak dan menunggu perbaikan dari mahasiswa.</div>
<?php endif; ?>

<?php require __DIR__ . '/../komponen/rincian_pengajuan.php'; ?>
<?php require __DIR__ . '/../komponen/kaki.php'; ?>
