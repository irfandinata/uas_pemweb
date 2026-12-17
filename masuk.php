<?php
/** Login form (both roles). Submits to autentikasi.php. */

declare(strict_types=1);

require_once __DIR__ . '/konfigurasi/fungsi.php';

if (($pengguna = pengguna_masuk()) !== null) {
    alihkan(beranda_peran($pengguna['peran']));
}

$lama = ambil_input_lama();

$judul_halaman = 'Masuk';
$tata_letak    = 'auth';
require __DIR__ . '/komponen/kepala.php';
?>
			<form method="post" action="<?= e(url('autentikasi.php')) ?>" novalidate>
				<?= csrf_field() ?>
				<ul class="row g-3 list-unstyled li_animate">
					<li class="col-12 text-center">
						<h1 class="h3 title-font mb-1">Masuk ke <?= e(NAMA_APLIKASI) ?></h1>
						<p class="text-muted mb-2">Sistem Pengelolaan Rekognisi dan Prestasi Mahasiswa</p>
					</li>
					<li class="col-12">
						<div class="form-floating">
							<input type="email" class="form-control" id="surel" name="surel" placeholder="Username"
								value="<?= e($lama['surel'] ?? '') ?>" maxlength="150" autocomplete="username" required autofocus>
							<label for="surel">Username</label>
						</div>
					</li>
					<li class="col-12">
						<div class="input-group">
							<div class="form-floating">
								<input type="password" class="form-control" id="kata_sandi" name="kata_sandi" placeholder="Kata sandi"
									autocomplete="current-password" required>
								<label for="kata_sandi">Kata sandi</label>
							</div>
							<button type="button" class="btn tombol-sandi" data-lihat-sandi="#kata_sandi"
								aria-pressed="false" aria-label="Tampilkan kata sandi" title="Tampilkan kata sandi">
								<?= ikon('mata', 20, 'ikon-mata') ?><?= ikon('mata-tutup', 20, 'ikon-mata-tutup') ?>
							</button>
						</div>
					</li>
					<li class="col-12 mt-4">
						<button type="submit" class="btn btn-lg w-100 btn-primary">Masuk</button>
					</li>
					<li class="col-12 text-center text-muted">
						Belum punya akun mahasiswa? <a href="<?= e(url('daftar.php')) ?>">Daftar di sini</a>
					</li>
				</ul>
			</form>
<?php require __DIR__ . '/komponen/kaki.php'; ?>
