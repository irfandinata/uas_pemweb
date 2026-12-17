<?php
/**
 * Tim Media detail / review page (spec §6.3). The submission data comes first. Terkirim: two
 * decision buttons in the page header (always visible), each opening a dialog — reject with a
 * reason (aksi/tolak_pengajuan.php) or accept and record the publication link
 * (aksi/simpan_publikasi.php). A resubmission shows the last rejection reason on top.
 * Terbit: add another link, or correct a recorded one in its own dialog (aksi/ubah_publikasi.php).
 */

declare(strict_types=1);

require_once __DIR__ . '/../pemeriksaan/cek_media.php';
require_once __DIR__ . '/../konfigurasi/pengajuan.php';
require_once __DIR__ . '/../komponen/ikon.php';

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

// After a refused decision or link edit, reopen its dialog with the old input and show the
// messages inside it. A refused "add link" keeps its messages on top of the page.
$id_publikasi = array_map(static fn(array $p): int => (int) $p['id_publikasi'], $publikasi);
$dialog_buka  = null;
if ($data['status'] === 'terkirim') {
    if (isset($lama['catatan'])) {
        $dialog_buka = 'tolak';
    } elseif (isset($lama['tautan_publikasi'])) {
        $dialog_buka = 'terima';
    }
} elseif ($data['status'] === 'terbit' && in_array(id_dari($lama['id_publikasi'] ?? ''), $id_publikasi, true)) {
    $dialog_buka = 'ubah-' . id_dari($lama['id_publikasi']);
}
$ubah_publikasi = $data['status'] === 'terbit';
$pesan_dialog = $dialog_buka !== null ? ambil_flash() : [];

// Latest rejection (history is newest first), shown above the data of a resubmission.
$tolak_terakhir = null;
if ($data['status'] === 'terkirim') {
    foreach ($riwayat as $r) {
        if ($r['keputusan'] === 'tolak') {
            $tolak_terakhir = $r;
            break;
        }
    }
}

$aksi_header = $data['status'] === 'terkirim'
    ? '<button type="button" class="btn btn-sm btn-outline-danger d-inline-flex align-items-center text-nowrap" data-bs-toggle="modal" data-bs-target="#dialog-tolak">'
        . ikon('tolak', 16, 'me-1') . 'Tolak</button>'
        . '<button type="button" class="btn btn-sm btn-success d-inline-flex align-items-center text-nowrap" data-bs-toggle="modal" data-bs-target="#dialog-terima">'
        . ikon('terbit', 16, 'me-1') . 'Terima</button>'
    : '';

$judul_halaman = 'Pemeriksaan Pengajuan';
$menu_aktif    = 'pengajuan';
$remah         = [['Daftar Pengajuan', 'media/pengajuan.php'], ['Detail', null]];
require __DIR__ . '/../komponen/kepala.php';
require __DIR__ . '/../komponen/navigasi.php';
?>
<?php if ($tolak_terakhir !== null): ?>
			<div class="alert alert-warning mb-3">
				<div class="fw-semibold">Kiriman ulang setelah ditolak</div>
				<div class="small mb-1">Periksa apakah alasan penolakan terakhir (<?= e(format_tanggal($tolak_terakhir['diperiksa_pada'], true)) ?>, <?= e($tolak_terakhir['pemeriksa']) ?>) sudah diperbaiki:</div>
				<div class="teks-panjang fst-italic"><?= e((string) $tolak_terakhir['catatan']) ?></div>
			</div>
<?php endif; ?>
<?php require __DIR__ . '/../komponen/rincian_pengajuan.php'; ?>

<?php if ($data['status'] === 'terkirim'): ?>

			<div class="modal fade" id="dialog-tolak" tabindex="-1" aria-labelledby="judul-dialog-tolak" aria-hidden="true"<?= $dialog_buka === 'tolak' ? ' data-buka="1"' : '' ?>>
				<div class="modal-dialog modal-dialog-centered">
					<form class="modal-content" method="post" action="<?= e(url('aksi/tolak_pengajuan.php')) ?>" novalidate data-validasi>
						<div class="modal-header">
							<h5 class="modal-title" id="judul-dialog-tolak">Tolak Pengajuan</h5>
							<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
						</div>
						<div class="modal-body">
