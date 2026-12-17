<?php
/**
 * User management (spec §3 "Mengelola pengguna"): list with search and role filter,
 * `?tambah=1` add form, `?ubah=ID` edit / new password / delete. Submits to aksi/simpan_pengguna.php.
 */

declare(strict_types=1);

require_once __DIR__ . '/../pemeriksaan/cek_media.php';

$lama = ambil_input_lama();

$filter = ['q' => kueri('q'), 'peran' => kueri('peran')];
if (!isset(PERAN[$filter['peran']])) {
    $filter['peran'] = '';
}

// Edit mode: the selected account and how much data it owns.
$akun = null;
$id_ubah = (int) kueri('ubah');
if ($id_ubah > 0) {
    $stmt = db()->prepare(
        'SELECT u.id_pengguna, u.nama_lengkap, u.nomor_identitas, u.surel, u.peran, u.dibuat_pada,
                (SELECT COUNT(*) FROM pengajuan WHERE id_pengguna = u.id_pengguna) AS jumlah_pengajuan,
                (SELECT COUNT(*) FROM riwayat_verifikasi WHERE id_pemeriksa = u.id_pengguna) AS jumlah_keputusan,
                (SELECT COUNT(*) FROM publikasi WHERE id_penerbit = u.id_pengguna) AS jumlah_publikasi
         FROM pengguna u WHERE u.id_pengguna = ?'
    );
    $stmt->bind_param('i', $id_ubah);
    $stmt->execute();
    $akun = $stmt->get_result()->fetch_assoc();
    if ($akun === null) {
        set_flash('danger', 'Pengguna tidak ditemukan.');
        alihkan('media/pengguna.php');
    }
}
$mode_tambah = $akun === null && kueri('tambah') === '1';

$sql = 'SELECT u.id_pengguna, u.nama_lengkap, u.nomor_identitas, u.surel, u.peran, u.dibuat_pada,
               (SELECT COUNT(*) FROM pengajuan WHERE id_pengguna = u.id_pengguna) AS jumlah_pengajuan,
               (SELECT COUNT(*) FROM riwayat_verifikasi WHERE id_pemeriksa = u.id_pengguna) AS jumlah_keputusan
        FROM pengguna u WHERE 1 = 1';
$tipe  = '';
$param = [];
if ($filter['q'] !== '') {
    $pola  = '%' . addcslashes($filter['q'], '%_\\') . '%';
    $sql  .= ' AND (u.nama_lengkap LIKE ? OR u.surel LIKE ? OR u.nomor_identitas LIKE ?)';
    $tipe .= 'sss';
    array_push($param, $pola, $pola, $pola);
}
if ($filter['peran'] !== '') {
    $sql    .= ' AND u.peran = ?';
    $tipe   .= 's';
    $param[] = $filter['peran'];
}
$sql .= " ORDER BY u.peran = 'media' DESC, u.nama_lengkap";

$stmt = db()->prepare($sql);
if ($tipe !== '') {
    $stmt->bind_param($tipe, ...$param);
}
$stmt->execute();
$daftar = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$ada_filter = $filter['q'] !== '' || $filter['peran'] !== '';

$judul_halaman = 'Pengguna';
$menu_aktif    = 'pengguna';
$remah         = $akun !== null
    ? [['Pengguna', 'media/pengguna.php'], ['Ubah', null]]
    : [['Pengguna', null]];
$css_tambahan  = ['datatables', 'sweetalert2'];
$js_tambahan   = ['datatables', 'sweetalert2'];
$aksi_header   = $mode_tambah ? '' : '<a class="btn btn-primary btn-sm" href="' . e(url('media/pengguna.php?tambah=1')) . '">Tambah Pengguna</a>';
require __DIR__ . '/../komponen/kepala.php';
require __DIR__ . '/../komponen/navigasi.php';
?>
<?php if ($mode_tambah): ?>
			<form method="post" action="<?= e(url('aksi/simpan_pengguna.php')) ?>" class="card mb-3" novalidate>
				<?= csrf_field() ?>
				<input type="hidden" name="aksi" value="tambah">
				<div class="card-header"><h5 class="card-title mb-0">Tambah Pengguna</h5></div>
				<div class="card-body">
					<p class="small text-muted">Akun Tim Media hanya dapat dibuat di sini. Mahasiswa biasanya mendaftar sendiri melalui halaman registrasi.</p>
					<div class="row g-3">
						<div class="col-md-4">
							<label class="form-label" for="peran">Peran <span class="text-danger">*</span></label>
							<select class="form-select" id="peran" name="peran" required>
