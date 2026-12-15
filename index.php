<?php
/** Entry point: send the visitor to their dashboard, or to the login page. */

declare(strict_types=1);

require_once __DIR__ . '/konfigurasi/fungsi.php';

$pengguna = pengguna_masuk();
alihkan($pengguna ? beranda_peran($pengguna['peran']) : 'masuk.php');
