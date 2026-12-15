<?php
/**
 * Publication form posting to aksi/simpan_publikasi.php, used on media/detail_pengajuan.php.
 *
 * Expects:
 *   $id      int     Submission id.
 *   $lama    array   Old input after a failed submit.
 *   $terbit  bool    true: first link (publishes the submission); false: additional link.
 */

declare(strict_types=1);

$awalan_id = $terbit ? 'terbit' : 'tambah';
?>
							<form method="post" action="<?= e(url('aksi/simpan_publikasi.php')) ?>" novalidate
<?php if ($terbit): ?>
								data-konfirmasi="Terbitkan pengajuan ini? Status akan berubah menjadi Terbit dan mahasiswa tidak dapat mengubahnya lagi."
<?php endif; ?>
								>
								<?= csrf_field() ?>
								<input type="hidden" name="id_pengajuan" value="<?= (int) $id ?>">
								<div class="row g-2">
									<div class="col-md-5">
										<label class="form-label" for="<?= $awalan_id ?>_media">Media <span class="text-danger">*</span></label>
										<select class="form-select" id="<?= $awalan_id ?>_media" name="media_publikasi" required>
<?php foreach (MEDIA_PUBLIKASI as $kunci => $label): ?>
											<option value="<?= e($kunci) ?>"<?= ($lama['media_publikasi'] ?? '') === $kunci ? ' selected' : '' ?>><?= e($label) ?></option>
<?php endforeach; ?>
										</select>
									</div>
									<div class="col-md-7">
										<label class="form-label" for="<?= $awalan_id ?>_waktu">Tanggal publikasi <span class="text-danger">*</span></label>
										<input type="datetime-local" class="form-control" id="<?= $awalan_id ?>_waktu" name="diterbitkan_pada" required
											max="<?= date('Y-m-d\TH:i') ?>" value="<?= e($lama['diterbitkan_pada'] ?? date('Y-m-d\TH:i')) ?>">
									</div>
									<div class="col-12">
										<label class="form-label" for="<?= $awalan_id ?>_tautan">URL publikasi <span class="text-danger">*</span></label>
										<input type="url" class="form-control" id="<?= $awalan_id ?>_tautan" name="tautan_publikasi" maxlength="500" required
											placeholder="https://www.instagram.com/p/…" value="<?= e($lama['tautan_publikasi'] ?? '') ?>">
									</div>
<?php if ($terbit): ?>
									<div class="col-12">
										<label class="form-label" for="terbit_catatan">Catatan <span class="text-muted small">(opsional)</span></label>
										<textarea class="form-control" id="terbit_catatan" name="catatan_terbit" rows="2" maxlength="2000"><?= e($lama['catatan_terbit'] ?? '') ?></textarea>
									</div>
<?php endif; ?>
									<div class="col-12">
										<button type="submit" class="btn <?= $terbit ? 'btn-success' : 'btn-outline-success' ?>">
											<?= $terbit ? 'Terbitkan' : 'Tambah Tautan' ?>
										</button>
									</div>
								</div>
							</form>
