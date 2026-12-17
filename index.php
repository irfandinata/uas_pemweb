<?php
/**
 * Public landing page. Order: hero with a recap of published achievements, how RAMS works
 * (a three-step timeline), the achievement gallery (filter panel + list) and a sign-up band.
 * Only submissions with status terbit are shown, with the student's name but never the NIM or
 * e-mail.
 */

declare(strict_types=1);

require_once __DIR__ . '/konfigurasi/laporan.php';

$pengguna = pengguna_masuk();

// ---- Gallery filters (GET, all optional; unknown values are ignored) ----
$filter = [
    'q'           => mb_substr(kueri('q'), 0, 100),
    'kategori'    => kueri('kategori'),
    'tingkat'     => kueri('tingkat'),
    'subkategori' => kueri('subkategori'),
];
$semua_subkategori = array_merge(...array_map(static fn ($k) => $k['subkategori'], array_values(KATEGORI)));
if (!isset(KATEGORI[$filter['kategori']])) {
    $filter['kategori'] = '';
}
if (!isset(TINGKAT[$filter['tingkat']])) {
    $filter['tingkat'] = '';
}
if (!in_array($filter['subkategori'], $semua_subkategori, true)) {
    $filter['subkategori'] = '';
}
$ada_filter = implode('', $filter) !== '';

// ---- Gallery: published achievements, newest publication first, each with its first link ----
$sql = "SELECT p.id_pengajuan, p.judul, p.kategori, p.subkategori, p.capaian, p.tingkat_kegiatan,
               p.nama_kegiatan, u.nama_lengkap, pb.media_publikasi, pb.tautan_publikasi, pb.diterbitkan_pada
        FROM pengajuan p
        JOIN pengguna u ON u.id_pengguna = p.id_pengguna
        JOIN publikasi pb ON pb.id_publikasi = (
            SELECT p2.id_publikasi FROM publikasi p2
            WHERE p2.id_pengajuan = p.id_pengajuan
            ORDER BY p2.diterbitkan_pada, p2.id_publikasi LIMIT 1)
        WHERE p.status = 'terbit'";
$tipe  = '';
$param = [];
if ($filter['q'] !== '') {
    $pola  = '%' . addcslashes($filter['q'], '%_\\') . '%';
    $sql  .= ' AND (p.judul LIKE ? OR p.nama_kegiatan LIKE ? OR p.penyelenggara LIKE ? OR u.nama_lengkap LIKE ?)';
    $tipe .= 'ssss';
    array_push($param, $pola, $pola, $pola, $pola);
}
foreach (['kategori' => 'p.kategori', 'tingkat' => 'p.tingkat_kegiatan', 'subkategori' => 'p.subkategori'] as $kunci => $kolom) {
    if ($filter[$kunci] !== '') {
        $sql    .= " AND {$kolom} = ?";
        $tipe   .= 's';
        $param[] = $filter[$kunci];
    }
}
$sql .= ' ORDER BY pb.diterbitkan_pada DESC, p.id_pengajuan DESC LIMIT ' . ($ada_filter ? 30 : 8);
$galeri = ambil_semua($sql, $tipe, $param);

// ---- Counts of published achievements (hero recap and the numbers in the filter options) ----
$ringkasan = ambil_semua(
    "SELECT COUNT(*) AS total,
            COALESCE(SUM(kategori = 'akademik'), 0) AS akademik,
            COALESCE(SUM(kategori = 'nonakademik'), 0) AS nonakademik,
            COALESCE(SUM(tingkat_kegiatan IN ('nasional', 'internasional')), 0) AS luar_daerah,
            COUNT(DISTINCT id_pengguna) AS mahasiswa
     FROM pengajuan WHERE status = 'terbit'"
)[0];
$ringkasan = array_map('intval', $ringkasan);
$persen_akademik = $ringkasan['total'] > 0 ? round($ringkasan['akademik'] / $ringkasan['total'] * 100) : 0;

$jumlah_tingkat = array_fill_keys(array_keys(TINGKAT), 0);
foreach (ambil_semua("SELECT tingkat_kegiatan, COUNT(*) AS n FROM pengajuan WHERE status = 'terbit' GROUP BY tingkat_kegiatan") as $b) {
    $jumlah_tingkat[$b['tingkat_kegiatan']] = (int) $b['n'];
}
$jumlah_sub = [];
foreach (ambil_semua("SELECT subkategori, COUNT(*) AS n FROM pengajuan WHERE status = 'terbit' GROUP BY subkategori") as $b) {
    $jumlah_sub[$b['subkategori']] = (int) $b['n'];
}

