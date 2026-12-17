<?php
/**
 * Recap report (spec §6.4): submissions by category/subcategory, level and month of the
 * activity, split by status, plus the matching list. Filterable and printable.
 */

declare(strict_types=1);

require_once __DIR__ . '/../pemeriksaan/cek_media.php';
require_once __DIR__ . '/../konfigurasi/laporan.php';

$filter = filter_laporan();

$rekap_kategori = rekap_per('kategori', $filter);
$rekap_tingkat  = rekap_per('tingkat', $filter);
$rekap_bulan    = rekap_per('bulan', $filter);
$statistik      = jumlahkan_rekap($rekap_tingkat);

// Category -> subcategory rows in the form's order; subcategories no longer on the form still show.
$tabel_kategori = [];
foreach (KATEGORI as $kunci => $kategori) {
    $baris = [];
    foreach ($kategori['subkategori'] as $sub) {
        if (isset($rekap_kategori[$kunci . '|' . $sub])) {
            $baris[$sub] = $rekap_kategori[$kunci . '|' . $sub];
        }
    }
    foreach ($rekap_kategori as $gabungan => $angka) {
        [$k, $sub] = explode('|', $gabungan, 2) + [1 => ''];
        if ($k === $kunci && !isset($baris[$sub])) {
            $baris[$sub] = $angka;
        }
    }
    if ($baris !== []) {
        $tabel_kategori[$kunci] = ['label' => $kategori['label'], 'baris' => $baris, 'jumlah' => jumlahkan_rekap($baris)];
    }
}

$tabel_tingkat = [];
foreach (TINGKAT as $kunci => $label) {
    $tabel_tingkat[$label] = $rekap_tingkat[$kunci] ?? baris_rekap_kosong();
}

// Months of the period, including months without submissions (when the span is reasonable).
$tabel_bulan = [];
if ($rekap_bulan !== []) {
    $kunci_bulan = array_keys($rekap_bulan);
    $awal  = new DateTimeImmutable(($filter['dari'] !== '' ? substr($filter['dari'], 0, 7) : $kunci_bulan[0]) . '-01');
    $akhir = new DateTimeImmutable(($filter['sampai'] !== '' ? substr($filter['sampai'], 0, 7) : end($kunci_bulan)) . '-01');
    $rentang = ((int) $akhir->format('Y') - (int) $awal->format('Y')) * 12 + (int) $akhir->format('n') - (int) $awal->format('n');
    if ($rentang >= 0 && $rentang < 36) {
        for ($b = $awal; $b <= $akhir; $b = $b->modify('+1 month')) {
            $tabel_bulan[$b->format('Y-m')] = $rekap_bulan[$b->format('Y-m')] ?? baris_rekap_kosong();
        }
    } else {
        $tabel_bulan = $rekap_bulan;
    }
}
$grafik_bulan = [];
foreach ($tabel_bulan as $bulan => $angka) {
    $grafik_bulan[format_bulan($bulan, true)] = $angka['total'];
}

[$where, $tipe, $param] = kondisi_laporan($filter);
$daftar = ambil_semua(
    'SELECT p.id_pengajuan, p.judul, p.capaian, p.kategori, p.subkategori, p.tingkat_kegiatan, p.tanggal_kegiatan,
            p.status, u.nama_lengkap, u.nomor_identitas
     FROM pengajuan p JOIN pengguna u ON u.id_pengguna = p.id_pengguna' . $where . '
     ORDER BY p.tanggal_kegiatan, p.id_pengajuan',
    $tipe,
    $param
);

// Human-readable filter summary (screen and print header).
$keterangan = [];
if ($filter['dari'] !== '' || $filter['sampai'] !== '') {
    $keterangan[] = 'Periode kegiatan ' . ($filter['dari'] !== '' ? format_tanggal($filter['dari']) : 'awal')
        . ' – ' . ($filter['sampai'] !== '' ? format_tanggal($filter['sampai']) : 'sekarang');
} else {
    $keterangan[] = 'Semua periode';
}
if ($filter['kategori'] !== '') {
    $keterangan[] = 'Kategori ' . KATEGORI[$filter['kategori']]['label'];
}
if ($filter['tingkat'] !== '') {
    $keterangan[] = 'Tingkat ' . TINGKAT[$filter['tingkat']];
}
if ($filter['status'] !== '') {
    $keterangan[] = 'Status ' . STATUS[$filter['status']];
}
$ada_filter = array_filter($filter, static fn ($v) => $v !== '') !== [];

/** Status columns of one recap row. */
function sel_rekap(array $angka, string $tag = 'td'): string
{
    $html = '';
    foreach (['terkirim', 'tolak', 'terbit', 'total'] as $kunci) {
        $html .= '<' . $tag . ' class="text-end angka-tabel' . ($kunci === 'total' ? ' fw-semibold' : '')
            . ((int) $angka[$kunci] === 0 ? ' text-body-secondary' : '') . '">'
            . (int) $angka[$kunci] . '</' . $tag . '>';
    }
    return $html;
}

