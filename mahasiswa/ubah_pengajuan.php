<?php
/**
 * Edit a submission (Terkirim without a decision) or fix a rejected one and resubmit it.
 * Submits to aksi/ubah_pengajuan.php, which checks the status again before saving.
 */

declare(strict_types=1);

require_once __DIR__ . '/../pemeriksaan/cek_mahasiswa.php';
require_once __DIR__ . '/../konfigurasi/pengajuan.php';

$data = ambil_pengajuan_milik(id_dari(kueri('id')), $pengguna['id']);
if ($data === null) {
    set_flash('danger', 'Pengajuan tidak ditemukan.');
    alihkan('mahasiswa/pengajuan.php');
}

$id  = (int) $data['id_pengajuan'];
$hak = hak_mahasiswa($data['status'], $data['jumlah_riwayat']);
if (!$hak['ubah']) {
    set_flash('warning', 'Pengajuan ini tidak dapat diubah karena sudah diperiksa atau diterbitkan Tim Media.');
    alihkan('mahasiswa/detail_pengajuan.php?id=' . $id);
}

$perbaikan = $data['status'] === 'tolak';
$riwayat   = $perbaikan ? ambil_riwayat($id) : [];

$lama         = ambil_input_lama();
$nilai        = $lama !== [] ? $lama : $data;
$aksi_form    = 'aksi/ubah_pengajuan.php';
$id_pengajuan = $id;
$label_tombol = $perbaikan ? 'Kirim Ulang' : 'Simpan Perubahan';
$batal        = 'mahasiswa/detail_pengajuan.php?id=' . $id;

$judul_halaman = $perbaikan ? 'Perbaiki Pengajuan' : 'Ubah Pengajuan';
$menu_aktif    = 'pengajuan';
$remah         = [
    ['Pengajuan Saya', 'mahasiswa/pengajuan.php'],
    ['Detail', 'mahasiswa/detail_pengajuan.php?id=' . $id],
    [$perbaikan ? 'Perbaiki' : 'Ubah', null],
];
require __DIR__ . '/../komponen/kepala.php';
require __DIR__ . '/../komponen/navigasi.php';
?>
			<div class="mb-3">
				<h2 class="fw-bold mb-1"><?= e($judul_halaman) ?></h2>
<?php if ($perbaikan): ?>
				<p class="text-muted mb-0">Setelah dikirim ulang, status kembali menjadi <strong>Terkirim</strong>. Riwayat penolakan tetap tersimpan.</p>
<?php else: ?>
				<p class="text-muted mb-0">Pengajuan masih dapat diubah karena belum diperiksa Tim Media.</p>
<?php endif; ?>
			</div>

<?php if ($perbaikan && $riwayat !== []): ?>
			<div class="alert alert-danger">
				<strong>Alasan penolakan:</strong> <?= e($riwayat[0]['catatan'] ?? '-') ?>
			</div>
<?php endif; ?>

<?php require __DIR__ . '/../komponen/form_pengajuan.php'; ?>
<?php require __DIR__ . '/../komponen/kaki.php'; ?>