<?php foreach (PERAN as $kunci => $label): ?>
								<option value="<?= e($kunci) ?>"<?= ($lama['peran'] ?? 'media') === $kunci ? ' selected' : '' ?>><?= e($label) ?></option>
<?php endforeach; ?>
							</select>
						</div>
						<div class="col-md-8">
							<label class="form-label" for="nama_lengkap">Nama lengkap <span class="text-danger">*</span></label>
							<input type="text" class="form-control" id="nama_lengkap" name="nama_lengkap" maxlength="150" required value="<?= e($lama['nama_lengkap'] ?? '') ?>">
						</div>
						<div class="col-md-4">
							<label class="form-label" for="nomor_identitas">NIM / nomor identitas</label>
							<input type="text" class="form-control" id="nomor_identitas" name="nomor_identitas" maxlength="30" value="<?= e($lama['nomor_identitas'] ?? '') ?>">
							<div class="form-text">Wajib untuk mahasiswa, opsional untuk Tim Media.</div>
						</div>
						<div class="col-md-8">
							<label class="form-label" for="surel">Email <span class="text-danger">*</span></label>
							<input type="email" class="form-control" id="surel" name="surel" maxlength="150" required autocomplete="off" value="<?= e($lama['surel'] ?? '') ?>">
							<div class="form-text">Mahasiswa wajib memakai email kampus (@<?= e(DOMAIN_SUREL_MAHASISWA) ?>).</div>
						</div>
						<div class="col-md-6">
							<label class="form-label" for="kata_sandi">Kata sandi awal <span class="text-danger">*</span></label>
							<input type="password" class="form-control" id="kata_sandi" name="kata_sandi" minlength="8" maxlength="72" required autocomplete="new-password">
							<div class="form-text">Minimal 8 karakter. Sampaikan kepada pemilik akun secara langsung.</div>
						</div>
						<div class="col-md-6">
							<label class="form-label" for="konfirmasi_kata_sandi">Ulangi kata sandi <span class="text-danger">*</span></label>
							<input type="password" class="form-control" id="konfirmasi_kata_sandi" name="konfirmasi_kata_sandi" maxlength="72" required autocomplete="new-password">
						</div>
					</div>
				</div>
				<div class="card-footer d-flex gap-2">
					<button type="submit" class="btn btn-primary">Simpan</button>
					<a class="btn btn-outline-secondary" href="<?= e(url('media/pengguna.php')) ?>">Batal</a>
				</div>
			</form>
<?php elseif ($akun !== null):
    $akun_sendiri = (int) $akun['id_pengguna'] === $pengguna['id'];
    $punya_data   = ($akun['jumlah_pengajuan'] + $akun['jumlah_keputusan'] + $akun['jumlah_publikasi']) > 0;
?>
			<div class="row g-3 mb-3">
				<div class="col-xl-7">
					<form method="post" action="<?= e(url('aksi/simpan_pengguna.php')) ?>" class="card h-100" novalidate>
						<?= csrf_field() ?>
						<input type="hidden" name="aksi" value="ubah">
						<input type="hidden" name="id_pengguna" value="<?= (int) $akun['id_pengguna'] ?>">
						<div class="card-header d-flex justify-content-between align-items-center">
							<h5 class="card-title mb-0">Data Akun</h5>
							<span class="badge <?= $akun['peran'] === 'media' ? 'bg-primary' : 'bg-secondary' ?>"><?= e(PERAN[$akun['peran']]) ?></span>
						</div>
						<div class="card-body">
							<div class="row g-3">
								<div class="col-12">
									<label class="form-label" for="nama_lengkap">Nama lengkap <span class="text-danger">*</span></label>
									<input type="text" class="form-control" id="nama_lengkap" name="nama_lengkap" maxlength="150" required value="<?= e($lama['nama_lengkap'] ?? $akun['nama_lengkap']) ?>">
								</div>
								<div class="col-md-5">
									<label class="form-label" for="nomor_identitas"><?= $akun['peran'] === 'mahasiswa' ? 'NIM <span class="text-danger">*</span>' : 'Nomor identitas' ?></label>
									<input type="text" class="form-control" id="nomor_identitas" name="nomor_identitas" maxlength="30"
										value="<?= e($lama['nomor_identitas'] ?? ($akun['nomor_identitas'] ?? '')) ?>"<?= $akun['peran'] === 'mahasiswa' ? ' required' : '' ?>>
								</div>
								<div class="col-md-7">
									<label class="form-label" for="surel">Email <span class="text-danger">*</span></label>
									<input type="email" class="form-control" id="surel" name="surel" maxlength="150" required autocomplete="off" value="<?= e($lama['surel'] ?? $akun['surel']) ?>">
