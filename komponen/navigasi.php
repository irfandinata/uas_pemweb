<?php
/**
 * Brand strip, header, role-based sidebar and page header. Opens the page body.
 * Include after komponen/kepala.php on every page that uses the dashboard layout.
 *
 * Variables a page may set before including:
 *   $menu_aktif     string  Key of the active menu item (see $daftar_menu below).
 *   $remah          array   Breadcrumb: [['Label', 'path.php'], ['Current page', null]].
 *   $aksi_header    string  Optional trusted HTML shown on the right of the page header.
 */

declare(strict_types=1);

$pengguna_aktif = pengguna_masuk() ?? ['nama' => 'Tamu', 'surel' => '', 'peran' => ''];
$menu_aktif     = $menu_aktif ?? '';
$remah          = $remah ?? [];
$aksi_header    = $aksi_header ?? '';

$daftar_menu = $pengguna_aktif['peran'] === 'media'
    ? [
        'dasbor'    => ['Dasbor', 'media/dasbor.php', 'dasbor'],
        'pengajuan' => ['Daftar Pengajuan', 'media/pengajuan.php', 'daftar'],
        'publikasi' => ['Publikasi', 'media/publikasi.php', 'publikasi'],
        'pengguna'  => ['Pengguna', 'media/pengguna.php', 'pengguna'],
        'laporan'   => ['Rekapitulasi', 'media/laporan.php', 'laporan'],
    ]
    : [
        'dasbor'    => ['Dasbor', 'mahasiswa/dasbor.php', 'dasbor'],
        'tambah'    => ['Pengajuan Baru', 'mahasiswa/tambah_pengajuan.php', 'tambah'],
        'pengajuan' => ['Pengajuan Saya', 'mahasiswa/pengajuan.php', 'daftar'],
        'profil'    => ['Profil', 'mahasiswa/profil.php', 'profil'],
    ];

$label_peran = ['media' => 'Tim Media', 'mahasiswa' => 'Mahasiswa'][$pengguna_aktif['peran']] ?? '';

// Initials for the avatar, e.g. "Andi Pratama" -> "AP".
$inisial = '';
foreach (array_slice(preg_split('/\s+/', trim($pengguna_aktif['nama'])) ?: [], 0, 2) as $kata) {
    $inisial .= mb_strtoupper(mb_substr($kata, 0, 1));
}
?>

		<!-- start: brand strip -->
		<div class="px-md-4 px-2 pt-2 pb-2 brand" data-bs-theme="none">
			<div>
				<div class="d-flex align-items-center pt-1">
					<button class="btn d-inline-flex d-xl-none border-0 p-0 pe-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#offcanvas_Navbar" aria-label="Buka menu">
						<?= ikon('menu', 26) ?>
					</button>
					<a href="<?= e(url('index.php')) ?>" class="brand-icon text-decoration-none d-flex align-items-center" title="<?= e(NAMA_LENGKAP_APLIKASI) ?>">
						<?= logo_rams(28) ?>
						<span class="fw-bold ps-2 fs-5 d-none d-xl-inline-flex text-gradient"><?= e(NAMA_APLIKASI) ?></span>
					</a>
				</div>
			</div>
		</div>

		<!-- start: page header -->
		<header class="px-md-4 px-2" data-bs-theme="none">
			<div class="d-flex justify-content-between align-items-center py-2 w-100">
				<span class="text-muted small d-none d-md-inline">Sistem Pengelolaan Rekognisi dan Prestasi</span>
				<ul class="header-menu flex-grow-1">
					<!-- light / dark theme -->
					<li class="nav-item px-md-1">
						<button type="button" class="btn btn-link gray-6 p-0 tombol-tema" title="Ganti tema terang/gelap" aria-label="Ganti tema">
							<?= ikon('gelap', 20, 'ikon-ke-gelap') ?>
							<?= ikon('terang', 20, 'ikon-ke-terang') ?>
						</button>
					</li>
					<li class="nav-item py-2 py-md-1 col-auto">
						<div class="vr d-none d-sm-flex h-100 mx-sm-2"></div>
					</li>
					<!-- user -->
					<li class="nav-item user ms-3">
						<a class="dropdown-toggle gray-6 d-flex text-decoration-none align-items-center lh-sm p-0" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false" title="Akun">
							<span class="avatar rounded-circle avatar-inisial"><?= e($inisial) ?></span>
							<span class="ms-2 fs-6 d-none d-sm-inline-flex"><?= e($pengguna_aktif['nama']) ?></span>
						</a>
						<div class="dropdown-menu dropdown-menu-end shadow p-2 p-xl-3 rounded-4">
							<div class="bg-body p-3 rounded-3">
								<h4 class="mb-1 title-font text-gradient"><?= e($pengguna_aktif['nama']) ?></h4>
								<p class="small text-muted mb-1"><?= e($pengguna_aktif['surel']) ?></p>
								<span class="badge bg-primary-subtle text-primary-emphasis"><?= e($label_peran) ?></span>
							</div>
