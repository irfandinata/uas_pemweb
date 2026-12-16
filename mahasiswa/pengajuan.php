<?php
/** The student's own submissions, with search and status filter (spec §6.2). */

declare(strict_types=1);

require_once __DIR__ . '/../pemeriksaan/cek_mahasiswa.php';
require_once __DIR__ . '/../konfigurasi/pengajuan.php';

$cari   = kueri('q');
$status = kueri('status');
if (!isset(STATUS[$status])) {
    $status = '';
}

$sql = 'SELECT p.id_pengajuan, p.judul, p.kategori, p.subkategori, p.nama_kegiatan, p.tingkat_kegiatan,
               p.tanggal_kegiatan, p.capaian, p.status, p.diubah_pada,
               (SELECT COUNT(*) FROM riwayat_verifikasi r WHERE r.id_pengajuan = p.id_pengajuan) AS jumlah_riwayat
        FROM pengajuan p
        WHERE p.id_pengguna = ?';
$tipe   = 'i';
$param  = [$pengguna['id']];

if ($cari !== '') {
    $sql   .= ' AND (p.judul LIKE ? OR p.nama_kegiatan LIKE ? OR p.penyelenggara LIKE ? OR p.capaian LIKE ? OR p.subkategori LIKE ?)';
    $pola   = '%' . addcslashes($cari, '%_\\') . '%';
    $tipe  .= 'sssss';
    array_push($param, $pola, $pola, $pola, $pola, $pola);
}
if ($status !== '') {
    $sql    .= ' AND p.status = ?';
    $tipe   .= 's';
    $param[] = $status;
}
$sql .= ' ORDER BY p.diubah_pada DESC, p.id_pengajuan DESC';

$stmt = db()->prepare($sql);
$stmt->bind_param($tipe, ...$param);
$stmt->execute();
$daftar = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$judul_halaman = 'Pengajuan Saya';
$menu_aktif    = 'pengajuan';
$remah         = [['Pengajuan Saya', null]];
$aksi_header   = '<a class="btn btn-primary btn-sm" href="' . e(url('mahasiswa/tambah_pengajuan.php')) . '">+ Pengajuan Baru</a>';
$css_tambahan  = ['datatables', 'sweetalert2'];
$js_tambahan   = ['datatables', 'sweetalert2'];
require __DIR__ . '/../komponen/kepala.php';
require __DIR__ . '/../komponen/navigasi.php';
?>
			<div class="card">
				<div class="card-body">
					<form method="get" class="row g-2 align-items-end mb-3">
						<div class="col-md-6">
							<label class="form-label small text-muted" for="q">Cari</label>
							<input type="search" class="form-control" id="q" name="q" value="<?= e($cari) ?>"
								placeholder="Judul, kegiatan, penyelenggara, capaian…">
						</div>
						<div class="col-md-3">
							<label class="form-label small text-muted" for="status">Status</label>
							<select class="form-select" id="status" name="status">
								<option value="">Semua status</option>
<?php foreach (STATUS as $kunci => $label): ?>
								<option value="<?= e($kunci) ?>"<?= $status === $kunci ? ' selected' : '' ?>><?= e($label) ?></option>
<?php endforeach; ?>
							</select>
						</div>
						<div class="col-md-3 d-flex gap-2">
							<button type="submit" class="btn btn-primary flex-fill">Terapkan</button>
<?php if ($cari !== '' || $status !== ''): ?>
							<a class="btn btn-outline-secondary" href="<?= e(url('mahasiswa/pengajuan.php')) ?>">Reset</a>
<?php endif; ?>
						</div>
					</form>

<?php if ($daftar === []): ?>
					<div class="text-center text-muted py-5">
<?php if ($cari !== '' || $status !== ''): ?>
						Tidak ada pengajuan yang cocok dengan pencarian.
<?php else: ?>
						Anda belum memiliki pengajuan.
						<a href="<?= e(url('mahasiswa/tambah_pengajuan.php')) ?>">Kirim pengajuan pertama Anda</a>.
<?php endif; ?>
					</div>
<?php else: ?>
					<div class="table-responsive">
						<table class="table table-hover align-middle mb-0 tabel-data">
							<thead>
								<tr>
									<th>Judul prestasi</th>
									<th>Kategori</th>
									<th>Tingkat</th>
									<th>Tanggal kegiatan</th>
									<th>Status</th>
									<th class="text-end no-sort">Aksi</th>
								</tr>
							</thead>
							<tbody>
<?php foreach ($daftar as $baris):
    $hak = hak_mahasiswa($baris['status'], (int) $baris['jumlah_riwayat']);
    $detail = url('mahasiswa/detail_pengajuan.php?id=' . (int) $baris['id_pengajuan']);
?>
								<tr>
									<td class="kolom-utama">
										<a class="fw-semibold" href="<?= e($detail) ?>"><?= e($baris['judul']) ?></a>
										<div class="small text-muted"><?= e($baris['nama_kegiatan']) ?> · <?= e($baris['capaian']) ?></div>
									</td>
									<td class="text-nowrap">
										<?= e(KATEGORI[$baris['kategori']]['label'] ?? $baris['kategori']) ?>
										<div class="small text-muted"><?= e($baris['subkategori']) ?></div>
									</td>
									<td><?= e(TINGKAT[$baris['tingkat_kegiatan']] ?? $baris['tingkat_kegiatan']) ?></td>
									<td data-order="<?= e($baris['tanggal_kegiatan']) ?>"><?= e(format_tanggal($baris['tanggal_kegiatan'])) ?></td>
									<td><?= badge_status($baris['status']) ?></td>
									<td class="text-end text-nowrap">
										<a class="btn btn-sm btn-outline-primary" href="<?= e($detail) ?>">Detail</a>
<?php if ($hak['ubah']): ?>
										<a class="btn btn-sm btn-outline-secondary" href="<?= e(url('mahasiswa/ubah_pengajuan.php?id=' . (int) $baris['id_pengajuan'])) ?>"><?= $baris['status'] === 'tolak' ? 'Perbaiki' : 'Ubah' ?></a>
<?php endif; ?>
<?php if ($hak['hapus']): ?>
										<form method="post" action="<?= e(url('aksi/hapus_pengajuan.php')) ?>" class="d-inline"
											data-konfirmasi="Hapus pengajuan &quot;<?= e($baris['judul']) ?>&quot;? Tindakan ini tidak dapat dibatalkan.">
											<?= csrf_field() ?>
											<input type="hidden" name="id_pengajuan" value="<?= (int) $baris['id_pengajuan'] ?>">
											<button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
										</form>
<?php endif; ?>
									</td>
								</tr>
<?php endforeach; ?>
							</tbody>
						</table>
					</div>
<?php endif; ?>
				</div>
			</div>
<?php
$skrip_halaman = 'aktifkanTabelData();';
require __DIR__ . '/../komponen/kaki.php';
