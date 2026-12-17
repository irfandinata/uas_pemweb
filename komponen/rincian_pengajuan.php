<?php
/**
 * Read-only view of one submission: data, decision history and publication links.
 * Shared by mahasiswa/detail_pengajuan.php and media/detail_pengajuan.php.
 *
 * Expects: $data (pengajuan row), $riwayat (ambil_riwayat()), $publikasi (ambil_publikasi()),
 * optionally $pengusul (['nama' => …, 'nim' => …, 'surel' => …]) for the Tim Media view and
 * $ubah_publikasi (true: an "Ubah" button per link opening #dialog-ubah-tautan-<id_publikasi>).
 */

declare(strict_types=1);

$baris_data = [
    'Kategori'          => (KATEGORI[$data['kategori']]['label'] ?? $data['kategori']) . ' — ' . $data['subkategori'],
    'Nama kegiatan'     => $data['nama_kegiatan'],
    'Penyelenggara'     => $data['penyelenggara'],
    'Tanggal kegiatan'  => format_tanggal($data['tanggal_kegiatan']),
    'Lokasi'            => $data['lokasi'] ?? '-',
    'Tingkat kegiatan'  => TINGKAT[$data['tingkat_kegiatan']] ?? $data['tingkat_kegiatan'],
    'Capaian'           => $data['capaian'],
];
?>
			<div class="row g-3">
				<div class="col-xl-8">
					<div class="card h-100">
						<div class="card-header d-flex justify-content-between align-items-center">
							<h5 class="card-title mb-0">Data Prestasi</h5>
							<?= badge_status($data['status']) ?>
						</div>
						<div class="card-body">
							<h4 class="fw-bold mb-3"><?= e($data['judul']) ?></h4>
<?php if (isset($pengusul)): ?>
							<p class="mb-3">
								<span class="text-muted">Pengusul:</span>
								<strong><?= e($pengusul['nama']) ?></strong>
								<span class="text-muted">(<?= e($pengusul['nim'] ?? '-') ?> · <?= e($pengusul['surel']) ?>)</span>
							</p>
<?php endif; ?>
							<dl class="row mb-0">
<?php foreach ($baris_data as $label => $isi): ?>
								<dt class="col-sm-4 text-muted fw-normal"><?= e($label) ?></dt>
								<dd class="col-sm-8"><?= e($isi) ?></dd>
<?php endforeach; ?>
								<dt class="col-sm-4 text-muted fw-normal">Tautan bukti</dt>
								<dd class="col-sm-8">
<?php if ($data['tautan_bukti'] !== null): ?>
									<a href="<?= e($data['tautan_bukti']) ?>" target="_blank" rel="noopener noreferrer"><?= e($data['tautan_bukti']) ?></a>
<?php else: ?>
									-
<?php endif; ?>
								</dd>
								<dt class="col-sm-4 text-muted fw-normal">Deskripsi</dt>
								<dd class="col-sm-8 teks-panjang"><?= e($data['deskripsi']) ?></dd>
								<dt class="col-sm-4 text-muted fw-normal">Dikirim</dt>
								<dd class="col-sm-8"><?= e(format_tanggal($data['dibuat_pada'], true)) ?></dd>
								<dt class="col-sm-4 text-muted fw-normal">Terakhir diubah</dt>
								<dd class="col-sm-8 mb-0"><?= e(format_tanggal($data['diubah_pada'], true)) ?></dd>
							</dl>
						</div>
					</div>
				</div>

				<div class="col-xl-4 d-flex flex-column gap-3">
					<div class="card">
						<div class="card-header"><h5 class="card-title mb-0">Tautan Publikasi</h5></div>
						<div class="card-body">
<?php if ($publikasi === []): ?>
							<p class="text-muted mb-0">Belum dipublikasikan.</p>
<?php else: ?>
							<ul class="list-unstyled mb-0">
<?php foreach ($publikasi as $pub): ?>
								<li class="mb-3">
									<div class="d-flex align-items-center gap-2">
										<span class="badge bg-success-subtle text-success-emphasis"><?= e(MEDIA_PUBLIKASI[$pub['media_publikasi']] ?? $pub['media_publikasi']) ?></span>
										<span class="small text-muted"><?= e(format_tanggal($pub['diterbitkan_pada'], true)) ?></span>
<?php if (!empty($ubah_publikasi)): ?>
										<button type="button" class="btn btn-sm btn-link p-0 ms-auto text-decoration-none" data-bs-toggle="modal" data-bs-target="#dialog-ubah-tautan-<?= (int) $pub['id_publikasi'] ?>"
											aria-label="Ubah tautan <?= e(MEDIA_PUBLIKASI[$pub['media_publikasi']] ?? $pub['media_publikasi']) ?>">Ubah</button>
<?php endif; ?>
									</div>
									<div class="text-break"><a href="<?= e($pub['tautan_publikasi']) ?>" target="_blank" rel="noopener noreferrer"><?= e($pub['tautan_publikasi']) ?></a></div>
								</li>
<?php endforeach; ?>
							</ul>
<?php endif; ?>
						</div>
					</div>

					<div class="card flex-fill">
						<div class="card-header"><h5 class="card-title mb-0">Riwayat Keputusan</h5></div>
						<div class="card-body">
<?php if ($riwayat === []): ?>
							<p class="text-muted mb-0">Belum ada keputusan Tim Media.</p>
<?php else: ?>
							<ul class="list-unstyled mb-0 riwayat">
<?php foreach ($riwayat as $r): ?>
								<li class="mb-3">
									<?= badge_status($r['keputusan']) ?>
									<span class="small text-muted ms-1"><?= e(format_tanggal($r['diperiksa_pada'], true)) ?> · <?= e($r['pemeriksa']) ?></span>
<?php if ($r['catatan'] !== null && $r['catatan'] !== ''): ?>
									<div class="mt-1 teks-panjang"><?= e($r['catatan']) ?></div>
<?php endif; ?>
								</li>
<?php endforeach; ?>
							</ul>
<?php endif; ?>
						</div>
					</div>
				</div>
			</div>
