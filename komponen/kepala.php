<?php
/**
 * Page head and opening layout. Include first, before komponen/navigasi.php.
 *
 * Variables a page may set before including:
 *   $judul_halaman  string  Title shown in the browser tab.
 *   $tata_letak     string  'aplikasi' (default, dashboard grid) or 'auth' (sign-in / sign-up).
 *   $css_tambahan   array   Extra vendor styles: 'datatables', 'sweetalert2'.
 */

declare(strict_types=1);

require_once __DIR__ . '/../konfigurasi/aplikasi.php';
require_once __DIR__ . '/ikon.php';

$judul_halaman = $judul_halaman ?? NAMA_APLIKASI;
$tata_letak    = ($tata_letak ?? 'aplikasi') === 'auth' ? 'auth' : 'aplikasi';
$css_tambahan  = $css_tambahan ?? [];

const CSS_VENDOR = [
    'datatables'  => 'vendor/bvite/css/dataTables.min.css',
    'sweetalert2' => 'vendor/bvite/css/sweetalert2.min.css',
];

$kelas_body = 'layout-border svgstroke-a layout-default rightbar-hide' . ($tata_letak === 'auth' ? ' auth' : '');
?>
<!doctype html>
<html lang="id">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="description" content="<?= e(NAMA_LENGKAP_APLIKASI) ?>">
	<title><?= e($judul_halaman) ?> · <?= e(NAMA_APLIKASI) ?></title>

	<link rel="icon" type="image/png" href="<?= e(aset('gambar/logo-si.png')) ?>">

	<!-- Apply the saved light/dark theme before first paint -->
	<script nonce="<?= e(csp_nonce()) ?>">document.documentElement.setAttribute('data-bs-theme', localStorage.getItem('rams-tema') === 'dark' ? 'dark' : 'light');</script>

	<link rel="stylesheet" href="<?= e(aset('css/huruf.css')) ?>">
	<link rel="stylesheet" href="<?= e(aset('vendor/bvite/css/style.min.css')) ?>">
<?php foreach ($css_tambahan as $nama): ?>
<?php if (isset(CSS_VENDOR[$nama])): ?>
	<link rel="stylesheet" href="<?= e(aset(CSS_VENDOR[$nama])) ?>">
<?php endif; ?>
<?php endforeach; ?>
	<link rel="stylesheet" href="<?= e(aset('css/gaya.css')) ?>">
</head>

<body data-bvite="theme-CeruleanBlue" class="<?= e($kelas_body) ?>">

	<main class="container-fluid px-0">
<?php if ($tata_letak === 'auth'): ?>

		<!-- start: project logo -->
		<div class="px-xl-5 px-4 auth-header" data-bs-theme="none">
			<a href="<?= e(url('index.php')) ?>" class="brand-icon text-decoration-none d-flex align-items-center" title="<?= e(NAMA_LENGKAP_APLIKASI) ?>">
				<?= logo_si(32) ?>
				<span class="fw-bold ps-2 fs-5 text-gradient"><?= e(NAMA_APLIKASI) ?></span>
			</a>
			<!-- University logo here only while the illustration panel is hidden (below lg) -->
			<div class="ms-auto d-flex d-lg-none"><?= logo_undiksha(36) ?></div>
		</div>

		<!-- start: illustration -->
		<aside class="px-xl-5 px-4 auth-aside">
			<div class="ilustrasi-auth">
				<div class="institusi-auth">
					<div class="d-flex gap-2"><?= logo_undiksha(64) ?><?= logo_si(64) ?></div>
					<div class="small lh-sm">
						<div class="fw-semibold">Program Studi Sistem Informasi</div>
						<div class="text-muted">Universitas Pendidikan Ganesha</div>
					</div>
				</div>
				<h2 class="fw-bold mt-4 mb-2">Setiap prestasi layak dikenali.</h2>
				<p class="text-muted mb-4">Kirim prestasi akademik dan nonakademik Anda. Tim Media memeriksa dan
					memublikasikannya melalui media resmi Program Studi Sistem Informasi.</p>
				<ol class="langkah-auth list-unstyled mb-0">
					<li><span><?= ikon('kirim', 20) ?></span><div><strong>Kirim</strong><small>Isi data prestasi dan tautan bukti.</small></div></li>
					<li><span><?= ikon('daftar', 20) ?></span><div><strong>Diperiksa</strong><small>Tim Media memeriksa kelengkapan data.</small></div></li>
					<li><span><?= ikon('terbit', 20) ?></span><div><strong>Terbit</strong><small>Prestasi dipublikasikan beserta tautannya.</small></div></li>
				</ol>
			</div>
		</aside>

		<!-- start: page body area -->
		<div class="px-xl-5 px-4 auth-body">
		<div class="isi-auth">
<?php require __DIR__ . '/pesan.php'; ?>
<?php endif; ?>
