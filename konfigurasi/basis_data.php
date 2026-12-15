<?php
/**
 * MySQLi connection to the `rams` database.
 *
 * Credentials default to a stock Laragon/XAMPP install (root, no password). To use other
 * credentials, copy basis_data.lokal.contoh.php to basis_data.lokal.php (gitignored).
 */

declare(strict_types=1);

/** Shared mysqli connection; errors are thrown as mysqli_sql_exception. */
function db(): mysqli
{
    static $koneksi = null;
    if ($koneksi instanceof mysqli) {
        return $koneksi;
    }

    $konfigurasi = [
        'host'       => '127.0.0.1',
        'port'       => 3306,
        'pengguna'   => 'root',
        'kata_sandi' => '',
        'nama'       => 'rams',
    ];
    $berkas_lokal = __DIR__ . '/basis_data.lokal.php';
    if (is_file($berkas_lokal)) {
        $konfigurasi = array_merge($konfigurasi, require $berkas_lokal);
    }

    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    try {
        $koneksi = new mysqli(
            $konfigurasi['host'],
            $konfigurasi['pengguna'],
            $konfigurasi['kata_sandi'],
            $konfigurasi['nama'],
            (int) $konfigurasi['port']
        );
        $koneksi->set_charset('utf8mb4');
        // Use the app's time zone (konfigurasi/aplikasi.php) for NOW() / CURRENT_TIMESTAMP too,
        // so times written by MySQL and by PHP agree whatever the server's own zone is.
        $koneksi->query("SET time_zone = '" . date('P') . "'");
    } catch (mysqli_sql_exception $galat) {
        error_log('RAMS: database connection failed: ' . $galat->getMessage());
        http_response_code(500);
        exit('Tidak dapat terhubung ke basis data. Periksa konfigurasi pada konfigurasi/basis_data.php.');
    }

    return $koneksi;
}
