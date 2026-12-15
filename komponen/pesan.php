<?php
/** Flash messages queued with set_flash(), rendered as dismissible alerts. */

declare(strict_types=1);

foreach (ambil_flash() as $flash):
    $jenis = in_array($flash['jenis'], ['success', 'danger', 'warning', 'info'], true) ? $flash['jenis'] : 'info';
?>
			<div class="alert alert-<?= $jenis ?> alert-dismissible fade show" role="alert">
				<?= e($flash['pesan']) ?>
				<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
			</div>
<?php endforeach; ?>
