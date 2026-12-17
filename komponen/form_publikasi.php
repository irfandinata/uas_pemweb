<?php
/**
 * Publication fields for aksi/simpan_publikasi.php and aksi/ubah_publikasi.php, used on
 * media/detail_pengajuan.php. The caller renders the <form> (with csrf_field() and the ids) and
 * the submit button.
 *
 * Expects:
 *   $isian      array   Values to show: old input after a failed submit, or the link being edited.
 *   $terbit     bool    true: first link (publishes the submission, adds a note field).
 *   $awalan_id  string  Prefix for the element ids, unique per form on the page.
 */

declare(strict_types=1);
?>
								<div class="row g-3">
									<div class="col-md-5">
										<label class="form-label" for="<?= $awalan_id ?>_media">Media <span class="text-danger">*</span></label>
										<select class="form-select" id="<?= $awalan_id ?>_media" name="media_publikasi" required data-fokus>
<?php foreach (MEDIA_PUBLIKASI as $kunci => $label): ?>
											<option value="<?= e($kunci) ?>"<?= ($isian['media_publikasi'] ?? '') === $kunci ? ' selected' : '' ?>><?= e($label) ?></option>
<?php endforeach; ?>
										</select>
									</div>
									<div class="col-md-7">
										<label class="form-label" for="<?= $awalan_id ?>_waktu">Tanggal publikasi <span class="text-danger">*</span></label>
										<input type="datetime-local" class="form-control" id="<?= $awalan_id ?>_waktu" name="diterbitkan_pada" required
											max="<?= date('Y-m-d\TH:i') ?>" value="<?= e($isian['diterbitkan_pada'] ?? date('Y-m-d\TH:i')) ?>">
										<div class="invalid-feedback">Isi tanggal publikasi, paling lambat hari ini.</div>
									</div>
									<div class="col-12">
										<label class="form-label" for="<?= $awalan_id ?>_tautan">URL publikasi <span class="text-danger">*</span></label>
										<input type="url" class="form-control" id="<?= $awalan_id ?>_tautan" name="tautan_publikasi" maxlength="500" required
											pattern="https?://.+" placeholder="https://www.instagram.com/p/…" value="<?= e($isian['tautan_publikasi'] ?? '') ?>">
										<div class="invalid-feedback">Isi URL lengkap yang diawali http:// atau https://.</div>
									</div>
<?php if ($terbit): ?>
									<div class="col-12">
										<label class="form-label" for="terbit_catatan">Catatan <span class="text-muted small">(opsional)</span></label>
										<textarea class="form-control" id="terbit_catatan" name="catatan_terbit" rows="2" maxlength="2000"><?= e($isian['catatan_terbit'] ?? '') ?></textarea>
									</div>
<?php endif; ?>
								</div>