$kepala_status = '<th class="text-end kolom-angka">Terkirim</th><th class="text-end kolom-angka">Tolak</th>'
    . '<th class="text-end kolom-angka">Terbit</th><th class="text-end kolom-angka">Total</th>';

$judul_halaman = 'Rekapitulasi';
$menu_aktif    = 'laporan';
$remah         = [['Rekapitulasi', null]];
$kueri_ekspor  = http_build_query(array_filter($filter, static fn ($v) => $v !== ''));
$aksi_header   = '<a class="btn btn-outline-secondary btn-sm" href="'
    . e(url('media/ekspor_laporan.php' . ($kueri_ekspor !== '' ? '?' . $kueri_ekspor : ''))) . '">Unduh CSV</a>'
    . '<button type="button" class="btn btn-primary btn-sm" data-cetak>Cetak</button>';
require __DIR__ . '/../komponen/kepala.php';
require __DIR__ . '/../komponen/navigasi.php';
?>
			<!-- Print letterhead: Undiksha logo, title, Sistem Informasi logo -->
			<div class="d-none d-print-flex align-items-center gap-3 mb-3 pb-2 border-bottom text-center">
				<img src="<?= e(aset('gambar/logo-undiksha.png')) ?>" alt="Logo Universitas Pendidikan Ganesha" width="64" height="64">
				<div class="flex-grow-1">
					<h4 class="fw-bold mb-1">Rekapitulasi Prestasi Mahasiswa</h4>
					<div>Program Studi Sistem Informasi &middot; Universitas Pendidikan Ganesha</div>
					<div class="small"><?= e(implode(' · ', $keterangan)) ?></div>
					<div class="small text-muted">Dicetak <?= e(format_tanggal(date('Y-m-d H:i:s'), true)) ?> oleh <?= e($pengguna['nama']) ?></div>
				</div>
				<img src="<?= e(aset('gambar/logo-si.png')) ?>" alt="Logo Program Studi Sistem Informasi" width="64" height="64">
			</div>

			<div class="card mb-3 d-print-none">
				<div class="card-body">
					<form method="get" class="row g-2 align-items-end">
						<div class="col-lg-2 col-md-4">
							<label class="form-label small text-muted" for="dari">Tanggal kegiatan dari</label>
							<input type="date" class="form-control" id="dari" name="dari" value="<?= e($filter['dari']) ?>">
						</div>
						<div class="col-lg-2 col-md-4">
							<label class="form-label small text-muted" for="sampai">sampai</label>
							<input type="date" class="form-control" id="sampai" name="sampai" value="<?= e($filter['sampai']) ?>">
						</div>
						<div class="col-lg-2 col-md-4">
							<label class="form-label small text-muted" for="kategori">Kategori</label>
							<select class="form-select" id="kategori" name="kategori">
								<option value="">Semua</option>
<?php foreach (KATEGORI as $kunci => $kategori): ?>
								<option value="<?= e($kunci) ?>"<?= $filter['kategori'] === $kunci ? ' selected' : '' ?>><?= e($kategori['label']) ?></option>
<?php endforeach; ?>
							</select>
						</div>
						<div class="col-lg-2 col-md-4">
							<label class="form-label small text-muted" for="tingkat">Tingkat</label>
							<select class="form-select" id="tingkat" name="tingkat">
								<option value="">Semua</option>
<?php foreach (TINGKAT as $kunci => $label): ?>
								<option value="<?= e($kunci) ?>"<?= $filter['tingkat'] === $kunci ? ' selected' : '' ?>><?= e($label) ?></option>
<?php endforeach; ?>
							</select>
						</div>
						<div class="col-lg-2 col-md-4">
							<label class="form-label small text-muted" for="status">Status</label>
							<select class="form-select" id="status" name="status">
								<option value="">Semua</option>
<?php foreach (STATUS as $kunci => $label): ?>
								<option value="<?= e($kunci) ?>"<?= $filter['status'] === $kunci ? ' selected' : '' ?>><?= e($label) ?></option>
<?php endforeach; ?>
							</select>
						</div>
						<div class="col-lg-2 col-md-4 d-flex gap-2">
							<button type="submit" class="btn btn-primary flex-fill">Terapkan</button>
<?php if ($ada_filter): ?>
							<a class="btn btn-outline-secondary" href="<?= e(url('media/laporan.php')) ?>">Reset</a>
<?php endif; ?>
						</div>
					</form>
					<div class="small text-muted mt-2"><?= e(implode(' · ', $keterangan)) ?>. Periode dihitung dari tanggal kegiatan.</div>
				</div>
			</div>

<?php require __DIR__ . '/../komponen/kartu_statistik.php'; ?>

<?php if ($statistik['total'] === 0): ?>
			<div class="card"><div class="card-body text-center text-muted py-5">Tidak ada pengajuan pada periode dan filter ini.</div></div>
