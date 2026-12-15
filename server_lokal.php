<?php
/**
 * Router for the PHP built-in server: `php -S localhost:8000 server_lokal.php`.
 * Mirrors .htaccess: internal folders, dotfiles, docs and the SQL dump answer 404;
 * everything else is served as usual.
 */

declare(strict_types=1);

$jalur = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));

$tertutup = preg_match('#(^|/)\.#', $jalur) === 1
    || preg_match('#(^|/)(komponen|konfigurasi|pemeriksaan|basis_data|docs)(/|$)#', $jalur) === 1
    || preg_match('#\.(md|sql|json|toml|log)$#i', $jalur) === 1
    || preg_match('#(^|/)server_lokal\.php$#', $jalur) === 1;

if ($tertutup) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Halaman tidak ditemukan.';
    return true;
}

return false;
