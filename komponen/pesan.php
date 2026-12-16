<?php
/**
 * Flash messages queued with set_flash(), rendered as dismissible alerts. A page may pass
 * $daftar_flash (from ambil_flash()) to render them somewhere else, e.g. inside a dialog.
 */

declare(strict_types=1);

foreach ($daftar_flash ?? ambil_flash() as $flash):
    $jenis = in_array($flash['jenis'], ['success', 'danger', 'warning', 'info'], true) ? $flash['jenis'] : 'info';
?>
			<div class="alert alert-<?= $jenis ?> alert-dismissible fade show" role="alert">
<?php if (is_array($flash['pesan'])): ?>
				<ul class="mb-0 ps-3">
<?php foreach ($flash['pesan'] as $baris): ?>
					<li><?= e($baris) ?></li>
<?php endforeach; ?>
				</ul>
<?php else: ?>
				<?= e($flash['pesan']) ?>

<?php endif; ?>
				<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
			</div>
<?php endforeach; ?>
