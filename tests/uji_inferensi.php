<?php
declare(strict_types=1);

/*
 * Uji mesin inferensi backward chaining terhadap kasus uji jurnal.
 *
 * Jalankan dari terminal (bukan dari browser):
 *   php tests/uji_inferensi.php          -> pakai basis pengetahuan jurnal (tertanam di file ini)
 *   php tests/uji_inferensi.php --db     -> pakai basis pengetahuan dari database sistem_pakar
 *
 * Setiap kasus disimulasikan seperti pasien sungguhan: mesin mengajukan pertanyaan satu per satu,
 * "pasien" menjawab Ya jika gejala itu ada di daftar gejalanya, dan seterusnya sampai selesai.
 *
 * Kasus 1 dan 2 sesuai contoh di PRD. Kasus 3 dan 4 diasumsikan berisi seluruh gejala rule penyakitnya.
 * Kasus 5-15 dari Tabel 4 jurnal belum diisi: salin gejala dan label pakarnya ke $kasusTabel4.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Jalankan dari terminal.');
}

require_once __DIR__ . '/../includes/app.php';
require_once __DIR__ . '/../includes/inferensi.php';

/* ---------- Basis pengetahuan jurnal (sama dengan database/sistem_pakar.sql) ---------- */
$penyakitJurnal = [
    'P1' => ['nama' => 'Tipes',  'bobot' => 0.80],
    'P2' => ['nama' => 'DBD',    'bobot' => 0.80],
    'P3' => ['nama' => 'Campak', 'bobot' => 0.70],
    'P4' => ['nama' => 'Diare',  'bobot' => 0.70],
];
function buat_rule(array $peta): array
{
    $rules = [];
    foreach ($peta as $kp => $daftar) {
        foreach ($daftar as $kg => $w) {
            $rules[] = ['kode_penyakit' => $kp, 'kode_gejala' => $kg, 'bobot_gejala' => $w];
        }
    }
    return $rules;
}
$ruleJurnal = buat_rule([
    'P1' => ['G1' => .35, 'G7' => .07, 'G8' => .08, 'G9' => .10, 'G10' => .40],
    'P2' => ['G1' => .30, 'G8' => .10, 'G12' => .35, 'G13' => .25],
    'P3' => ['G1' => .30, 'G8' => .20, 'G9' => .20, 'G11' => .30],
    'P4' => ['G1' => .05, 'G2' => .30, 'G3' => .10, 'G4' => .15, 'G5' => .30, 'G6' => .10],
]);

if (in_array('--db', $argv, true)) {
    [$penyakit, $rules] = muat_basis_pengetahuan(db());
    echo "Sumber basis pengetahuan: database\n\n";
} else {
    [$penyakit, $rules] = [$penyakitJurnal, $ruleJurnal];
    echo "Sumber basis pengetahuan: bobot jurnal (tertanam)\n\n";
}

/**
 * Simulasikan sesi diagnosa: jawab setiap pertanyaan mesin sampai selesai.
 * @return array{0: array, 1: list<string>} [hasil akhir, urutan gejala yang ditanyakan]
 */
function simulasi(array $penyakit, array $rules, array $gejalaYa, bool $lengkapi = LENGKAPI_GEJALA_TERBUKTI): array
{
    $jawaban = [];
    $ditanya = [];
    for ($batas = 0; $batas < 100; $batas++) {
        $langkah = telusuri($penyakit, $rules, $jawaban, $lengkapi);
        if ($langkah['status'] === 'selesai') {
            return [$langkah, $ditanya];
        }
        $kode = $langkah['gejala'];
        if (isset($jawaban[$kode])) {
            throw new RuntimeException("Gejala $kode ditanya dua kali");
        }
        $ditanya[] = $kode;
        $jawaban[$kode] = in_array($kode, $gejalaYa, true) ? 1 : 0;
    }
    throw new RuntimeException('Penelusuran tidak berhenti');
}

$gagal = 0;
function cek(bool $kondisi, string $pesan): void
{
    global $gagal;
    echo ($kondisi ? '  [LULUS] ' : '  [GAGAL] ') . $pesan . "\n";
    if (!$kondisi) {
        $gagal++;
    }
}

function ringkas(array $hasil, array $ditanya): string
{
    $u = $hasil['utama'];
    return sprintf('%s | %s %d%% | %d pertanyaan: %s',
        $hasil['terbukti'] ? 'TERBUKTI' : 'tidak terbukti',
        $u['nama'] ?? '-', $u['persen'] ?? 0, count($ditanya), implode(' ', $ditanya));
}

/* ---------- Kasus utama jurnal ---------- */
$kasusUtama = [
    1 => ['ya' => ['G10', 'G1', 'G7', 'G8', 'G9'],      'harapan' => 'P1'],
    2 => ['ya' => ['G1', 'G8', 'G12', 'G13'],           'harapan' => 'P2'],
    3 => ['ya' => ['G1', 'G8', 'G9', 'G11'],            'harapan' => 'P3'],
    4 => ['ya' => ['G1', 'G2', 'G3', 'G4', 'G5', 'G6'], 'harapan' => 'P4'],
];

