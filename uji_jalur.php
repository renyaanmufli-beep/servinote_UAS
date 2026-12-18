<?php
declare(strict_types=1);

/*
 * UJI JALUR (BASIS PATH) UNTUK FUNGSI hitung_status() — SERVISNOTE
 *
 * Cara pakai (dari folder Servisnote_UAS):
 *   php uji_jalur.php index_sebelum.php
 *   php uji_jalur.php index.php
 *
 * Skrip membaca fungsi hitung_status() APA ADANYA dari berkas yang diuji:
 *   1. mengekstrak konstanta (SERVICE_TYPES, AMBANG_HARI, AMBANG_KM) dan fungsi hitung_status(),
 *   2. membuat salinan kedua fungsi yang diberi penanda simpul CFG N1..N19,
 *   3. menjalankan kedua versi dengan tanggal TETAP (bukan tanggal hari ini),
 *   4. mencetak hasil harapan, hasil aktual, dan simpul yang dilewati.
 *
 * Penomoran simpul mengikuti CFG pada bukti/CFG_hitung_status.png:
 *   N1  Mulai: ambil interval jenis servis      N11 Sisa km 0 atau kurang?
 *   N2  Data servis terakhir kosong?            N12 Status = Terlambat
 *   N3  Kembalikan "Belum ada data"             N13 Sisa hari 14 atau kurang?
 *   N4  Hitung tanggal jatuh tempo              N14 Sisa km ada? (pemeriksaan Segera)
 *   N5  Hitung sisa hari                        N15 Sisa km 500 atau kurang?
 *   N6  Servis tanpa batas km?                  N16 Status = Segera
 *   N7  Sisa km kosong (null)                   N17 Status = Aman
 *   N8  Hitung sisa km                          N18 Ambil label & kembalikan hasil
 *   N9  Sisa hari kurang dari 0?                N19 Selesai
 *   N10 Sisa km ada? (pemeriksaan Terlambat)
 */

$target = $argv[1] ?? __DIR__ . '/index.php';
if (!is_file($target)) {
    fwrite(STDERR, "Berkas tidak ditemukan: $target\n");
    exit(2);
}

$src = (string) file_get_contents($target);
$src = str_replace(["\r\n", "\r"], "\n", $src);

function ambil_bagian(string $pola, string $src, string $nama): string
{
    if (!preg_match($pola, $src, $m)) {
        fwrite(STDERR, "Bagian '$nama' tidak ditemukan di berkas.\n");
        exit(2);
    }
    return $m[0];
}

$konstanta = ambil_bagian('/const SERVICE_TYPES = \[.*?\];/s', $src, 'SERVICE_TYPES') . "\n"
           . ambil_bagian('/const AMBANG_HARI = \d+;/', $src, 'AMBANG_HARI') . "\n"
           . ambil_bagian('/const AMBANG_KM = \d+;/', $src, 'AMBANG_KM') . "\n";
$fungsi = ambil_bagian('/\nfunction hitung_status\(.*?\n\}\n/s', $src, 'hitung_status');

// ---- Pencatat jejak simpul CFG ----
$JEJAK = [];
function j(string $simpul, $nilai = null)
{
    $GLOBALS['JEJAK'][] = $simpul;
    return $nilai;
}
function t(string $simpul, bool $kondisi): bool
{
    $GLOBALS['JEJAK'][] = $simpul . '(' . ($kondisi ? 'Ya' : 'Tidak') . ')';
    return $kondisi;
}

