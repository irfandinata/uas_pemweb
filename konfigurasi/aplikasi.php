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

/** The request came over HTTPS (proxy headers are not trusted). */
function https_aktif(): bool
{
    return (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
        || (int) ($_SERVER['SERVER_PORT'] ?? 0) === 443;
}

/**
 * Development mode: the PHP built-in server, or a direct request from this machine (Laragon on
 * localhost). Everywhere else errors are logged, never shown, so paths and SQL stay private.
 */
function mode_pengembangan(): bool
{
    if (PHP_SAPI === 'cli-server') {
        return true;
    }
    $dari_mesin_ini = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
    $lewat_proksi   = isset($_SERVER['HTTP_X_FORWARDED_FOR']) || isset($_SERVER['HTTP_FORWARDED']);
    return $dari_mesin_ini && !$lewat_proksi;
}

/** Per-request nonce that lets the app's own inline <script> blocks pass the CSP. */
function csp_nonce(): string
{
    static $nonce = null;
    return $nonce ??= base64_encode(random_bytes(16));
}

if (PHP_SAPI !== 'cli') {
    if (!mode_pengembangan()) {
        ini_set('display_errors', '0');
        ini_set('log_errors', '1');
        set_exception_handler(static function (Throwable $galat): void {
            error_log('RAMS: ' . $galat);
            if (!headers_sent()) {
                http_response_code(500);
                header('Content-Type: text/plain; charset=utf-8');
            }
            echo 'Terjadi kesalahan pada server. Silakan coba lagi nanti.';
        });
    }

    if (!headers_sent()) {
        // Scripts: own files and nonce-tagged inline blocks only. Styles allow inline because
        // ApexCharts and SweetAlert2 set style attributes at runtime; Google Fonts serves the
        // template's DM Sans / Jost (imported by aset/vendor/bvite/css/style.min.css).
        header("Content-Security-Policy: default-src 'self'; script-src 'self' 'nonce-" . csp_nonce() . "'; "
            . "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; img-src 'self' data:; "
            . "font-src 'self' data: https://fonts.gstatic.com; "
            . "connect-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'");
        header('X-Frame-Options: DENY');
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: same-origin');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()');
        if (https_aktif()) {
            header('Strict-Transport-Security: max-age=15552000');
        }
    }
}

if (session_status() === PHP_SESSION_NONE) {
    session_name('RAMSSESSID');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => https_aktif(),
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
