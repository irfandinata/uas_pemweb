<?php
/**
 * Submission form, shared by mahasiswa/tambah_pengajuan.php and mahasiswa/ubah_pengajuan.php.
 *
 * Expects:
 *   $nilai          array        Field values (old input or the stored submission).
 *   $aksi_form      string       Handler path, e.g. 'aksi/simpan_pengajuan.php'.
 *   $id_pengajuan   int|null     Submission id when editing.
 *   $label_tombol   string       Submit button text.
 *   $batal          string       Path of the cancel link.
 *
 * Subcategories are rendered for every category (optgroups) so the form works without
 * JavaScript; aset/js/skrip.js narrows them to the chosen category.
 */

declare(strict_types=1);

$v = static fn (string $kolom): string => (string) ($nilai[$kolom] ?? '');
$pilihan_sub = [];
foreach (KATEGORI as $kunci => $kategori) {
    $pilihan_sub[$kunci] = $kategori['subkategori'];
}
?>
			<form method="post" action="<?= e(url($aksi_form)) ?>" class="card" novalidate>
				<?= csrf_field() ?>
<?php if ($id_pengajuan !== null): ?>
				<input type="hidden" name="id_pengajuan" value="<?= (int) $id_pengajuan ?>">
<?php endif; ?>
				<div class="card-body">
					<div class="row g-3">
						<div class="col-12">
							<label class="form-label" for="judul">Judul prestasi <span class="text-danger">*</span></label>
							<input type="text" class="form-control" id="judul" name="judul" maxlength="255" required
								value="<?= e($v('judul')) ?>" placeholder="Contoh: Juara II Lomba Pemrograman Web">
						</div>

						<div class="col-md-6">
							<label class="form-label" for="kategori">Kategori <span class="text-danger">*</span></label>
							<select class="form-select" id="kategori" name="kategori" required>
								<option value="">Pilih kategori</option>
<?php foreach (KATEGORI as $kunci => $kategori): ?>
								<option value="<?= e($kunci) ?>"<?= $v('kategori') === $kunci ? ' selected' : '' ?>><?= e($kategori['label']) ?></option>
<?php endforeach; ?>
							</select>
						</div>
						<div class="col-md-6">
							<label class="form-label" for="subkategori">Subkategori <span class="text-danger">*</span></label>
							<select class="form-select" id="subkategori" name="subkategori" required
								data-kategori="#kategori" data-pilihan="<?= e(json_encode($pilihan_sub, JSON_UNESCAPED_UNICODE)) ?>">
								<option value="">Pilih subkategori</option>
<?php foreach (KATEGORI as $kunci => $kategori): ?>
								<optgroup label="<?= e($kategori['label']) ?>">
<?php foreach ($kategori['subkategori'] as $sub): ?>
									<option value="<?= e($sub) ?>"<?= $v('kategori') === $kunci && $v('subkategori') === $sub ? ' selected' : '' ?>><?= e($sub) ?></option>
<?php endforeach; ?>
								</optgroup>
<?php endforeach; ?>
							</select>
						</div>

						<div class="col-md-6">
							<label class="form-label" for="nama_kegiatan">Nama kegiatan <span class="text-danger">*</span></label>
							<input type="text" class="form-control" id="nama_kegiatan" name="nama_kegiatan" maxlength="255" required
								value="<?= e($v('nama_kegiatan')) ?>">
						</div>
						<div class="col-md-6">
							<label class="form-label" for="penyelenggara">Penyelenggara <span class="text-danger">*</span></label>
							<input type="text" class="form-control" id="penyelenggara" name="penyelenggara" maxlength="150" required
								value="<?= e($v('penyelenggara')) ?>">
						</div>

						<div class="col-md-4">
							<label class="form-label" for="tanggal_kegiatan">Tanggal kegiatan <span class="text-danger">*</span></label>
							<input type="date" class="form-control" id="tanggal_kegiatan" name="tanggal_kegiatan" required
								max="<?= date('Y-m-d') ?>" value="<?= e($v('tanggal_kegiatan')) ?>">
						</div>
						<div class="col-md-4">
							<label class="form-label" for="tingkat_kegiatan">Tingkat kegiatan <span class="text-danger">*</span></label>
							<select class="form-select" id="tingkat_kegiatan" name="tingkat_kegiatan" required>
								<option value="">Pilih tingkat</option>
<?php foreach (TINGKAT as $kunci => $label): ?>
								<option value="<?= e($kunci) ?>"<?= $v('tingkat_kegiatan') === $kunci ? ' selected' : '' ?>><?= e($label) ?></option>
<?php endforeach; ?>
							</select>
						</div>
						<div class="col-md-4">
							<label class="form-label" for="lokasi">Lokasi <span class="text-muted small">(opsional)</span></label>
							<input type="text" class="form-control" id="lokasi" name="lokasi" maxlength="150"
								value="<?= e($v('lokasi')) ?>">
						</div>

						<div class="col-md-6">
							<label class="form-label" for="capaian">Capaian <span class="text-danger">*</span></label>
							<input type="text" class="form-control" id="capaian" name="capaian" maxlength="150" required
								value="<?= e($v('capaian')) ?>" placeholder="Contoh: Juara I, Finalis, Medali Perunggu">
						</div>
						<div class="col-md-6">
							<label class="form-label" for="tautan_bukti">Tautan bukti pendukung <span class="text-muted small">(opsional)</span></label>
							<input type="url" class="form-control" id="tautan_bukti" name="tautan_bukti" maxlength="500"
								value="<?= e($v('tautan_bukti')) ?>" placeholder="https://…">
							<div class="form-text">Tautan sertifikat atau dokumentasi (misalnya Google Drive). Tidak ada unggah berkas.</div>
						</div>

						<div class="col-12">
							<label class="form-label" for="deskripsi">Deskripsi / keterangan <span class="text-danger">*</span></label>
							<textarea class="form-control" id="deskripsi" name="deskripsi" rows="5" maxlength="5000" required><?= e($v('deskripsi')) ?></textarea>
						</div>
					</div>
				</div>
				<div class="card-footer d-flex justify-content-end gap-2">
					<a class="btn btn-outline-secondary" href="<?= e(url($batal)) ?>">Batal</a>
					<button type="submit" class="btn btn-primary"><?= e($label_tombol) ?></button>
				</div>
			</form>