<?php if ($akun['peran'] === 'mahasiswa'): ?>
									<div class="form-text">Email baru harus email kampus (@<?= e(DOMAIN_SUREL_MAHASISWA) ?>).</div>
<?php endif; ?>
								</div>
							</div>
							<p class="small text-muted mt-3 mb-0">
								Terdaftar <?= e(format_tanggal($akun['dibuat_pada'], true)) ?> ·
<?php if ($akun['peran'] === 'mahasiswa'): ?>
								<?= (int) $akun['jumlah_pengajuan'] ?> pengajuan
<?php else: ?>
								<?= (int) $akun['jumlah_keputusan'] ?> keputusan · <?= (int) $akun['jumlah_publikasi'] ?> tautan publikasi
<?php endif; ?>
								· Peran tidak dapat diubah.
							</p>
						</div>
						<div class="card-footer d-flex gap-2">
							<button type="submit" class="btn btn-primary">Simpan</button>
							<a class="btn btn-outline-secondary" href="<?= e(url('media/pengguna.php')) ?>">Kembali</a>
						</div>
					</form>
				</div>
				<div class="col-xl-5 d-flex flex-column gap-3">
					<form method="post" action="<?= e(url('aksi/simpan_pengguna.php')) ?>" class="card" novalidate>
						<?= csrf_field() ?>
						<input type="hidden" name="aksi" value="sandi">
						<input type="hidden" name="id_pengguna" value="<?= (int) $akun['id_pengguna'] ?>">
						<div class="card-header"><h5 class="card-title mb-0">Ganti Kata Sandi</h5></div>
						<div class="card-body">
							<div class="row g-2">
								<div class="col-sm-6">
									<label class="form-label" for="kata_sandi">Kata sandi baru</label>
									<input type="password" class="form-control" id="kata_sandi" name="kata_sandi" minlength="8" maxlength="72" required autocomplete="new-password">
								</div>
								<div class="col-sm-6">
									<label class="form-label" for="konfirmasi_kata_sandi">Ulangi</label>
									<input type="password" class="form-control" id="konfirmasi_kata_sandi" name="konfirmasi_kata_sandi" maxlength="72" required autocomplete="new-password">
								</div>
								<div class="col-12">
									<label class="form-label" for="kata_sandi_anda">Kata sandi Anda <span class="text-muted small">(konfirmasi)</span></label>
									<input type="password" class="form-control" id="kata_sandi_anda" name="kata_sandi_anda" maxlength="72" required autocomplete="current-password">
								</div>
								<div class="col-12">
									<button type="submit" class="btn btn-outline-primary">Ganti Kata Sandi</button>
								</div>
							</div>
						</div>
					</form>
					<div class="card border-danger-subtle">
						<div class="card-header"><h5 class="card-title mb-0 text-danger">Hapus Akun</h5></div>
						<div class="card-body">
<?php if ($akun_sendiri): ?>
							<p class="small text-muted mb-0">Ini akun Anda sendiri sehingga tidak dapat dihapus.</p>
<?php elseif ($punya_data): ?>
							<p class="small text-muted mb-0">Akun ini sudah memiliki pengajuan, keputusan, atau publikasi. Akun tidak dapat dihapus agar riwayat data tetap utuh.</p>