echo "Kasus utama (1 sampai 4)\n";
$hasilUtama = [];
foreach ($kasusUtama as $no => $k) {
    [$hasil, $ditanya] = simulasi($penyakit, $rules, $k['ya']);
    $hasilUtama[$no] = [$hasil, $ditanya];
    echo "  Kasus $no: " . ringkas($hasil, $ditanya) . "\n";
    cek($hasil['terbukti'] && $hasil['utama']['kode'] === $k['harapan'], "kasus $no terbukti sebagai {$k['harapan']}");
}

/* ---------- Jalur penalaran sesuai contoh di PRD ---------- */
echo "\nJalur penalaran sesuai PRD\n";
[$h1, $t1] = $hasilUtama[1];
cek($t1 === ['G10', 'G1', 'G9'], 'kasus 1: ditanya Widal, Demam, Lemah (bobot terbesar dulu), lalu berhenti');
cek($h1['utama']['persen'] === 85, 'kasus 1: Tipes terbukti dengan CF 85%');
cek(array_column($h1['hipotesis'], 'status', 'kode') === ['P1' => STATUS_TERBUKTI, 'P2' => STATUS_BELUM, 'P3' => STATUS_BELUM, 'P4' => STATUS_BELUM],
    'kasus 1: hipotesis lain tidak ditelusuri');

[$h2, $t2] = $hasilUtama[2];
$tipes2 = $h2['hipotesis'][0];
cek($tipes2['status'] === STATUS_GUGUR && $tipes2['diperiksa'] === ['G10'] && $tipes2['sisa_maks'] === 60,
    'kasus 2: Tipes gugur setelah 1 pertanyaan (sisa bobot 0,60 < 0,80)');
cek($t2 === ['G10', 'G12', 'G1', 'G13'] && $h2['utama']['persen'] === 90,
    'kasus 2: DBD terbukti setelah bintik merah, demam, mual muntah (MB 0,90)');

/* ---------- Sifat backward chaining ---------- */
echo "\nSifat backward chaining\n";
[$h4, $t4] = $hasilUtama[4];
cek(count($t4) === count(array_unique($t4)), 'tidak ada gejala yang ditanya dua kali');
// Widal Ya, demam Tidak: Tipes gugur, lalu DBD memakai jawaban demam yang sudah ada tanpa bertanya lagi.
[$hUlang, $tUlang] = simulasi($penyakit, $rules, ['G10', 'G12', 'G13']);
$demamDbd = array_values(array_filter($hUlang['jejak'], fn ($j) => $j['goal'] === 'P2' && $j['gejala'] === 'G1'));
cek(count(array_keys($tUlang, 'G1')) === 1 && $demamDbd && $demamDbd[0]['sumber'] === 'diketahui',
    'demam yang sudah dijawab dipakai ulang oleh hipotesis berikutnya tanpa ditanya lagi');
cek(max(array_map(fn ($k) => count(simulasi($penyakit, $rules, $k['ya'])[1]), $kasusUtama)) < 13,
    'semua kasus utama selesai dengan kurang dari 13 pertanyaan');

[$nol, $tNol] = simulasi($penyakit, $rules, []);
cek(!$nol['terbukti'] && $nol['utama'] === null, 'semua jawaban Tidak: tidak ada yang terbukti dan tidak ada indikasi');
echo "    (" . count($tNol) . " pertanyaan: " . implode(' ', $tNol) . ")\n";

[$lemah] = simulasi($penyakit, $rules, ['G1', 'G9']);
cek(!$lemah['terbukti'] && $lemah['utama']['kode'] === 'P3' && $lemah['utama']['label'] === LABEL_LEMAH,
    'demam + lemas saja: semua gugur, Campak (MB 0,50) jadi indikasi lemah');

[$penuh, $tPenuh] = simulasi($penyakit, $rules, $kasusUtama[1]['ya'], true);
cek($penuh['utama']['persen'] === 100 && count($tPenuh) === 5, 'opsi lengkapi gejala: kasus 1 jadi Tipes 100% dengan 5 pertanyaan');

/* ---------- Perubahan oleh admin ---------- */
echo "\nPerubahan basis pengetahuan oleh admin\n";
$ruleUbah = array_map(static function (array $r): array {
    if ($r['kode_penyakit'] === 'P1' && $r['kode_gejala'] === 'G9') {
        $r['bobot_gejala'] = .02;   // admin menurunkan bobot lemah letih lesu pada Tipes
    }
    return $r;
}, $ruleJurnal);
[$ubah, $tUbah] = simulasi($penyakitJurnal, $ruleUbah, $kasusUtama[1]['ya']);
cek($ubah['utama']['kode'] === 'P1' && $tUbah === ['G10', 'G1', 'G8'] && $ubah['utama']['persen'] === 83,
    'bobot G9 Tipes diubah 0,10 -> 0,02: urutan pertanyaan dan CF ikut berubah');

