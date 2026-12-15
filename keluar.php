<?php
/** Logout (POST with CSRF token, sent by the buttons in komponen/navigasi.php). */

declare(strict_types=1);

require_once __DIR__ . '/konfigurasi/fungsi.php';

wajib_post('index.php');

akhiri_sesi();
set_flash('success', 'Anda telah keluar.');
alihkan('masuk.php');