<?php else: ?>
			<div class="row g-3 mb-3">
				<div class="col-xl-7">
					<div class="card h-100 cetak-utuh">
						<div class="card-header"><h5 class="card-title mb-0">Rekap per Kategori</h5></div>
						<div class="table-responsive">
							<table class="table table-sm align-middle mb-0 tabel-rekap">
								<thead><tr><th>Kategori / subkategori</th><?= $kepala_status ?></tr></thead>
								<tbody>
<?php foreach ($tabel_kategori as $kategori): ?>
									<tr class="baris-kelompok"><th><?= e($kategori['label']) ?></th><?= sel_rekap($kategori['jumlah'], 'th') ?></tr>
<?php foreach ($kategori['baris'] as $sub => $angka): ?>
									<tr class="baris-anak"><td><?= e($sub) ?></td><?= sel_rekap($angka) ?></tr>
<?php endforeach; ?>
<?php endforeach; ?>
								</tbody>
								<tfoot><tr><th>Jumlah</th><?= sel_rekap($statistik, 'th') ?></tr></tfoot>
							</table>
						</div>
					</div>
				</div>
				<div class="col-xl-5">
					<div class="card h-100 cetak-utuh">
						<div class="card-header"><h5 class="card-title mb-0">Rekap per Tingkat</h5></div>
						<div class="table-responsive">
							<table class="table table-sm align-middle mb-0 tabel-rekap">
								<thead><tr><th>Tingkat</th><?= $kepala_status ?></tr></thead>
								<tbody>
<?php foreach ($tabel_tingkat as $label => $angka): ?>
									<tr><td><?= e($label) ?></td><?= sel_rekap($angka) ?></tr>
<?php endforeach; ?>
								</tbody>
								<tfoot><tr><th>Jumlah</th><?= sel_rekap($statistik, 'th') ?></tr></tfoot>
							</table>
						</div>
					</div>
				</div>
			</div>

			<div class="card mb-3 cetak-utuh">
				<div class="card-header">
					<h5 class="card-title mb-0">Rekap per Bulan Kegiatan</h5>
				</div>
				<div class="card-body pb-0">
					<div class="grafik-batang" role="img" aria-label="Grafik jumlah pengajuan per bulan kegiatan; angkanya ada pada tabel di bawahnya"
						data-grafik="<?= e(data_grafik('Pengajuan', $grafik_bulan)) ?>"></div>
				</div>
				<div class="table-responsive">
					<table class="table table-sm align-middle mb-0 tabel-rekap">
						<thead><tr><th>Bulan</th><?= $kepala_status ?></tr></thead>
						<tbody>
<?php foreach ($tabel_bulan as $bulan => $angka): ?>
							<tr><td class="text-nowrap"><?= e(format_bulan($bulan)) ?></td><?= sel_rekap($angka) ?></tr>
<?php endforeach; ?>
						</tbody>
						<tfoot><tr><th>Jumlah</th><?= sel_rekap($statistik, 'th') ?></tr></tfoot>
					</table>
				</div>
			</div>

			<div class="card">
				<div class="card-header"><h5 class="card-title mb-0">Daftar Prestasi (<?= count($daftar) ?>)</h5></div>
				<div class="table-responsive">
					<table class="table table-sm align-middle mb-0">
						<thead>
							<tr>
								<th class="text-end">No</th>
								<th>Tanggal kegiatan</th>
								<th>Prestasi</th>
								<th>Mahasiswa</th>
								<th>Kategori</th>
								<th>Tingkat</th>
								<th class="text-center">Status</th>
							</tr>
						</thead>
						<tbody>
<?php foreach ($daftar as $nomor => $baris): ?>
							<tr>
								<td class="text-end angka-tabel"><?= $nomor + 1 ?></td>
								<td class="text-nowrap"><?= e(format_tanggal($baris['tanggal_kegiatan'])) ?></td>
								<td>
									<a class="d-print-none" href="<?= e(url('media/detail_pengajuan.php?id=' . (int) $baris['id_pengajuan'])) ?>"><?= e($baris['judul']) ?></a>
									<span class="d-none d-print-inline"><?= e($baris['judul']) ?></span>
									<div class="small text-muted"><?= e($baris['capaian']) ?></div>
								</td>
								<td class="text-nowrap"><?= e($baris['nama_lengkap']) ?><div class="small text-muted"><?= e($baris['nomor_identitas'] ?? '-') ?></div></td>
								<td><?= e(KATEGORI[$baris['kategori']]['label'] ?? $baris['kategori']) ?><div class="small text-muted"><?= e($baris['subkategori']) ?></div></td>
								<td><?= e(TINGKAT[$baris['tingkat_kegiatan']] ?? $baris['tingkat_kegiatan']) ?></td>
								<td class="text-center"><?= badge_status($baris['status']) ?></td>
							</tr>
<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			</div>
<?php endif; ?>
<?php require __DIR__ . '/../komponen/kaki.php'; ?>