/** "15" and "Jul 2026" for the date block of a gallery row. */
$tanggal_blok = static function (string $waktu): array {
    $t = new DateTimeImmutable($waktu);
    return [$t->format('j'), mb_substr(NAMA_BULAN[(int) $t->format('n')], 0, 3) . ' ' . $t->format('Y')];
};

// "Kirim Prestasi": the new-submission form for a signed-in student, otherwise the login.
$tujuan_kirim = match ($pengguna['peran'] ?? '') {
    'mahasiswa' => 'mahasiswa/tambah_pengajuan.php',
    'media'     => 'media/dasbor.php',
    default     => 'masuk.php',
};

$judul_halaman = 'Beranda';
$tata_letak    = 'publik';
require __DIR__ . '/komponen/kepala.php';
?>

			<!-- ---- Header ---- -->
			<header class="kepala-publik">
				<div class="container d-flex align-items-center gap-3">
					<a href="<?= e(url('index.php')) ?>" class="merek-publik" title="<?= e(NAMA_LENGKAP_APLIKASI) ?>">
						<?= logo_si(40) ?>
						<span>
							<span class="nama"><?= e(NAMA_APLIKASI) ?></span>
							<span class="sebutan d-none d-sm-block"><?= e(NAMA_LENGKAP_APLIKASI) ?></span>
						</span>
					</a>
					<nav class="tautan-publik d-none d-lg-flex ms-auto" aria-label="Bagian halaman">
						<a href="#cara-kerja">Cara Kerja</a>
						<a href="#galeri">Galeri</a>
					</nav>
					<div class="d-flex align-items-center gap-2 ms-auto ms-lg-3">
						<button type="button" class="btn btn-link p-1 tombol-tema" title="Ganti tema terang/gelap" aria-label="Ganti tema">
							<?= ikon('gelap', 20, 'ikon-ke-gelap') ?>
							<?= ikon('terang', 20, 'ikon-ke-terang') ?>
						</button>
<?php if ($pengguna): ?>
						<a href="<?= e(url(beranda_peran($pengguna['peran']))) ?>" class="btn btn-primary"><?= ikon('dasbor', 18) ?> <span class="ms-1">Dasbor</span></a>
<?php else: ?>
						<a href="<?= e(url('masuk.php')) ?>" class="btn btn-garis-terang">Masuk</a>
						<a href="<?= e(url('daftar.php')) ?>" class="btn btn-amber">Buat Akun</a>
<?php endif; ?>
					</div>
				</div>
			</header>

			<!-- ---- Hero: message on the left, recap of published achievements on the right ---- -->
			<section class="hero-publik">
				<div class="container">
					<div class="row align-items-center g-4 g-lg-5">
						<div class="col-lg-7">
							<div class="d-flex align-items-center gap-2 mb-3">
								<?= logo_undiksha(36) ?><?= logo_si(36) ?>
								<span class="small fw-semibold text-muted ms-1">Program Studi Sistem Informasi &middot; Undiksha</span>
							</div>
							<h1 class="judul-hero">Dari lomba sampai publikasi, prestasimu tercatat di satu tempat.</h1>
							<p class="lead mb-4">
								<?= e(NAMA_APLIKASI) ?> membantu mahasiswa mengirim bukti prestasi, membantu Tim Media memeriksanya,
								dan menyimpan tautan publikasinya supaya mudah ditemukan kembali.
							</p>
							<div class="d-flex flex-wrap gap-2">
								<a href="<?= e(url($tujuan_kirim)) ?>" class="btn btn-primary btn-lg"><?= ikon('kirim', 20) ?> <span class="ms-1">Kirim Prestasi</span></a>
								<a href="#galeri" class="btn btn-outline-secondary btn-lg">Jelajahi Galeri</a>
							</div>
						</div>
						<div class="col-lg-5">
							<aside class="panel-rekap" aria-label="Rekap prestasi terbit">
								<div class="judul-rekap">Rekap prestasi terbit</div>
								<div class="angka-rekap"><?= $ringkasan['total'] ?></div>
								<div class="bagi-kategori" role="img"
									aria-label="Akademik <?= $ringkasan['akademik'] ?>, nonakademik <?= $ringkasan['nonakademik'] ?>">
									<span style="width: <?= $persen_akademik ?>%"></span>
								</div>
								<div class="d-flex justify-content-between small mt-2">
									<span><i class="titik titik-akademik"></i>Akademik <?= $ringkasan['akademik'] ?></span>
									<span><i class="titik titik-nonakademik"></i>Nonakademik <?= $ringkasan['nonakademik'] ?></span>
								</div>
								<dl class="row g-0 mb-0 mt-3 pt-3 rincian-rekap">
									<div class="col-6">
										<dt>Mahasiswa</dt>
										<dd><?= $ringkasan['mahasiswa'] ?> orang</dd>
									</div>
									<div class="col-6">
										<dt>Nasional &amp; internasional</dt>
										<dd><?= $ringkasan['luar_daerah'] ?> prestasi</dd>
									</div>
								</dl>
							</aside>
						</div>
					</div>
				</div>
			</section>

			<!-- ---- How it works: three-step timeline ---- -->
			<section id="cara-kerja" class="bagian-publik">
				<div class="container">
					<h2 class="judul-bagian">Cara Kerja <?= e(NAMA_APLIKASI) ?></h2>
					<p class="text-muted mb-4">Tiga langkah, dan setiap langkah tersimpan sebagai riwayat pengajuan.</p>
					<ol class="garis-waktu list-unstyled mb-0">