<?php if ($pengguna_aktif['peran'] === 'mahasiswa'): ?>
							<ul class="list-unstyled mt-3 mb-0">
								<li><a class="dropdown-item rounded-pill" href="<?= e(url('mahasiswa/profil.php')) ?>">Profil Saya</a></li>
							</ul>
<?php endif; ?>
							<button type="button" class="btn py-2 btn-primary w-100 rounded-pill mt-3"
								data-bs-toggle="modal" data-bs-target="#dialog-keluar">Keluar</button>
						</div>
					</li>
				</ul>
			</div>
		</header>

		<!-- start: sidebar menu -->
		<aside class="ps-4 pe-3 py-3 sidebar" data-bs-theme="none">
			<nav class="navbar navbar-expand-xl py-0">
				<div class="offcanvas offcanvas-start" data-bs-scroll="true" tabindex="-1" id="offcanvas_Navbar">
					<div class="offcanvas-header">
						<div class="d-flex align-items-center">
							<?= logo_rams(26) ?>
							<span class="fs-5 ms-2"><?= e(NAMA_APLIKASI) ?></span>
						</div>
						<button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Tutup"></button>
					</div>
					<div class="offcanvas-body flex-column custom_scroll ps-4 ps-xl-0">
						<h6 class="fl-title title-font ps-2 small text-uppercase text-muted" style="--text-color: var(--theme-color1)"><?= e($label_peran ?: 'Menu') ?></h6>
						<ul class="list-unstyled mb-4 menu-list">
<?php foreach ($daftar_menu as $kunci => [$label, $jalur, $nama_ikon]): ?>
							<li>
								<a href="<?= e(url($jalur)) ?>" class="<?= $kunci === $menu_aktif ? 'active' : '' ?>"<?= $kunci === $menu_aktif ? ' aria-current="page"' : '' ?>>
									<?= ikon($nama_ikon) ?>
									<span class="mx-2"><?= e($label) ?></span>
								</a>
							</li>
<?php endforeach; ?>
						</ul>
						<ul class="list-unstyled mb-4 menu-list">
							<li>
								<button type="button" class="menu-tombol" data-bs-toggle="modal" data-bs-target="#dialog-keluar">
									<?= ikon('keluar') ?>
									<span class="mx-2">Keluar</span>
								</button>
							</li>
						</ul>
					</div>
				</div>
			</nav>
		</aside>

		<!-- Logout confirmation: both Keluar buttons open it; logout itself is a POST with CSRF. -->
		<div class="modal fade" id="dialog-keluar" tabindex="-1" aria-labelledby="judul-dialog-keluar" aria-hidden="true">
			<div class="modal-dialog modal-dialog-centered modal-sm">
				<form class="modal-content" method="post" action="<?= e(url('keluar.php')) ?>">
					<?= csrf_field() ?>
					<div class="modal-header">
						<h5 class="modal-title" id="judul-dialog-keluar">Keluar dari <?= e(NAMA_APLIKASI) ?>?</h5>
						<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
					</div>
					<div class="modal-body">
						<p class="mb-0">Sesi Anda akan diakhiri. Untuk kembali, Anda perlu masuk lagi dengan surel dan kata sandi.</p>
					</div>
					<div class="modal-footer">
						<button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
						<button type="submit" class="btn btn-danger">Keluar</button>
					</div>
				</form>
			</div>
		</div>

		<!-- start: page header area -->
		<div class="px-md-4 px-2 py-2 page-header" data-bs-theme="none">
			<div class="d-flex align-items-center">
				<button class="btn d-none d-xl-inline-flex me-3 px-0 sidebar-toggle" type="button" title="Sembunyikan/tampilkan menu" aria-label="Sembunyikan/tampilkan menu">
					<?= ikon('sidebar', 24) ?>
				</button>
				<ol class="breadcrumb mb-0 bg-transparent">
					<li class="breadcrumb-item"><a href="<?= e(url('index.php')) ?>" title="Beranda"><?= e(NAMA_APLIKASI) ?></a></li>
<?php foreach ($remah as [$label, $jalur]): ?>
<?php if ($jalur === null): ?>
					<li class="breadcrumb-item active" aria-current="page"><?= e($label) ?></li>
<?php else: ?>
					<li class="breadcrumb-item"><a href="<?= e(url($jalur)) ?>"><?= e($label) ?></a></li>
<?php endif; ?>
<?php endforeach; ?>
				</ol>
			</div>
			<div class="d-flex align-items-center gap-2"><?= $aksi_header ?></div>
		</div>

		<!-- start: page body area -->
		<div class="ps-md-4 pe-md-3 px-2 py-3 page-body">
<?php require __DIR__ . '/pesan.php'; ?>
