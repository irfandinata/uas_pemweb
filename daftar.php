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
					<li class="col-12">
						<h1 class="h2 title-font">Registrasi Mahasiswa</h1>
						<p class="text-muted">Buat akun untuk mengirim data prestasi Anda.</p>
					</li>
					<li class="col-12">
						<label class="form-label" for="nama_lengkap">Nama lengkap</label>
						<input type="text" class="form-control form-control-lg" id="nama_lengkap" name="nama_lengkap"
							value="<?= e($lama['nama_lengkap'] ?? '') ?>" maxlength="150" autocomplete="name" required autofocus>
					</li>
					<li class="col-md-6">
						<label class="form-label" for="nomor_identitas">NIM</label>
						<input type="text" class="form-control form-control-lg" id="nomor_identitas" name="nomor_identitas"
							value="<?= e($lama['nomor_identitas'] ?? '') ?>" maxlength="30" pattern="[A-Za-z0-9]{5,30}" required>
					</li>
					<li class="col-md-6">
						<label class="form-label" for="surel">Surel</label>
						<input type="email" class="form-control form-control-lg" id="surel" name="surel"
							value="<?= e($lama['surel'] ?? '') ?>" maxlength="150" autocomplete="email" required>
					</li>
					<li class="col-md-6">
						<label class="form-label" for="kata_sandi">Kata sandi</label>
						<input type="password" class="form-control form-control-lg" id="kata_sandi" name="kata_sandi"
							minlength="8" autocomplete="new-password" placeholder="Minimal 8 karakter" required>
					</li>
					<li class="col-md-6">
						<label class="form-label" for="konfirmasi_kata_sandi">Ulangi kata sandi</label>
						<input type="password" class="form-control form-control-lg" id="konfirmasi_kata_sandi" name="konfirmasi_kata_sandi"
							minlength="8" autocomplete="new-password" required>
					</li>
					<li class="col-12 my-4">
						<button type="submit" class="btn btn-lg w-100 btn-primary text-uppercase">Daftar</button>
					</li>
					<li class="col-12">
						<span class="text-muted d-flex d-sm-inline-flex">Sudah punya akun?
							<a class="ms-2" href="<?= e(url('masuk.php')) ?>">Masuk di sini</a></span>
					</li>
				</ul>
			</form>
<?php require __DIR__ . '/komponen/kaki.php'; ?>
