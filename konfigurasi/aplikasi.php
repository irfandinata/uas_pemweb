<?php
/**
 * Application bootstrap: included first by every page.
 * Starts the session, sets the time zone and provides URL / escaping / flash helpers.
 */

declare(strict_types=1);

const NAMA_APLIKASI = 'RAMS';
const NAMA_LENGKAP_APLIKASI = 'Recognition and Achievement Management System';
const DIR_AKAR = __DIR__ . '/..';

/** Time zone of the campus; also applied to the MySQL session in konfigurasi/basis_data.php. */
const ZONA_WAKTU = 'Asia/Makassar';

date_default_timezone_set(ZONA_WAKTU);

if (session_status() === PHP_SESSION_NONE) {
    session_name('RAMSSESSID');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_start();
}

/**
 * Base URL path of the project (e.g. "" under `php -S`, "/project_rams" under Laragon).
 * Derived from the running script so it works at any depth and behind a junction.
 */
function base_url(): string
{
    static $base = null;
    if ($base !== null) {
        return $base;
    }

    $akar   = str_replace('\\', '/', (string) realpath(DIR_AKAR));
    $berkas = str_replace('\\', '/', (string) realpath($_SERVER['SCRIPT_FILENAME'] ?? ''));
    $nama   = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');

    $base = '';
    if ($akar !== '' && stripos($berkas, $akar) === 0) {
        $relatif = substr($berkas, strlen($akar));            // e.g. /mahasiswa/dasbor.php
        if (substr($nama, -strlen($relatif)) === $relatif) {
            $base = substr($nama, 0, strlen($nama) - strlen($relatif));
        }
    }
    return $base = rtrim($base, '/');
}

/** URL of a page relative to the project root, e.g. url('mahasiswa/dasbor.php'). */
function url(string $jalur = ''): string
{
    return base_url() . '/' . ltrim($jalur, '/');
}

/** URL of a static asset under aset/, e.g. aset('css/gaya.css'). */
function aset(string $jalur): string
{
    return url('aset/' . ltrim($jalur, '/'));
}

/** Escape a value for HTML output. */
function e(?string $nilai): string
{
    return htmlspecialchars($nilai ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Redirect to a project page and stop. */
function alihkan(string $jalur): never
{
    header('Location: ' . url($jalur));
    exit;
}

/**
 * Queue a one-time message; $jenis is a Bootstrap contextual class (success, danger, ...).
 * An array of messages is rendered as a list inside one alert.
 */
function set_flash(string $jenis, string|array $pesan): void
{
    $_SESSION['flash'][] = ['jenis' => $jenis, 'pesan' => $pesan];
}

/** Return and clear queued messages. */
function ambil_flash(): array
{
    $pesan = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $pesan;
}

/** Logged-in user stored by the login handler, or null. Keys: id, nama, surel, peran. */
function pengguna_masuk(): ?array
{
    return $_SESSION['pengguna'] ?? null;
}