<?php if ($dialog_buka === 'tolak') { $daftar_flash = $pesan_dialog; require __DIR__ . '/../komponen/pesan.php'; unset($daftar_flash); } ?>
							<p class="small text-muted">Mahasiswa akan melihat alasan ini dan dapat memperbaiki lalu mengirim ulang pengajuannya.</p>
							<?= csrf_field() ?>
							<input type="hidden" name="id_pengajuan" value="<?= $id ?>">
							<label class="form-label" for="catatan">Alasan penolakan <span class="text-danger">*</span></label>
							<textarea class="form-control" id="catatan" name="catatan" rows="5" maxlength="2000" required data-fokus
								placeholder="Jelaskan data yang kurang atau perlu diperbaiki."><?= e($lama['catatan'] ?? '') ?></textarea>
							<div class="invalid-feedback">Alasan penolakan wajib diisi.</div>
						</div>
						<div class="modal-footer">
							<button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
							<button type="submit" class="btn btn-danger">Tolak Pengajuan</button>
						</div>
					</form>
				</div>
			</div>

			<div class="modal fade" id="dialog-terima" tabindex="-1" aria-labelledby="judul-dialog-terima" aria-hidden="true"<?= $dialog_buka === 'terima' ? ' data-buka="1"' : '' ?>>
				<div class="modal-dialog modal-dialog-centered modal-lg">
					<form class="modal-content" method="post" action="<?= e(url('aksi/simpan_publikasi.php')) ?>" novalidate data-validasi>
						<div class="modal-header">
							<h5 class="modal-title" id="judul-dialog-terima">Terima dan Terbitkan</h5>
							<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
						</div>
						<div class="modal-body">
<?php if ($dialog_buka === 'terima') { $daftar_flash = $pesan_dialog; require __DIR__ . '/../komponen/pesan.php'; unset($daftar_flash); } ?>
							<p class="small text-muted">Publikasikan prestasi melalui media resmi program studi terlebih dahulu, lalu catat tautannya di sini. Setelah disimpan status menjadi <strong>Terbit</strong> dan mahasiswa tidak dapat mengubahnya lagi.</p>
							<?= csrf_field() ?>
							<input type="hidden" name="id_pengajuan" value="<?= $id ?>">
<?php $isian = $lama; $terbit = true; $awalan_id = 'terbit'; require __DIR__ . '/../komponen/form_publikasi.php'; ?>
						</div>
						<div class="modal-footer">
							<button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
							<button type="submit" class="btn btn-success">Terbitkan</button>
						</div>
					</form>
				</div>
			</div>
<?php elseif ($data['status'] === 'terbit'): ?>
			<div class="card mt-3">
				<div class="card-header"><h5 class="card-title mb-0">Tambah Tautan Publikasi</h5></div>
				<div class="card-body">
					<p class="small text-muted">Prestasi ini sudah terbit. Tambahkan tautan bila dipublikasikan juga di media lain.</p>
					<form method="post" action="<?= e(url('aksi/simpan_publikasi.php')) ?>" novalidate data-validasi>
						<?= csrf_field() ?>
						<input type="hidden" name="id_pengajuan" value="<?= $id ?>">
<?php $isian = isset($lama['id_publikasi']) ? [] : $lama; $terbit = false; $awalan_id = 'tambah'; require __DIR__ . '/../komponen/form_publikasi.php'; ?>
						<button type="submit" class="btn btn-outline-success mt-3">Tambah Tautan</button>
					</form>
				</div>
			</div>
<?php foreach ($publikasi as $pub):
    $id_pub = (int) $pub['id_publikasi'];
    $buka   = $dialog_buka === 'ubah-' . $id_pub;
?>

			<div class="modal fade" id="dialog-ubah-tautan-<?= $id_pub ?>" tabindex="-1" aria-labelledby="judul-ubah-tautan-<?= $id_pub ?>" aria-hidden="true"<?= $buka ? ' data-buka="1"' : '' ?>>
				<div class="modal-dialog modal-dialog-centered modal-lg">
					<form class="modal-content" method="post" action="<?= e(url('aksi/ubah_publikasi.php')) ?>" novalidate data-validasi>
						<div class="modal-header">
							<h5 class="modal-title" id="judul-ubah-tautan-<?= $id_pub ?>">Ubah Tautan Publikasi</h5>
							<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
						</div>
						<div class="modal-body">
<?php if ($buka) { $daftar_flash = $pesan_dialog; require __DIR__ . '/../komponen/pesan.php'; unset($daftar_flash); } ?>
							<p class="small text-muted">Perbaiki media, tanggal, atau URL yang salah. Status pengajuan tetap <strong>Terbit</strong> dan riwayat keputusan tidak berubah.</p>
							<?= csrf_field() ?>
							<input type="hidden" name="id_pengajuan" value="<?= $id ?>">
							<input type="hidden" name="id_publikasi" value="<?= $id_pub ?>">
<?php
    $isian = $buka ? $lama : [
        'media_publikasi'  => $pub['media_publikasi'],
        'tautan_publikasi' => $pub['tautan_publikasi'],
        'diterbitkan_pada' => date('Y-m-d\TH:i', strtotime($pub['diterbitkan_pada'])),
    ];
    $terbit    = false;
    $awalan_id = 'ubah' . $id_pub;
    require __DIR__ . '/../komponen/form_publikasi.php';
?>
						</div>
						<div class="modal-footer">
							<button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
							<button type="submit" class="btn btn-primary">Simpan Perubahan</button>
						</div>
					</form>
				</div>
			</div>
<?php endforeach; ?>
<?php elseif ($data['status'] === 'tolak'): ?>
			<div class="alert alert-secondary mt-3 mb-0">Pengajuan ditolak dan menunggu perbaikan dari mahasiswa.</div>
<?php endif; ?>
<?php require __DIR__ . '/../komponen/kaki.php'; ?>