// ---- Salinan fungsi dengan penanda simpul ----
$fungsiJejak = str_replace('function hitung_status(', 'function hitung_status_jejak(', $fungsi);
$ganti = [
    '$interval = SERVICE_TYPES[$jenis];'
        => "j('N1'); \$interval = SERVICE_TYPES[\$jenis];",

    "if (\$terakhir === null) {\n        return ["
        => "if (t('N2', \$terakhir === null)) {\n        j('N3');\n        j('N19');\n        return [",

    "\$tanggalTerakhir = new DateTimeImmutable(\$terakhir['tanggal']);"
        => "j('N4'); \$tanggalTerakhir = new DateTimeImmutable(\$terakhir['tanggal']);",

    "\$sisaHari = (int) \$hariIni->diff(\$jatuhTempo)->format('%r%a');"
        => "j('N5'); \$sisaHari = (int) \$hariIni->diff(\$jatuhTempo)->format('%r%a');",

    "\$sisaKm = \$interval['km'] === null\n        ? null\n        : (\$terakhir['km'] + \$interval['km']) - \$odometer;"
        => "\$sisaKm = t('N6', \$interval['km'] === null) ? j('N7', null) : j('N8', (\$terakhir['km'] + \$interval['km']) - \$odometer);",

    "if (\$sisaHari < 0 || (\$sisaKm !== null && \$sisaKm <= 0)) {\n        \$kode = 'terlambat';"
        => "if (t('N9', \$sisaHari < 0) || (t('N10', \$sisaKm !== null) && t('N11', \$sisaKm <= 0))) {\n        j('N12');\n        \$kode = 'terlambat';",

    "} elseif (\$sisaHari <= AMBANG_HARI || (\$sisaKm !== null && \$sisaKm <= AMBANG_KM)) {\n        \$kode = 'segera';"
        => "} elseif (t('N13', \$sisaHari <= AMBANG_HARI) || (t('N14', \$sisaKm !== null) && t('N15', \$sisaKm <= AMBANG_KM))) {\n        j('N16');\n        \$kode = 'segera';",

    "} else {\n        \$kode = 'aman';\n    }"
        => "} else {\n        j('N17');\n        \$kode = 'aman';\n    }",

    "\$label = ['terlambat'"
        => "j('N18');\n    \$label = ['terlambat'",

    "return [\n        'kode'        => \$kode,"
        => "j('N19');\n    return [\n        'kode'        => \$kode,",
];
foreach ($ganti as $lama => $baru) {
    $n = substr_count($fungsiJejak, $lama);
    if ($n !== 1) {
        fwrite(STDERR, "Penanda simpul tidak cocok (ditemukan $n kali): " . strtok($lama, "\n") . "\n");
        exit(2);
    }
    $fungsiJejak = str_replace($lama, $baru, $fungsiJejak);
}

eval($konstanta);
eval($fungsi);
eval($fungsiJejak);