<?php foreach ([
    ['kirim', 'Kamu mengirim', 'Isi formulir: nama kegiatan, penyelenggara, capaian, tingkat, dan tautan bukti seperti sertifikat atau berita.'],
    ['daftar', 'Tim Media memeriksa', 'Data dicek kelengkapan dan kebenarannya. Kalau ditolak, alasannya ditulis dan kamu bisa memperbaiki lalu mengirim ulang.'],
    ['terbit', 'Prestasi terbit', 'Prestasi diumumkan lewat media program studi, dan tautan publikasinya tampil di galeri halaman ini.'],
] as [$nama_ikon, $judul, $isi]): ?>
						<li>
							<span class="penanda-waktu"><?= ikon($nama_ikon, 22) ?></span>
							<h3 class="h6 fw-bold mb-1"><?= e($judul) ?></h3>
							<p class="small text-muted mb-0"><?= e($isi) ?></p>
						</li>
<?php endforeach; ?>
					</ol>
				</div>
			</section>

			<!-- ---- Gallery: filter panel (with counts per option) and the list of published achievements ---- -->
			<section id="galeri" class="bagian-publik bagian-selang">
				<div class="container">
					<h2 class="judul-bagian">Galeri Prestasi</h2>
					<p class="text-muted mb-4">Semua prestasi di sini sudah diperiksa Tim Media dan punya tautan publikasi resmi.</p>
					<div class="row g-4">
						<div class="col-lg-4 col-xl-3">
							<form method="get" action="<?= e(url('index.php')) ?>#galeri" class="card card-body panel-saring" role="search">
								<h3 class="h6 fw-bold mb-3">Saring prestasi</h3>
								<div class="mb-3">
									<label class="form-label small" for="q">Kata kunci</label>
									<input type="search" class="form-control" id="q" name="q" value="<?= e($filter['q']) ?>" maxlength="100" placeholder="Judul, kegiatan, nama…">
								</div>
								<div class="mb-3">
									<label class="form-label small" for="kategori">Kategori</label>
									<select class="form-select" id="kategori" name="kategori">
										<option value="">Semua kategori</option>
<?php foreach (KATEGORI as $kunci => $kategori): ?>
										<option value="<?= e($kunci) ?>"<?= $filter['kategori'] === $kunci ? ' selected' : '' ?>><?= e($kategori['label']) ?> (<?= $ringkasan[$kunci] ?>)</option>
<?php endforeach; ?>
									</select>
								</div>
								<div class="mb-3">
									<label class="form-label small" for="subkategori">Jenis prestasi</label>
									<select class="form-select" id="subkategori" name="subkategori">
										<option value="">Semua jenis</option>
<?php foreach (KATEGORI as $kategori): ?>
										<optgroup label="<?= e($kategori['label']) ?>">
<?php foreach ($kategori['subkategori'] as $sub): ?>
											<option value="<?= e($sub) ?>"<?= $filter['subkategori'] === $sub ? ' selected' : '' ?>><?= e($sub) ?> (<?= $jumlah_sub[$sub] ?? 0 ?>)</option>
<?php endforeach; ?>
										</optgroup>
