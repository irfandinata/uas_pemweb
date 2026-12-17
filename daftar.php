<?php
/** Public student registration form. Submits to proses_daftar.php. */

declare(strict_types=1);

require_once __DIR__ . '/konfigurasi/fungsi.php';

if (($pengguna = pengguna_masuk()) !== null) {
    alihkan(beranda_peran($pengguna['peran']));
}

$lama = ambil_input_lama();

$judul_halaman = 'Registrasi Mahasiswa';
$tata_letak    = 'auth';
require __DIR__ . '/komponen/kepala.php';
?>
			<form method="post" action="<?= e(url('proses_daftar.php')) ?>" novalidate>
				<?= csrf_field() ?>
				<ul class="row g-3 list-unstyled li_animate">
					<li class="col-12 text-center">
						<h1 class="h3 title-font mb-1">Registrasi Mahasiswa</h1>
						<p class="text-muted mb-2">Buat akun untuk mengirim data prestasi Anda.</p>
					</li>
					<li class="col-12">
						<div class="form-floating">
							<input type="text" class="form-control" id="nama_lengkap" name="nama_lengkap"
								value="<?= e($lama['nama_lengkap'] ?? '') ?>" maxlength="150" autocomplete="name" placeholder="Nama lengkap" required autofocus>
							<label for="nama_lengkap">Nama lengkap</label>
						</div>
					</li>
					<li class="col-md-6">
						<div class="form-floating">
							<input type="text" class="form-control" id="nomor_identitas" name="nomor_identitas"
								value="<?= e($lama['nomor_identitas'] ?? '') ?>" maxlength="30" pattern="[A-Za-z0-9]{5,30}" placeholder="NIM" required>
							<label for="nomor_identitas">NIM</label>
						</div>
					</li>
					<li class="col-md-6">
						<div class="form-floating">
							<input type="email" class="form-control" id="surel" name="surel"
								value="<?= e($lama['surel'] ?? '') ?>" maxlength="150" autocomplete="email" placeholder="Surel" required>
							<label for="surel">Surel</label>
						</div>
						<div class="form-text">Email kampus: nama@<?= e(DOMAIN_SUREL_MAHASISWA) ?></div>
					</li>
					<li class="col-md-6">
						<div class="form-floating">
							<input type="password" class="form-control" id="kata_sandi" name="kata_sandi"
								minlength="8" autocomplete="new-password" placeholder="Kata sandi" required>
							<label for="kata_sandi">Kata sandi</label>
						</div>
						<div class="form-text">Minimal 8 karakter.</div>
					</li>
					<li class="col-md-6">
						<div class="form-floating">
							<input type="password" class="form-control" id="konfirmasi_kata_sandi" name="konfirmasi_kata_sandi"
								minlength="8" autocomplete="new-password" placeholder="Ulangi kata sandi" required>
							<label for="konfirmasi_kata_sandi">Ulangi kata sandi</label>
						</div>
					</li>
					<li class="col-12 mt-4">
						<button type="submit" class="btn btn-lg w-100 btn-primary">Daftar</button>
					</li>
					<li class="col-12 text-center text-muted">
						Sudah punya akun? <a href="<?= e(url('masuk.php')) ?>">Masuk di sini</a>
					</li>
				</ul>
			</form>
<?php require __DIR__ . '/komponen/kaki.php'; ?>
