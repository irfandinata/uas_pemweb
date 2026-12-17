<?php
/**
 * Page head and opening layout. Include first, before komponen/navigasi.php.
 *
 * Variables a page may set before including:
 *   $judul_halaman  string  Title shown in the browser tab.
 *   $tata_letak     string  'aplikasi' (default, dashboard grid), 'auth' (sign-in / sign-up) or
 *                           'publik' (the public landing page; the page renders its own header).
 *   $css_tambahan   array   Extra vendor styles: 'datatables', 'sweetalert2'.
 */

declare(strict_types=1);

require_once __DIR__ . '/../konfigurasi/aplikasi.php';
require_once __DIR__ . '/ikon.php';

$judul_halaman = $judul_halaman ?? NAMA_APLIKASI;
$tata_letak    = in_array($tata_letak ?? '', ['auth', 'publik'], true) ? $tata_letak : 'aplikasi';
$css_tambahan  = $css_tambahan ?? [];

const CSS_VENDOR = [
    'datatables'  => 'vendor/bvite/css/dataTables.min.css',
    'sweetalert2' => 'vendor/bvite/css/sweetalert2.min.css',
];

$kelas_body = $tata_letak === 'publik'
    ? 'publik'
    : 'layout-border svgstroke-a layout-default rightbar-hide' . ($tata_letak === 'auth' ? ' auth' : '');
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

	<main class="container-fluid px-0<?= ['auth' => ' halaman-masuk', 'publik' => ' halaman-publik'][$tata_letak] ?? '' ?>">
<?php if ($tata_letak === 'publik'): ?>
		<div class="isi-publik">
<?php endif; ?>
<?php if ($tata_letak === 'auth'): ?>

		<div class="kartu-masuk">

			<!-- Left: university logo and how RAMS works (lg and up) -->
			<aside class="panel-masuk">
				<?= logo_undiksha(104) ?>
				<h2 class="fw-bold mt-4 mb-2">Setiap prestasi layak dikenali.</h2>
				<p class="mb-4">Kirim prestasi akademik dan nonakademik Anda. Tim Media memeriksa dan
					memublikasikannya melalui media resmi Program Studi Sistem Informasi.</p>
				<ol class="langkah-auth list-unstyled mb-4">
					<li><span><?= ikon('kirim', 20) ?></span><div><strong>Kirim</strong><small>Isi data prestasi dan tautan bukti.</small></div></li>
					<li><span><?= ikon('daftar', 20) ?></span><div><strong>Diperiksa</strong><small>Tim Media memeriksa kelengkapan data.</small></div></li>
					<li><span><?= ikon('terbit', 20) ?></span><div><strong>Terbit</strong><small>Prestasi dipublikasikan beserta tautannya.</small></div></li>
				</ol>
				<div class="small opacity-75">Program Studi Sistem Informasi &middot; Universitas Pendidikan Ganesha</div>
			</aside>

			<!-- Right: brand and the page's form -->
			<div class="isi-masuk">
				<a href="<?= e(url('index.php')) ?>" class="merek-masuk" title="<?= e(NAMA_LENGKAP_APLIKASI) ?>">
					<span class="d-flex align-items-center gap-3">
						<span class="d-lg-none"><?= logo_undiksha(64) ?></span><?= logo_si(72) ?>
					</span>
					<span class="fw-bold fs-5 text-gradient"><?= e(NAMA_APLIKASI) ?></span>
				</a>
<?php require __DIR__ . '/pesan.php'; ?>
<?php endif; ?>