// ---- Kasus uji: SEMUA memakai tanggal tetap ----
// [id, keterangan, jenis, tanggal terakhir (null = belum ada), km servis, km sekarang, hari ini, harapan, jalur harapan (khusus P)]
$HARI = '2026-12-17';
$kasus = [
    // ===== 9 jalur independen (basis path) =====
    ['P1', 'Belum pernah dicatat (N2 = Ya)', 'Ganti oli mesin', null, 0, 27300, $HARI,
        ['kode' => 'belum', 'label' => 'Belum ada data', 'sisa_hari' => null, 'sisa_km' => null, 'jatuh_tempo' => null],
        'N1 → N2(Ya) → N3 → N19'],
    ['P2', 'Aki, terlambat karena waktu; tanpa km', 'Aki', '2024-10-01', 18500, 27300, $HARI,
        ['kode' => 'terlambat', 'label' => 'Terlambat', 'sisa_hari' => -77, 'sisa_km' => null, 'jatuh_tempo' => '2026-10-01'],
        'N1 → N2(Tidak) → N4 → N5 → N6(Ya) → N7 → N9(Ya) → N12 → N18 → N19'],
    ['P3', 'Aki, segera karena waktu; tanpa km', 'Aki', '2024-12-25', 18500, 27300, $HARI,
        ['kode' => 'segera', 'label' => 'Segera', 'sisa_hari' => 8, 'sisa_km' => null, 'jatuh_tempo' => '2026-12-25'],
        'N1 → N2(Tidak) → N4 → N5 → N6(Ya) → N7 → N9(Tidak) → N10(Tidak) → N13(Ya) → N16 → N18 → N19'],
    ['P4', 'Aki, aman; tanpa km', 'Aki', '2026-11-12', 18500, 27300, $HARI,
        ['kode' => 'aman', 'label' => 'Aman', 'sisa_hari' => 696, 'sisa_km' => null, 'jatuh_tempo' => '2028-11-12'],
        'N1 → N2(Tidak) → N4 → N5 → N6(Ya) → N7 → N9(Tidak) → N10(Tidak) → N13(Tidak) → N14(Tidak) → N17 → N18 → N19'],
    ['P5', 'Oli, terlambat karena waktu (km masih sisa)', 'Ganti oli mesin', '2026-08-01', 25000, 27300, $HARI,
        ['kode' => 'terlambat', 'label' => 'Terlambat', 'sisa_hari' => -46, 'sisa_km' => 200, 'jatuh_tempo' => '2026-11-01'],
        'N1 → N2(Tidak) → N4 → N5 → N6(Tidak) → N8 → N9(Ya) → N12 → N18 → N19'],
    ['P6', 'Oli, terlambat karena kilometer', 'Ganti oli mesin', '2026-12-01', 24000, 27300, $HARI,
        ['kode' => 'terlambat', 'label' => 'Terlambat', 'sisa_hari' => 74, 'sisa_km' => -800, 'jatuh_tempo' => '2027-03-01'],
        'N1 → N2(Tidak) → N4 → N5 → N6(Tidak) → N8 → N9(Tidak) → N10(Ya) → N11(Ya) → N12 → N18 → N19'],
    ['P7', 'Oli, segera karena waktu', 'Ganti oli mesin', '2026-09-20', 27000, 27300, $HARI,
        ['kode' => 'segera', 'label' => 'Segera', 'sisa_hari' => 3, 'sisa_km' => 2200, 'jatuh_tempo' => '2026-12-20'],
        'N1 → N2(Tidak) → N4 → N5 → N6(Tidak) → N8 → N9(Tidak) → N10(Ya) → N11(Tidak) → N13(Ya) → N16 → N18 → N19'],
    ['P8', 'Oli, segera karena kilometer', 'Ganti oli mesin', '2026-12-01', 25200, 27300, $HARI,
        ['kode' => 'segera', 'label' => 'Segera', 'sisa_hari' => 74, 'sisa_km' => 400, 'jatuh_tempo' => '2027-03-01'],
        'N1 → N2(Tidak) → N4 → N5 → N6(Tidak) → N8 → N9(Tidak) → N10(Ya) → N11(Tidak) → N13(Tidak) → N14(Ya) → N15(Ya) → N16 → N18 → N19'],
    ['P9', 'Oli, aman', 'Ganti oli mesin', '2026-12-01', 26500, 27300, $HARI,
        ['kode' => 'aman', 'label' => 'Aman', 'sisa_hari' => 74, 'sisa_km' => 1700, 'jatuh_tempo' => '2027-03-01'],
        'N1 → N2(Tidak) → N4 → N5 → N6(Tidak) → N8 → N9(Tidak) → N10(Ya) → N11(Tidak) → N13(Tidak) → N14(Ya) → N15(Tidak) → N17 → N18 → N19'],

    // ===== Nilai batas (BVA) untuk ambang hari dan kilometer =====
    ['B1', 'Sisa hari = 14 (batas Segera)', 'Filter udara', '2025-12-31', 26000, 27300, $HARI,
        ['kode' => 'segera', 'label' => 'Segera', 'sisa_hari' => 14, 'sisa_km' => 6700, 'jatuh_tempo' => '2026-12-31'], null],
    ['B2', 'Sisa hari = 15 (aman)', 'Filter udara', '2026-01-01', 26000, 27300, $HARI,
        ['kode' => 'aman', 'label' => 'Aman', 'sisa_hari' => 15, 'sisa_km' => 6700, 'jatuh_tempo' => '2027-01-01'], null],
    ['B3', 'Sisa hari = 0 (jatuh tempo hari ini)', 'Filter udara', '2025-12-17', 26000, 27300, $HARI,
        ['kode' => 'segera', 'label' => 'Segera', 'sisa_hari' => 0, 'sisa_km' => 6700, 'jatuh_tempo' => '2026-12-17'], null],
    ['B4', 'Sisa hari = -1 (terlambat)', 'Filter udara', '2025-12-16', 26000, 27300, $HARI,
        ['kode' => 'terlambat', 'label' => 'Terlambat', 'sisa_hari' => -1, 'sisa_km' => 6700, 'jatuh_tempo' => '2026-12-16'], null],
    ['B5', 'Sisa km = 500 (batas Segera)', 'Filter udara', '2026-12-01', 19800, 27300, $HARI,
        ['kode' => 'segera', 'label' => 'Segera', 'sisa_hari' => 349, 'sisa_km' => 500, 'jatuh_tempo' => '2027-12-01'], null],
    ['B6', 'Sisa km = 501 (aman)', 'Filter udara', '2026-12-01', 19801, 27300, $HARI,
        ['kode' => 'aman', 'label' => 'Aman', 'sisa_hari' => 349, 'sisa_km' => 501, 'jatuh_tempo' => '2027-12-01'], null],

    // ===== Kasus akhir bulan dan tahun kabisat =====
    ['E1', '30 Nov 2026 + 3 bulan = 28 Feb 2027 (pada 1 Mar 2027 sudah lewat 1 hari)', 'Ganti oli mesin', '2026-11-30', 10000, 10000, '2027-03-01',
        ['kode' => 'terlambat', 'label' => 'Terlambat', 'sisa_hari' => -1, 'sisa_km' => 2500, 'jatuh_tempo' => '2027-02-28'], null],
    ['E2', '30 Nov 2027 + 3 bulan = 29 Feb 2028 (kabisat)', 'Ganti oli mesin', '2027-11-30', 10000, 10000, '2028-02-29',
        ['kode' => 'segera', 'label' => 'Segera', 'sisa_hari' => 0, 'sisa_km' => 2500, 'jatuh_tempo' => '2028-02-29'], null],
    ['E3', '29 Feb 2028 + 12 bulan = 28 Feb 2029', 'Filter udara', '2028-02-29', 15000, 15000, '2029-03-01',
        ['kode' => 'terlambat', 'label' => 'Terlambat', 'sisa_hari' => -1, 'sisa_km' => 8000, 'jatuh_tempo' => '2029-02-28'], null],
    ['E4', '31 Mei 2027 + 3 bulan = 31 Agu 2027 (tanpa pembulatan)', 'Ganti oli mesin', '2027-05-31', 10000, 10000, '2027-08-20',
        ['kode' => 'segera', 'label' => 'Segera', 'sisa_hari' => 11, 'sisa_km' => 2500, 'jatuh_tempo' => '2027-08-31'], null],
];

