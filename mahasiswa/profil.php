<?php
/** Student profile: view NIM, change name/e-mail and password. Submits to aksi/ubah_profil.php. */

declare(strict_types=1);

require_once __DIR__ . '/../pemeriksaan/cek_mahasiswa.php';

$stmt = db()->prepare('SELECT nama_lengkap, nomor_identitas, surel, dibuat_pada FROM pengguna WHERE id_pengguna = ?');
$stmt->bind_param('i', $pengguna['id']);
$stmt->execute();
$akun = $stmt->get_result()->fetch_assoc();

$lama  = ambil_input_lama();
$nilai = [
    'nama_lengkap' => $lama['nama_lengkap'] ?? $akun['nama_lengkap'],
    'surel'        => $lama['surel'] ?? $akun['surel'],
];

$judul_halaman = 'Profil';
$menu_aktif    = 'profil';
$remah         = [['Profil', null]];
require __DIR__ . '/../komponen/kepala.php';
require __DIR__ . '/../komponen/navigasi.php';
?>
			<div class="row g-3">
				<div class="col-lg-7">
					<form method="post" action="<?= e(url('aksi/ubah_profil.php')) ?>" class="card h-100" novalidate>
						<?= csrf_field() ?>
						<input type="hidden" name="bagian" value="data">
						<div class="card-header"><h5 class="card-title mb-0">Data Akun</h5></div>
						<div class="card-body">
							<div class="row g-3">
								<div class="col-12">
									<label class="form-label" for="nama_lengkap">Nama lengkap</label>
									<input type="text" class="form-control" id="nama_lengkap" name="nama_lengkap" maxlength="150" required
										value="<?= e($nilai['nama_lengkap']) ?>" autocomplete="name">
								</div>
								<div class="col-md-6">
									<label class="form-label" for="nim">NIM</label>
									<input type="text" class="form-control" id="nim" value="<?= e($akun['nomor_identitas']) ?>" readonly disabled>
									<div class="form-text">NIM tidak dapat diubah. Hubungi Tim Media bila ada kesalahan.</div>
								</div>
								<div class="col-md-6">
									<label class="form-label" for="surel">Email</label>
									<input type="email" class="form-control" id="surel" name="surel" maxlength="150" required
										value="<?= e($nilai['surel']) ?>" autocomplete="email">
									<div class="form-text">Email baru harus email kampus (@<?= e(DOMAIN_SUREL_MAHASISWA) ?>).</div>
								</div>
								<div class="col-12">
									<label class="form-label" for="kata_sandi_data">Kata sandi saat ini <span class="text-muted small">(wajib bila email diubah)</span></label>
									<input type="password" class="form-control" id="kata_sandi_data" name="kata_sandi_sekarang" autocomplete="current-password">
								</div>
							</div>
						</div>
						<div class="card-footer d-flex justify-content-between align-items-center">
							<span class="small text-muted">Terdaftar sejak <?= e(format_tanggal($akun['dibuat_pada'])) ?></span>
							<button type="submit" class="btn btn-primary">Simpan Data</button>
						</div>
					</form>
				</div>

				<div class="col-lg-5">
					<form method="post" action="<?= e(url('aksi/ubah_profil.php')) ?>" class="card h-100" novalidate>
						<?= csrf_field() ?>
						<input type="hidden" name="bagian" value="sandi">
						<div class="card-header"><h5 class="card-title mb-0">Ubah Kata Sandi</h5></div>
						<div class="card-body">
							<div class="row g-3">
								<div class="col-12">
									<label class="form-label" for="kata_sandi_sekarang">Kata sandi saat ini</label>
									<input type="password" class="form-control" id="kata_sandi_sekarang" name="kata_sandi_sekarang" required autocomplete="current-password">
								</div>
								<div class="col-12">
									<label class="form-label" for="kata_sandi_baru">Kata sandi baru</label>
									<input type="password" class="form-control" id="kata_sandi_baru" name="kata_sandi_baru" minlength="8" required
										autocomplete="new-password" placeholder="Minimal 8 karakter">
								</div>
								<div class="col-12">
									<label class="form-label" for="konfirmasi_kata_sandi">Ulangi kata sandi baru</label>
									<input type="password" class="form-control" id="konfirmasi_kata_sandi" name="konfirmasi_kata_sandi" minlength="8" required
										autocomplete="new-password">
								</div>
							</div>
						</div>
						<div class="card-footer text-end">
							<button type="submit" class="btn btn-primary">Ubah Kata Sandi</button>
						</div>
					</form>
				</div>
			</div>
<?php require __DIR__ . '/../komponen/kaki.php'; ?>
