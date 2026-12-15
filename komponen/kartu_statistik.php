<?php
/**
 * Four statistic cards (Total, Terkirim, Tolak, Terbit).
 * Expects $statistik from hitung_status().
 */

declare(strict_types=1);

$kartu_statistik = [
    ['Total Pengajuan', $statistik['total'], 'primary', 'daftar'],
    ['Terkirim', $statistik['terkirim'], 'info', 'kirim'],
    ['Tolak', $statistik['tolak'], 'danger', 'tolak'],
    ['Terbit', $statistik['terbit'], 'success', 'terbit'],
];
?>
			<div class="row g-3 mb-3">
<?php foreach ($kartu_statistik as [$label, $jumlah, $warna, $nama_ikon]): ?>
				<div class="col-sm-6 col-xl-3">
					<div class="card kartu-statistik h-100">
						<div class="card-body d-flex align-items-center justify-content-between">
							<div>
								<div class="text-muted small"><?= e($label) ?></div>
								<div class="angka"><?= (int) $jumlah ?></div>
							</div>
							<span class="text-<?= $warna ?> opacity-75"><?= ikon($nama_ikon, 36) ?></span>
						</div>
					</div>
				</div>
<?php endforeach; ?>
			</div>
