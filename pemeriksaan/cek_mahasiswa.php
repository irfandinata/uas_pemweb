<?php
/** Guard: logged in as a student (peran = mahasiswa). */

declare(strict_types=1);

require_once __DIR__ . '/cek_autentikasi.php';

if ($pengguna['peran'] !== 'mahasiswa') {
    tolak_akses();
}