function teks_hasil(array $h): string
{
    $n = static fn ($v) => $v === null ? 'null' : (string) $v;
    return 'kode=' . $n($h['kode']) . ', label=' . $n($h['label'])
        . ', sisa_hari=' . $n($h['sisa_hari']) . ', sisa_km=' . $n($h['sisa_km'])
        . ', jatuh_tempo=' . $n($h['jatuh_tempo']);
}

echo str_repeat('=', 100) . "\n";
echo "UJI JALUR FUNGSI hitung_status() — SERVISNOTE\n";
echo "Berkas diuji : $target\n";
echo "Tanggal tetap: kasus jalur/batas memakai $HARI; kasus akhir bulan & kabisat memakai tanggal sendiri\n";
echo str_repeat('=', 100) . "\n";

$lulus = 0;
$gagal = [];
$percobaan = 0;

foreach ($kasus as $k) {
    [$id, $ket, $jenis, $tgl, $km, $odo, $hari, $harap, $jalurHarap] = $k;
    $terakhir = $tgl === null ? null : ['tanggal' => $tgl, 'km' => $km];
    $hariIni = new DateTimeImmutable($hari);

    $JEJAK = [];
    $aktualJejak = hitung_status_jejak($jenis, $terakhir, $odo, $hariIni);
    $jejak = $JEJAK;

    $aktual = hitung_status($jenis, $terakhir, $odo, $hariIni);

    $cocokHarap = true;
    foreach ($harap as $key => $nilai) {
        if (!array_key_exists($key, $aktual) || $aktual[$key] !== $nilai) {
            $cocokHarap = false;
            break;
        }
    }
    $cocokJejak = ($aktualJejak === $aktual);
    $jalurAktual = implode(' → ', $jejak);
    $cocokJalur = $jalurHarap === null ? true : ($jalurAktual === $jalurHarap);

    $ok = $cocokHarap && $cocokJejak && $cocokJalur;
    $percobaan++;
    if ($ok) {
        $lulus++;
    } else {
        $gagal[] = $id;
    }

    echo "\n[$id] " . ($ok ? 'LULUS' : 'GAGAL') . " — $ket\n";
    echo "  Masukan : jenis=\"$jenis\", terakhir=" . ($tgl === null ? 'null' : "{\"tanggal\":\"$tgl\", \"km\":$km}")
        . ", km sekarang=$odo, hari ini=$hari\n";
    echo "  Harapan : " . teks_hasil($harap) . "\n";
    echo "  Aktual  : " . teks_hasil($aktual) . "\n";
    echo "  Simpul  : $jalurAktual\n";
    if ($jalurHarap !== null && !$cocokJalur) {
        echo "  Jalur harapan : $jalurHarap\n";
    }
    if (!$cocokHarap) {
        $beda = [];
        foreach ($harap as $key => $nilai) {
            if (!array_key_exists($key, $aktual) || $aktual[$key] !== $nilai) {
                $n = static fn ($v) => $v === null ? 'null' : (string) $v;
                $beda[] = "$key: harapan=" . $n($nilai) . ', aktual=' . $n(array_key_exists($key, $aktual) ? $aktual[$key] : null);
            }
        }
        echo "  Beda    : " . implode('; ', $beda) . "\n";
    }
    if (!$cocokJejak) {
        echo "  Catatan : hasil versi bertanda berbeda dengan versi asli (instrumentasi salah)\n";
    }
}

echo "\n" . str_repeat('=', 100) . "\n";
echo 'RINGKASAN: ' . $percobaan . ' kasus, LULUS=' . $lulus . ', GAGAL=' . count($gagal);
echo $gagal ? ' (' . implode(', ', $gagal) . ')' : '';
echo "\n";
exit($gagal ? 1 : 0);
