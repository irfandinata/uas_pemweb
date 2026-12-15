<?php
/** Guard: logged in as Tim Media (peran = media). */

declare(strict_types=1);

require_once __DIR__ . '/cek_autentikasi.php';

if ($pengguna['peran'] !== 'media') {
    tolak_akses();
}
