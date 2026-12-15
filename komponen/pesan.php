<?php
/** Flash messages queued with set_flash(), rendered as dismissible alerts. */

declare(strict_types=1);

foreach (ambil_flash() as $flash):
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
