<?php
/**
 * All submissions for Tim Media, filtered by category, level, activity date range and status,
 * plus a text search over title, activity, student name and NIM (spec §6.3).
 */

declare(strict_types=1);

require_once __DIR__ . '/../pemeriksaan/cek_media.php';
require_once __DIR__ . '/../konfigurasi/pengajuan.php';

$filter = [
    'q'        => kueri('q'),
    'kategori' => kueri('kategori'),
    'tingkat'  => kueri('tingkat'),
    'status'   => kueri('status'),
    'dari'     => kueri('dari'),
    'sampai'   => kueri('sampai'),
];
if (!isset(KATEGORI[$filter['kategori']])) {
    $filter['kategori'] = '';
}
if (!isset(TINGKAT[$filter['tingkat']])) {
    $filter['tingkat'] = '';
}
if (!isset(STATUS[$filter['status']])) {
    $filter['status'] = '';
}
foreach (['dari', 'sampai'] as $kunci) {
    if (!tanggal_valid($filter[$kunci])) {
        $filter[$kunci] = '';
    }
}

$sql = 'SELECT p.id_pengajuan, p.judul, p.kategori, p.subkategori, p.nama_kegiatan, p.capaian, p.tingkat_kegiatan,
               p.tanggal_kegiatan, p.status, p.dibuat_pada, p.diubah_pada,
               u.nama_lengkap AS nama_pengusul, u.nomor_identitas AS nim_pengusul,
               (SELECT COUNT(*) FROM riwayat_verifikasi r WHERE r.id_pengajuan = p.id_pengajuan) AS jumlah_riwayat
        FROM pengajuan p JOIN pengguna u ON u.id_pengguna = p.id_pengguna
        WHERE 1 = 1';
$tipe  = '';
$param = [];

if ($filter['q'] !== '') {
    $pola  = '%' . addcslashes($filter['q'], '%_\\') . '%';
    $sql  .= ' AND (p.judul LIKE ? OR p.nama_kegiatan LIKE ? OR p.penyelenggara LIKE ? OR u.nama_lengkap LIKE ? OR u.nomor_identitas LIKE ?)';
    $tipe .= 'sssss';
    array_push($param, $pola, $pola, $pola, $pola, $pola);
}
foreach (['kategori' => 'p.kategori = ?', 'tingkat' => 'p.tingkat_kegiatan = ?', 'status' => 'p.status = ?',
          'dari' => 'p.tanggal_kegiatan >= ?', 'sampai' => 'p.tanggal_kegiatan <= ?'] as $kunci => $kondisi) {
    if ($filter[$kunci] !== '') {
        $sql    .= ' AND ' . $kondisi;
        $tipe   .= 's';
        $param[] = $filter[$kunci];
    }
}
// Waiting submissions first (oldest first, so they are reviewed in order), then the rest.
$sql .= " ORDER BY p.status = 'terkirim' DESC,
                   CASE WHEN p.status = 'terkirim' THEN p.diubah_pada END ASC,
                   p.diubah_pada DESC";

$stmt = db()->prepare($sql);
if ($tipe !== '') {
    $stmt->bind_param($tipe, ...$param);
}
$stmt->execute();
$daftar = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$ada_filter = array_filter($filter, static fn ($v) => $v !== '') !== [];

$judul_halaman = 'Daftar Pengajuan';
$menu_aktif    = 'pengajuan';
$remah         = [['Daftar Pengajuan', null]];
$css_tambahan  = ['datatables'];
$js_tambahan   = ['datatables'];
require __DIR__ . '/../komponen/kepala.php';
require __DIR__ . '/../komponen/navigasi.php';
?>
			<div class="card">
				<div class="card-body">
					<form method="get" class="row g-2 align-items-end mb-3">
						<div class="col-lg-6 col-md-12">
							<label class="form-label small text-muted" for="q">Cari</label>
							<input type="search" class="form-control" id="q" name="q" value="<?= e($filter['q']) ?>"
								placeholder="Judul, kegiatan, nama mahasiswa, NIM…">
						</div>
						<div class="col-lg-2 col-md-3">
							<label class="form-label small text-muted" for="kategori">Kategori</label>
							<select class="form-select" id="kategori" name="kategori">
								<option value="">Semua</option>
<?php foreach (KATEGORI as $kunci => $kategori): ?>
								<option value="<?= e($kunci) ?>"<?= $filter['kategori'] === $kunci ? ' selected' : '' ?>><?= e($kategori['label']) ?></option>
