<?php
/**
 * Aggregates for the Tim Media dashboard and the recap report (spec §6.4): counts by category,
 * level and period, split by status. Used by media/dasbor.php and media/laporan.php.
 */

declare(strict_types=1);

require_once __DIR__ . '/fungsi.php';

/** Grouping columns a recap may use (whitelist: they are inserted into SQL). */
const KELOMPOK_REKAP = [
    'kategori' => 'p.kategori, p.subkategori',
    'tingkat'  => 'p.tingkat_kegiatan',
    'bulan'    => "DATE_FORMAT(p.tanggal_kegiatan, '%Y-%m')",
];

/**
 * Report filters from the query string; invalid values are dropped. The period applies to
 * tanggal_kegiatan (when the achievement happened).
 *
 * @return array{dari: string, sampai: string, kategori: string, tingkat: string, status: string}
 */
function filter_laporan(): array
{
    $filter = [
        'dari'     => kueri('dari'),
        'sampai'   => kueri('sampai'),
        'kategori' => kueri('kategori'),
        'tingkat'  => kueri('tingkat'),
        'status'   => kueri('status'),
    ];
    foreach (['dari', 'sampai'] as $kunci) {
        if (!tanggal_valid($filter[$kunci])) {
            $filter[$kunci] = '';
        }
    }
    if ($filter['dari'] !== '' && $filter['sampai'] !== '' && $filter['dari'] > $filter['sampai']) {
        [$filter['dari'], $filter['sampai']] = [$filter['sampai'], $filter['dari']];
    }
    if (!isset(KATEGORI[$filter['kategori']])) {
        $filter['kategori'] = '';
    }
    if (!isset(TINGKAT[$filter['tingkat']])) {
        $filter['tingkat'] = '';
    }
    if (!isset(STATUS[$filter['status']])) {
        $filter['status'] = '';
    }
    return $filter;
}

/**
 * WHERE clause and bound parameters for the filters.
 *
 * @return array{0: string, 1: string, 2: list<string>}
 */
function kondisi_laporan(array $filter): array
{
    $sql   = ' WHERE 1 = 1';
    $tipe  = '';
    $param = [];
    $peta  = [
        'dari'     => 'p.tanggal_kegiatan >= ?',
        'sampai'   => 'p.tanggal_kegiatan <= ?',
        'kategori' => 'p.kategori = ?',
        'tingkat'  => 'p.tingkat_kegiatan = ?',
        'status'   => 'p.status = ?',
    ];
    foreach ($peta as $kunci => $syarat) {
        if (($filter[$kunci] ?? '') !== '') {
            $sql    .= ' AND ' . $syarat;
            $tipe   .= 's';
            $param[] = $filter[$kunci];
        }
    }
    return [$sql, $tipe, $param];
}

/** Run a prepared statement with optional parameters and return all rows. */
function ambil_semua(string $sql, string $tipe = '', array $param = []): array
{
    $stmt = db()->prepare($sql);
    if ($tipe !== '') {
        $stmt->bind_param($tipe, ...$param);
    }
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/** An empty status split. */
function baris_rekap_kosong(): array
{
    return ['terkirim' => 0, 'tolak' => 0, 'terbit' => 0, 'total' => 0];
}

/**
 * Counts per group and status. Keys: "kategori|subkategori", the level key, or "YYYY-MM".
 *
 * @return array<string, array{terkirim: int, tolak: int, terbit: int, total: int}>
 */
function rekap_per(string $kelompok, array $filter): array
{
    $kolom = KELOMPOK_REKAP[$kelompok] ?? throw new InvalidArgumentException('Unknown group: ' . $kelompok);
    [$where, $tipe, $param] = kondisi_laporan($filter);

    $sql = 'SELECT CONCAT_WS(\'|\', ' . $kolom . ') AS kunci, p.status, COUNT(*) AS jumlah
            FROM pengajuan p' . $where . '
            GROUP BY kunci, p.status ORDER BY kunci';

    $hasil = [];
    foreach (ambil_semua($sql, $tipe, $param) as $baris) {
        $hasil[$baris['kunci']] ??= baris_rekap_kosong();
        $hasil[$baris['kunci']][$baris['status']] = (int) $baris['jumlah'];
        $hasil[$baris['kunci']]['total'] += (int) $baris['jumlah'];
    }
    return $hasil;
}

/** Sum of several status splits. */
function jumlahkan_rekap(array $baris_baris): array
{
    $jumlah = baris_rekap_kosong();
    foreach ($baris_baris as $baris) {
        foreach ($jumlah as $kunci => $_) {
            $jumlah[$kunci] += $baris[$kunci];
        }
    }
    return $jumlah;
}

/**
 * Submissions received per month (by dibuat_pada) for the last $jumlah_bulan months,
 * including months with none.
 *
 * @return array<string, int> "YYYY-MM" => count, oldest first.
 */
function pengajuan_per_bulan(int $jumlah_bulan = 12): array
{
    $awal  = new DateTimeImmutable('first day of this month 00:00');
    $mulai = $awal->modify('-' . ($jumlah_bulan - 1) . ' months');

    $hasil = [];
    for ($i = 0; $i < $jumlah_bulan; $i++) {
        $hasil[$mulai->modify("+$i months")->format('Y-m')] = 0;
    }

    $sejak = $mulai->format('Y-m-d H:i:s');
    $sql   = "SELECT DATE_FORMAT(dibuat_pada, '%Y-%m') AS bulan, COUNT(*) AS jumlah
              FROM pengajuan WHERE dibuat_pada >= ? GROUP BY bulan";
    foreach (ambil_semua($sql, 's', [$sejak]) as $baris) {
        if (isset($hasil[$baris['bulan']])) {
            $hasil[$baris['bulan']] = (int) $baris['jumlah'];
        }
    }
    return $hasil;
}

/**
 * Data for a single-series bar chart, encoded for a data-grafik attribute.
 *
 * @param array<string, int|float> $nilai label => value
 */
function data_grafik(string $nama_seri, array $nilai): string
{
    return json_encode(
        ['seri' => $nama_seri, 'label' => array_map('strval', array_keys($nilai)), 'nilai' => array_values($nilai)],
        JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
    );
}
