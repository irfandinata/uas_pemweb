<?php
/** All recorded publication links, filtered by medium, publication period and text (spec §6.3). */

declare(strict_types=1);

require_once __DIR__ . '/../pemeriksaan/cek_media.php';

$filter = [
    'q'      => kueri('q'),
    'media'  => kueri('media'),
    'dari'   => kueri('dari'),
    'sampai' => kueri('sampai'),
];
if (!isset(MEDIA_PUBLIKASI[$filter['media']])) {
    $filter['media'] = '';
}
foreach (['dari', 'sampai'] as $kunci) {
    if (!tanggal_valid($filter[$kunci])) {
        $filter[$kunci] = '';
    }
}

$sql = 'SELECT pb.id_publikasi, pb.media_publikasi, pb.tautan_publikasi, pb.diterbitkan_pada,
               p.id_pengajuan, p.judul, p.capaian, p.tingkat_kegiatan,
               m.nama_lengkap AS nama_mahasiswa, m.nomor_identitas AS nim,
               t.nama_lengkap AS nama_penerbit
        FROM publikasi pb
        JOIN pengajuan p ON p.id_pengajuan = pb.id_pengajuan
        JOIN pengguna m ON m.id_pengguna = p.id_pengguna
        JOIN pengguna t ON t.id_pengguna = pb.id_penerbit
        WHERE 1 = 1';
$tipe  = '';
$param = [];

if ($filter['q'] !== '') {
    $pola  = '%' . addcslashes($filter['q'], '%_\\') . '%';
    $sql  .= ' AND (p.judul LIKE ? OR m.nama_lengkap LIKE ? OR m.nomor_identitas LIKE ? OR pb.tautan_publikasi LIKE ?)';
    $tipe .= 'ssss';
    array_push($param, $pola, $pola, $pola, $pola);
}
if ($filter['media'] !== '') {
    $sql    .= ' AND pb.media_publikasi = ?';
    $tipe   .= 's';
    $param[] = $filter['media'];
}
if ($filter['dari'] !== '') {
    $sql    .= ' AND pb.diterbitkan_pada >= ?';
    $tipe   .= 's';
    $param[] = $filter['dari'] . ' 00:00:00';
}
if ($filter['sampai'] !== '') {
    $sql    .= ' AND pb.diterbitkan_pada <= ?';
    $tipe   .= 's';
    $param[] = $filter['sampai'] . ' 23:59:59';
}
$sql .= ' ORDER BY pb.diterbitkan_pada DESC, pb.id_publikasi DESC';

$stmt = db()->prepare($sql);
if ($tipe !== '') {
    $stmt->bind_param($tipe, ...$param);
}
$stmt->execute();
$daftar = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$siap = hitung_status()['terkirim'];
$ada_filter = array_filter($filter, static fn ($v) => $v !== '') !== [];

$judul_halaman = 'Publikasi';
$menu_aktif    = 'publikasi';
$remah         = [['Publikasi', null]];
$css_tambahan  = ['datatables'];
$js_tambahan   = ['datatables'];
require __DIR__ . '/../komponen/kepala.php';
require __DIR__ . '/../komponen/navigasi.php';
?>
<?php if ($siap > 0): ?>
			<div class="alert alert-info d-flex justify-content-between align-items-center">
				<span><?= (int) $siap ?> pengajuan berstatus Terkirim menunggu pemeriksaan atau publikasi.</span>
				<a class="btn btn-sm btn-primary" href="<?= e(url('media/pengajuan.php?status=terkirim')) ?>">Periksa</a>
			</div>
<?php endif; ?>
			<div class="card">
				<div class="card-body">
					<form method="get" class="row g-2 align-items-end mb-3">
						<div class="col-lg-4 col-md-12">
							<label class="form-label small text-muted" for="q">Cari</label>
							<input type="search" class="form-control" id="q" name="q" value="<?= e($filter['q']) ?>"
								placeholder="Judul, nama mahasiswa, NIM, tautan…">
						</div>
						<div class="col-lg-2 col-md-3">
							<label class="form-label small text-muted" for="media">Media</label>
							<select class="form-select" id="media" name="media">
								<option value="">Semua</option>
<?php foreach (MEDIA_PUBLIKASI as $kunci => $label): ?>
								<option value="<?= e($kunci) ?>"<?= $filter['media'] === $kunci ? ' selected' : '' ?>><?= e($label) ?></option>
<?php endforeach; ?>
							</select>
						</div>
						<div class="col-lg-2 col-md-3">
							<label class="form-label small text-muted" for="dari">Terbit dari</label>
							<input type="date" class="form-control" id="dari" name="dari" value="<?= e($filter['dari']) ?>">
						</div>
						<div class="col-lg-2 col-md-3">
							<label class="form-label small text-muted" for="sampai">sampai</label>
							<input type="date" class="form-control" id="sampai" name="sampai" value="<?= e($filter['sampai']) ?>">
						</div>
						<div class="col-lg-2 col-md-3 d-flex gap-2">
							<button type="submit" class="btn btn-primary flex-fill">Terapkan</button>
<?php if ($ada_filter): ?>
							<a class="btn btn-outline-secondary" href="<?= e(url('media/publikasi.php')) ?>">Reset</a>
<?php endif; ?>
						</div>
					</form>

<?php if ($daftar === []): ?>
					<div class="text-center text-muted py-5"><?= $ada_filter ? 'Tidak ada publikasi yang cocok dengan filter.' : 'Belum ada publikasi.' ?></div>
<?php else: ?>
					<div class="table-responsive">
						<table class="table table-hover align-middle mb-0 tabel-data">
							<thead>
								<tr>
									<th>Tanggal terbit</th>
									<th>Prestasi</th>
									<th>Mahasiswa</th>
									<th>Media</th>
									<th class="no-sort">Tautan</th>
									<th>Dicatat oleh</th>
								</tr>
							</thead>
							<tbody>
<?php foreach ($daftar as $baris): ?>
								<tr>
									<td data-order="<?= e($baris['diterbitkan_pada']) ?>" class="text-nowrap"><?= e(format_tanggal($baris['diterbitkan_pada'], true)) ?></td>
									<td class="kolom-utama">
										<a class="fw-semibold" href="<?= e(url('media/detail_pengajuan.php?id=' . (int) $baris['id_pengajuan'])) ?>"><?= e($baris['judul']) ?></a>
										<div class="small text-muted"><?= e($baris['capaian']) ?> · <?= e(TINGKAT[$baris['tingkat_kegiatan']] ?? $baris['tingkat_kegiatan']) ?></div>
									</td>
									<td class="text-nowrap">
										<?= e($baris['nama_mahasiswa']) ?>
										<div class="small text-muted"><?= e($baris['nim'] ?? '-') ?></div>
									</td>
									<td><span class="badge bg-success-subtle text-success-emphasis"><?= e(MEDIA_PUBLIKASI[$baris['media_publikasi']] ?? $baris['media_publikasi']) ?></span></td>
									<td class="text-break" style="max-width: 280px;">
										<a href="<?= e($baris['tautan_publikasi']) ?>" target="_blank" rel="noopener noreferrer"><?= e($baris['tautan_publikasi']) ?></a>
									</td>
									<td><?= e($baris['nama_penerbit']) ?></td>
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