<?php endforeach; ?>
							</select>
						</div>
						<div class="col-lg-2 col-md-3">
							<label class="form-label small text-muted" for="tingkat">Tingkat</label>
							<select class="form-select" id="tingkat" name="tingkat">
								<option value="">Semua</option>
<?php foreach (TINGKAT as $kunci => $label): ?>
								<option value="<?= e($kunci) ?>"<?= $filter['tingkat'] === $kunci ? ' selected' : '' ?>><?= e($label) ?></option>
<?php endforeach; ?>
							</select>
						</div>
						<div class="col-lg-2 col-md-3">
							<label class="form-label small text-muted" for="status">Status</label>
							<select class="form-select" id="status" name="status">
								<option value="">Semua</option>
<?php foreach (STATUS as $kunci => $label): ?>
								<option value="<?= e($kunci) ?>"<?= $filter['status'] === $kunci ? ' selected' : '' ?>><?= e($label) ?></option>
<?php endforeach; ?>
							</select>
						</div>
						<div class="col-lg-3 col-md-4">
							<label class="form-label small text-muted" for="dari">Tanggal kegiatan dari</label>
							<input type="date" class="form-control" id="dari" name="dari" value="<?= e($filter['dari']) ?>">
						</div>
						<div class="col-lg-3 col-md-4">
							<label class="form-label small text-muted" for="sampai">sampai</label>
							<input type="date" class="form-control" id="sampai" name="sampai" value="<?= e($filter['sampai']) ?>">
						</div>
						<div class="col-lg-3 col-md-4 d-flex gap-2">
							<button type="submit" class="btn btn-primary flex-fill">Terapkan</button>
<?php if ($ada_filter): ?>
							<a class="btn btn-outline-secondary" href="<?= e(url('media/pengajuan.php')) ?>">Reset</a>
<?php endif; ?>
						</div>
					</form>

<?php if ($daftar === []): ?>
					<div class="text-center text-muted py-5"><?= $ada_filter ? 'Tidak ada pengajuan yang cocok dengan filter.' : 'Belum ada pengajuan.' ?></div>
<?php else: ?>
					<div class="table-responsive">
						<table class="table table-hover align-middle mb-0 tabel-data">
							<thead>
								<tr>
									<th>Judul prestasi</th>
									<th>Mahasiswa</th>
									<th>Kategori</th>
									<th>Tingkat</th>
									<th>Tanggal kegiatan</th>
									<th>Status</th>
									<th class="text-end no-sort">Aksi</th>
								</tr>
							</thead>
							<tbody>
<?php foreach ($daftar as $baris):
    $detail = url('media/detail_pengajuan.php?id=' . (int) $baris['id_pengajuan']);
?>
								<tr>
									<td class="kolom-utama">
										<a class="fw-semibold" href="<?= e($detail) ?>"><?= e($baris['judul']) ?></a>
										<div class="small text-muted"><?= e($baris['nama_kegiatan']) ?> · <?= e($baris['capaian']) ?></div>
									</td>
									<td class="text-nowrap">
										<?= e($baris['nama_pengusul']) ?>
										<div class="small text-muted"><?= e($baris['nim_pengusul'] ?? '-') ?></div>
									</td>
									<td>
										<?= e(KATEGORI[$baris['kategori']]['label'] ?? $baris['kategori']) ?>
										<div class="small text-muted"><?= e($baris['subkategori']) ?></div>
									</td>
									<td><?= e(TINGKAT[$baris['tingkat_kegiatan']] ?? $baris['tingkat_kegiatan']) ?></td>
									<td data-order="<?= e($baris['tanggal_kegiatan']) ?>"><?= e(format_tanggal($baris['tanggal_kegiatan'])) ?></td>
									<td>
										<?= badge_status($baris['status']) ?>
<?php if ($baris['status'] === 'terkirim' && (int) $baris['jumlah_riwayat'] > 0): ?>
										<div class="small text-muted mt-1">kiriman ulang</div>
<?php endif; ?>
									</td>
									<td class="text-end">
										<a class="btn btn-sm <?= $baris['status'] === 'terkirim' ? 'btn-primary' : 'btn-outline-primary' ?>" href="<?= e($detail) ?>">
											<?= $baris['status'] === 'terkirim' ? 'Periksa' : 'Detail' ?>
										</a>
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