<?php endforeach; ?>
									</select>
								</div>
								<div class="mb-3">
									<label class="form-label small" for="tingkat">Tingkat</label>
									<select class="form-select" id="tingkat" name="tingkat">
										<option value="">Semua tingkat</option>
<?php foreach (TINGKAT as $kunci => $label): ?>
										<option value="<?= e($kunci) ?>"<?= $filter['tingkat'] === $kunci ? ' selected' : '' ?>><?= e($label) ?> (<?= $jumlah_tingkat[$kunci] ?>)</option>
<?php endforeach; ?>
									</select>
								</div>
								<div class="d-flex gap-2">
									<button type="submit" class="btn btn-primary flex-grow-1">Terapkan</button>
<?php if ($ada_filter): ?>
									<a href="<?= e(url('index.php')) ?>#galeri" class="btn btn-outline-secondary">Reset</a>
<?php endif; ?>
								</div>
							</form>
						</div>
						<div class="col-lg-8 col-xl-9">
							<div class="card">
								<div class="card-header small text-muted">
									<?= $ada_filter
                                        ? count($galeri) . ' prestasi cocok dengan saringan.'
                                        : 'Menampilkan ' . count($galeri) . ' prestasi yang terakhir terbit.' ?>
								</div>
<?php if ($galeri === []): ?>
								<div class="card-body text-center text-muted py-5">
									<?= $ada_filter ? 'Tidak ada prestasi terbit yang cocok. Coba longgarkan saringannya.' : 'Belum ada prestasi yang terbit.' ?>
								</div>
<?php else: ?>
								<ul class="list-unstyled mb-0 daftar-galeri">
<?php foreach ($galeri as $p): ?>
<?php [$hari, $bulan] = $tanggal_blok($p['diterbitkan_pada']); ?>
									<li class="item-galeri">
										<div class="tanggal-galeri" title="Tanggal terbit">
											<span class="hari"><?= e($hari) ?></span>
											<span class="bulan"><?= e($bulan) ?></span>
										</div>
										<div class="isi-galeri">
											<div class="d-flex flex-wrap align-items-center gap-2 mb-1">
												<span class="badge label-kategori label-<?= e($p['kategori']) ?>"><?= e(KATEGORI[$p['kategori']]['label'] ?? $p['kategori']) ?></span>
												<span class="small text-muted"><?= e(TINGKAT[$p['tingkat_kegiatan']] ?? $p['tingkat_kegiatan']) ?></span>
											</div>
											<h3 class="h6 fw-bold mb-1"><?= e($p['judul']) ?></h3>
											<p class="small mb-1"><span class="fw-semibold"><?= e($p['capaian']) ?></span> &middot; <?= e($p['subkategori']) ?> &middot; <?= e($p['nama_kegiatan']) ?></p>
											<p class="small text-muted mb-0">oleh <?= e($p['nama_lengkap']) ?></p>
										</div>
										<a href="<?= e($p['tautan_publikasi']) ?>" class="btn btn-sm btn-outline-primary tombol-galeri" target="_blank" rel="noopener noreferrer">
											<?= e(MEDIA_PUBLIKASI[$p['media_publikasi']] ?? 'Publikasi') ?> &#8599;<span class="visually-hidden"> (buka tab baru)</span>
										</a>
									</li>
<?php endforeach; ?>
								</ul>
<?php endif; ?>
							</div>
						</div>
					</div>
				</div>
			</section>

			<!-- ---- Sign-up band ---- -->
			<section class="ajakan-publik">
				<div class="container d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
					<div>
						<h2 class="h4 fw-bold mb-1">Punya prestasi yang belum tercatat?</h2>
						<p class="mb-0">Buat akun dengan NIM dan email @<?= e(DOMAIN_SUREL_MAHASISWA) ?>, lalu kirim dari dasbor.</p>
					</div>
<?php if ($pengguna): ?>
					<a href="<?= e(url(beranda_peran($pengguna['peran']))) ?>" class="btn btn-amber btn-lg">Buka Dasbor</a>
<?php else: ?>
					<div class="d-flex gap-2">
						<a href="<?= e(url('daftar.php')) ?>" class="btn btn-amber btn-lg">Buat Akun</a>
						<a href="<?= e(url('masuk.php')) ?>" class="btn btn-garis-terang btn-lg">Masuk</a>
					</div>
<?php endif; ?>
				</div>
			</section>
<?php require __DIR__ . '/komponen/kaki.php'; ?>
