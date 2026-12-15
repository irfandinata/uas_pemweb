<?php
/**
 * Login throttling without a fifth table: failed attempts are counted in small files under the
 * system temp folder, keyed by a hash (the e-mail and IP are never stored in clear).
 *
 *   - e-mail + IP : BATAS_GAGAL_AKUN failures in BATAS_JENDELA seconds lock that pair;
 *   - IP alone    : BATAS_GAGAL_IP failures lock the address (stops trying many e-mails).
 *
 * The lock does not depend on whether the account exists, so it reveals nothing about it.
 */

declare(strict_types=1);

const BATAS_GAGAL_AKUN = 5;
const BATAS_GAGAL_IP   = 20;
const BATAS_JENDELA    = 900;   // 15 minutes

function folder_batas(): string
{
    $folder = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'rams_batas_masuk';
    if (!is_dir($folder)) {
        @mkdir($folder, 0700, true);
    }
    return $folder;
}

/** @return list<string> Counter keys for this request: e-mail + IP, and IP alone. */
function kunci_batas(string $surel): array
{
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '-');
    return [
        'akun_' . hash('sha256', 'akun|' . mb_strtolower($surel) . '|' . $ip),
        'ip_' . hash('sha256', 'ip|' . $ip),
    ];
}

/**
 * Read (and optionally change) one counter under an exclusive lock.
 *
 * @param callable(list<int>): list<int> $ubah receives the failure timestamps inside the window
 * @return list<int> the timestamps after the change
 */
function olah_penghitung(string $kunci, ?callable $ubah = null): array
{
    $berkas = folder_batas() . DIRECTORY_SEPARATOR . $kunci;
    if ($ubah === null && !is_file($berkas)) {
        return [];
    }
    $fp = @fopen($berkas, 'c+');
    if ($fp === false) {
        return [];                      // storage unavailable: never block logins because of it
    }
    flock($fp, LOCK_EX);
    $isi   = json_decode((string) stream_get_contents($fp), true);
    $batas = time() - BATAS_JENDELA;
    $waktu = array_values(array_filter(is_array($isi) ? $isi : [], static fn ($t) => is_int($t) && $t > $batas));

    if ($ubah !== null) {
        $waktu = $ubah($waktu);
        ftruncate($fp, 0);
        rewind($fp);
        fwrite($fp, json_encode($waktu));
    }
    flock($fp, LOCK_UN);
    fclose($fp);

    if ($waktu === [] && $ubah !== null) {
        @unlink($berkas);
    }
    return $waktu;
}

/** Seconds until a new attempt is allowed, or 0 when the login may be tried now. */
function sisa_tunggu_masuk(string $surel): int
{
    [$akun, $ip] = kunci_batas($surel);
    $tunggu = 0;
    foreach ([[$akun, BATAS_GAGAL_AKUN], [$ip, BATAS_GAGAL_IP]] as [$kunci, $maks]) {
        $waktu = olah_penghitung($kunci);
        if (count($waktu) >= $maks) {
            $tunggu = max($tunggu, $waktu[count($waktu) - $maks] + BATAS_JENDELA - time());
        }
    }
    return max(0, $tunggu);
}

function catat_gagal_masuk(string $surel): void
{
    foreach (kunci_batas($surel) as $kunci) {
        olah_penghitung($kunci, static function (array $waktu): array {
            $waktu[] = time();
            return array_slice($waktu, -BATAS_GAGAL_IP);
        });
    }
}

/** A successful login clears the e-mail + IP counter (the IP counter keeps running). */
function hapus_gagal_masuk(string $surel): void
{
    olah_penghitung(kunci_batas($surel)[0], static fn (array $waktu): array => []);
}