[$kosong] = simulasi(['X' => ['nama' => 'X', 'bobot' => .5]], [], ['G1']);
cek(!$kosong['terbukti'], 'hipotesis tanpa rule langsung gugur');

/* ---------- Tabel 4 jurnal (15 kasus) ---------- */
// Format: no => [label pakar, gejala yang dijawab Ya]. Gejala lain dianggap Tidak.
// Kasus 1-4 sama dengan kasus utama di atas, kasus 5-15 dari Tabel 4 jurnal.
$kodePakar = ['Tipes' => 'P1', 'DBD' => 'P2', 'Campak' => 'P3', 'Diare' => 'P4'];
$kasusJurnal = [
    1  => ['Tipes',  $kasusUtama[1]['ya']],
    2  => ['DBD',    $kasusUtama[2]['ya']],
    3  => ['Campak', $kasusUtama[3]['ya']],
    4  => ['Diare',  $kasusUtama[4]['ya']],
    5  => ['Tipes',  ['G1', 'G3', 'G6', 'G9', 'G10']],
    6  => ['Diare',  ['G2', 'G3', 'G4', 'G5']],
    7  => ['DBD',    ['G1', 'G9', 'G12', 'G13']],
    8  => ['Tipes',  ['G4', 'G7', 'G9', 'G10']],
    9  => ['Campak', ['G9', 'G11', 'G13']],
    10 => ['Tipes',  ['G4', 'G8', 'G9']],
    11 => ['Diare',  ['G2', 'G3', 'G4', 'G6']],
    12 => ['Campak', ['G4', 'G5', 'G9', 'G11']],
    13 => ['Campak', ['G1', 'G2', 'G3', 'G10', 'G11']],
    14 => ['Diare',  ['G1', 'G2', 'G4', 'G8', 'G9', 'G11']],
    15 => ['Tipes',  ['G1', 'G4', 'G6', 'G9', 'G13']],
];

// Hasil yang diharapkan dengan LENGKAPI_GEJALA_TERBUKTI = false:
// [kode penyakit terbukti atau null, persen jika terbukti, jumlah pertanyaan].
// MB indikasi lemah pada kasus tidak terbukti sengaja tidak dicek.
$harapanJurnal = [
    1  => ['P1', 85, 3],
    2  => ['P2', 90, 4],
    3  => ['P3', 80, 5],
    4  => ['P4', 75, 8],
    5  => ['P1', 85, 3],
    6  => ['P4', 75, 7],
    7  => ['P2', 90, 4],
    8  => [null, null, 6],
    9  => [null, null, 7],
    10 => [null, null, 6],
    11 => [null, null, 9],
    12 => [null, null, 9],
    13 => [null, null, 10],
    14 => ['P3', 80, 5],
    15 => [null, null, 7],
];

echo "\nTabel 4 jurnal (" . count($kasusJurnal) . " kasus)\n";
$rekap = ['cocok' => 0, 'salah' => 0, 'tidak terbukti' => 0];
foreach ($kasusJurnal as $no => [$labelPakar, $ya]) {
    [$hasil, $ditanya] = simulasi($penyakit, $rules, $ya, false);
    $u        = $hasil['utama'];
    $kategori = !$hasil['terbukti'] ? 'tidak terbukti' : ($u['kode'] === $kodePakar[$labelPakar] ? 'cocok' : 'salah');
    $rekap[$kategori]++;

    $sistem = $hasil['terbukti']
        ? sprintf('%s terbukti %d%%', $u['nama'], $u['persen'])
        : 'tidak terbukti' . ($u ? sprintf(' (indikasi lemah %s %d%%)', $u['nama'], $u['persen']) : '');
    printf("  Kasus %2d: pakar %-6s | %-42s | %2d tanya: %s -> %s\n",
        $no, $labelPakar, $sistem, count($ditanya), implode(' ', $ditanya), strtoupper($kategori));

    [$hKode, $hPersen, $hTanya] = $harapanJurnal[$no];
    $aktual = [$hasil['terbukti'] ? $u['kode'] : null, $hasil['terbukti'] ? $u['persen'] : null, count($ditanya)];
    if ($aktual !== [$hKode, $hPersen, $hTanya]) {
        cek(false, sprintf('kasus %d beda dari harapan: diharapkan %s %s%% %d tanya, didapat %s %s%% %d tanya',
            $no, $hKode ?? 'tidak terbukti', $hPersen ?? '-', $hTanya, $aktual[0] ?? 'tidak terbukti', $aktual[1] ?? '-', $aktual[2]));
    }
}
printf("  Rekap: %d cocok, %d salah, %d tidak terbukti dari %d kasus\n",
    $rekap['cocok'], $rekap['salah'], $rekap['tidak terbukti'], count($kasusJurnal));
cek($rekap === ['cocok' => 7, 'salah' => 1, 'tidak terbukti' => 7], 'rekap 15 kasus: 7 cocok, 1 salah, 7 tidak terbukti');

echo "\n" . ($gagal === 0 ? "Semua uji lulus.\n" : "$gagal uji gagal.\n");
exit($gagal === 0 ? 0 : 1);
