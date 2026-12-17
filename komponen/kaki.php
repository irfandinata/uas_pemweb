<?php
/**
 * Closes the page body, renders the footer and loads scripts.
 *
 * Variables a page may set before including:
 *   $js_tambahan    array   Extra vendor scripts: 'datatables', 'sweetalert2'.
 *   $skrip_halaman  string  Trusted inline JavaScript for this page (without <script> tags).
 */

declare(strict_types=1);

$js_tambahan   = $js_tambahan ?? [];
$skrip_halaman = $skrip_halaman ?? '';

const JS_VENDOR = [
    'datatables'  => 'vendor/bvite/bundles/dataTables.bundle.js',
    'sweetalert2' => 'vendor/bvite/bundles/sweetalert2.bundle.js',
];
?>
<?php if (($tata_letak ?? 'aplikasi') === 'auth'): ?>
		</div><!-- .isi-auth -->
<?php endif; ?>
		</div>

		<!-- start: page footer -->
		<footer class="<?= ($tata_letak ?? 'aplikasi') === 'auth' ? 'px-xl-5 px-4' : 'px-md-4 px-2' ?>">
<?php if (($tata_letak ?? 'aplikasi') === 'auth'): ?>
			<p class="mb-0 text-muted">&copy; <?= date('Y') ?> <?= e(NAMA_APLIKASI) ?> &middot; Program Studi Sistem Informasi</p>
<?php else: ?>
			<p class="mb-0 text-muted d-flex align-items-center gap-2">
				<span class="d-none d-md-inline-flex gap-1"><?= logo_institusi(22) ?></span>
				<span>&copy; <?= date('Y') ?> <?= e(NAMA_APLIKASI) ?> &middot; Program Studi Sistem Informasi<span class="d-none d-md-inline">, Universitas Pendidikan Ganesha</span></span>
			</p>
<?php endif; ?>
		</footer>

	</main>

	<!-- Bootstrap, jQuery, ApexCharts (template bundle) -->
	<script src="<?= e(aset('vendor/bvite/bundles/libscripts.bundle.js')) ?>"></script>
<?php foreach ($js_tambahan as $nama): ?>
<?php if (isset(JS_VENDOR[$nama])): ?>
	<script src="<?= e(aset(JS_VENDOR[$nama])) ?>"></script>
<?php endif; ?>
<?php endforeach; ?>
	<script src="<?= e(aset('js/skrip.js')) ?>"></script>
<?php if ($skrip_halaman !== ''): ?>
	<script nonce="<?= e(csp_nonce()) ?>">
<?= $skrip_halaman ?>

	</script>
<?php endif; ?>
</body>
</html>