<?php else: ?>
							<p class="small text-muted">Akun ini belum memiliki data apa pun dan dapat dihapus permanen.</p>
							<form method="post" action="<?= e(url('aksi/simpan_pengguna.php')) ?>"
								data-konfirmasi="Hapus akun <?= e($akun['nama_lengkap']) ?> secara permanen? Tindakan ini tidak dapat dibatalkan.">
								<?= csrf_field() ?>
								<input type="hidden" name="aksi" value="hapus">
								<input type="hidden" name="id_pengguna" value="<?= (int) $akun['id_pengguna'] ?>">
								<button type="submit" class="btn btn-danger">Hapus Akun</button>
							</form>
<?php endif; ?>
						</div>
					</div>
				</div>
			</div>
<?php endif; ?>
			<div class="card">
				<div class="card-body">
					<form method="get" class="row g-2 align-items-end mb-3">
						<div class="col-lg-6 col-md-12">
							<label class="form-label small text-muted" for="q">Cari</label>
							<input type="search" class="form-control" id="q" name="q" value="<?= e($filter['q']) ?>" placeholder="Nama, email, NIM…">
						</div>
						<div class="col-lg-3 col-md-6">
							<label class="form-label small text-muted" for="filter_peran">Peran</label>
							<select class="form-select" id="filter_peran" name="peran">
								<option value="">Semua</option>
<?php foreach (PERAN as $kunci => $label): ?>
								<option value="<?= e($kunci) ?>"<?= $filter['peran'] === $kunci ? ' selected' : '' ?>><?= e($label) ?></option>
<?php endforeach; ?>
							</select>
						</div>
						<div class="col-lg-3 col-md-6 d-flex gap-2">
							<button type="submit" class="btn btn-primary flex-fill">Terapkan</button>
<?php if ($ada_filter): ?>
							<a class="btn btn-outline-secondary" href="<?= e(url('media/pengguna.php')) ?>">Reset</a>
<?php endif; ?>
						</div>
					</form>

<?php if ($daftar === []): ?>
					<div class="text-center text-muted py-5"><?= $ada_filter ? 'Tidak ada pengguna yang cocok dengan filter.' : 'Belum ada pengguna.' ?></div>
<?php else: ?>
					<div class="table-responsive">
						<table class="table table-hover align-middle mb-0 tabel-data">
							<thead>
								<tr>
									<th>Nama</th>
									<th>NIM / identitas</th>
									<th>Email</th>
									<th>Peran</th>
									<th>Aktivitas</th>
									<th>Terdaftar</th>
									<th class="no-sort text-end">Aksi</th>
								</tr>
							</thead>
							<tbody>
<?php foreach ($daftar as $baris): ?>
								<tr<?= (int) $baris['id_pengguna'] === $id_ubah ? ' class="table-active"' : '' ?>>
									<td class="fw-semibold text-nowrap">
										<?= e($baris['nama_lengkap']) ?>
<?php if ((int) $baris['id_pengguna'] === $pengguna['id']): ?>
										<span class="badge bg-info-subtle text-info-emphasis ms-1">Anda</span>
<?php endif; ?>
									</td>
									<td><?= e($baris['nomor_identitas'] ?? '-') ?></td>
									<td class="text-break"><?= e($baris['surel']) ?></td>
									<td><span class="badge <?= $baris['peran'] === 'media' ? 'bg-primary' : 'bg-secondary' ?>"><?= e(PERAN[$baris['peran']]) ?></span></td>
									<td class="small text-muted">
										<?= $baris['peran'] === 'mahasiswa'
                                            ? (int) $baris['jumlah_pengajuan'] . ' pengajuan'
                                            : (int) $baris['jumlah_keputusan'] . ' keputusan' ?>
									</td>
									<td data-order="<?= e($baris['dibuat_pada']) ?>" class="text-nowrap"><?= e(format_tanggal($baris['dibuat_pada'])) ?></td>
									<td class="text-end">
										<a class="btn btn-sm btn-outline-primary" href="<?= e(url('media/pengguna.php?ubah=' . (int) $baris['id_pengguna'])) ?>">Ubah</a>
									</td>
								</tr>
<?php endforeach; ?>
							</tbody>
						</table>
					</div>
<?php endif; ?>
				</div>
			</div>
<?php
$skrip_halaman = 'aktifkanTabelData();';
require __DIR__ . '/../komponen/kaki.php';
