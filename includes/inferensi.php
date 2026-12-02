<?php
declare(strict_types=1);

/*
 * Mesin inferensi: BACKWARD CHAINING + CERTAINTY FACTOR.
 *
 * Penalaran dimulai dari tujuan (goal), bukan dari fakta:
 *   1. Hipotesis diperiksa berurutan: P1, P2, P3, P4.
 *   2. Untuk goal aktif, premis (gejala di rule-nya) ditelusuri dari bobot terbesar.
 *   3. Gejala yang sudah pernah dijawab dipakai lagi tanpa bertanya ulang.
 *      Gejala yang belum diketahui ditanyakan ke pasien -> mesin berhenti dan menunggu jawaban.
 *   4. Jawaban Ya menambah MB sebesar bobot gejala.
 *   5. MB >= bobot penyakit (ambang)             -> hipotesis TERBUKTI, penelusuran selesai.
 *   6. MB + sisa bobot premis yang belum dicek < ambang -> hipotesis GUGUR, pindah ke goal berikutnya.
 *   7. Semua gugur -> tidak ada yang terbukti; MB tertinggi ditampilkan sebagai indikasi lemah.
 *
 *   CF(P) = MB(P,E) - MD(P,E) = jumlah( w_i * x_i ),  MD = 0 karena jawaban hanya Ya/Tidak.
 *
 * Fungsi telusuri() tidak menyimpan state: setiap kali dipanggil, penelusuran diulang dari
 * goal pertama memakai jawaban yang sudah terkumpul. Hasilnya selalu sama untuk jawaban yang
 * sama, jadi mudah diuji dan dijelaskan. Bobot dihitung dalam perseratus (0,35 -> 35) supaya
 * perbandingan dengan ambang tidak terganggu galat floating point.
 */

const LABEL_KUAT  = 'Kemungkinan besar';
const LABEL_LEMAH = 'Indikasi lemah';
const LABEL_NOL   = 'Tidak ada indikasi';

const STATUS_TERBUKTI = 'Terbukti';
const STATUS_GUGUR    = 'Gugur';
const STATUS_BELUM    = 'Tidak dicek';

/**
 * false: berhenti bertanya begitu hipotesis terbukti (langkah 6 PRD, kasus 1 = Tipes 85%).
 * true : sisa gejala milik goal yang terbukti tetap ditanyakan agar CF penuh (kasus 1 = 100%).
 */
const LENGKAPI_GEJALA_TERBUKTI = false;

/**
 * Jalankan backward chaining dengan jawaban yang sudah diketahui.
 *
 * @param array<string, array{nama: string, bobot: float}> $penyakit  hipotesis, sesuai urutan pemeriksaan
 * @param list<array{kode_penyakit: string, kode_gejala: string, bobot_gejala: float|string}> $rules
 * @param array<string, int> $jawaban  kode_gejala => 1 (Ya) / 0 (Tidak), urut sesuai waktu dijawab
 * @return array Salah satu dari:
 *   ['status' => 'tanya',   'gejala' => kode, 'goal' => hipotesis aktif, 'jejak' => [...], 'nomor' => int, 'jumlah_hipotesis' => int]
 *   ['status' => 'selesai', 'terbukti' => bool, 'utama' => ?hipotesis, 'hipotesis' => [...], 'jejak' => [...], 'jumlah_pertanyaan' => int]
 */
function telusuri(array $penyakit, array $rules, array $jawaban, bool $lengkapi = LENGKAPI_GEJALA_TERBUKTI): array
{
    // Premis tiap hipotesis, diurutkan dari bobot terbesar (seri: urut kode gejala).
    $premis = [];
    foreach ($rules as $r) {
        $premis[(string) $r['kode_penyakit']][] = [
            'kode'  => (string) $r['kode_gejala'],
            'bobot' => (int) round((float) $r['bobot_gejala'] * 100),
        ];
    }
    foreach ($premis as &$daftar) {
        usort($daftar, static fn (array $a, array $b): int => $b['bobot'] <=> $a['bobot'] ?: strnatcmp($a['kode'], $b['kode']));
    }
    unset($daftar);

    $hipotesis    = [];
    $jejak        = [];
    $sudahDipakai = [];   // gejala yang sudah muncul di penelusuran (untuk menandai "sudah diketahui")
    $terbukti     = null;
    $urutan       = 0;

    foreach ($penyakit as $kode => $p) {
        $kode   = (string) $kode;
        $daftar = $premis[$kode] ?? [];
        $h = [
            'kode'        => $kode,
            'nama'        => $p['nama'],
            'urutan'      => ++$urutan,
            'ambang'      => (int) round((float) $p['bobot'] * 100),
            'mb'          => 0,
            'sisa_maks'   => null,
            'cocok'       => [],
            'diperiksa'   => [],
            'jumlah_rule' => count($daftar),
            'status'      => STATUS_BELUM,
        ];

        // Satu hipotesis sudah terbukti: goal berikutnya tidak perlu ditelusuri.
        if ($terbukti !== null) {
            $hipotesis[] = $h;
            continue;
        }

        $sisa = array_sum(array_column($daftar, 'bobot'));
        $i    = 0;

        while (true) {
            $cukup = $h['mb'] > 0 && $h['mb'] >= $h['ambang'];

            if ($cukup && (!$lengkapi || $i >= count($daftar))) {
                $h['status'] = STATUS_TERBUKTI;
                break;
            }
            if (!$cukup && ($h['mb'] + $sisa < $h['ambang'] || $i >= count($daftar))) {
                $h['status']    = STATUS_GUGUR;
                $h['sisa_maks'] = $h['mb'] + $sisa;
                break;
            }

            $g = $daftar[$i];

            // Premis belum diketahui: tanyakan ke pasien.
            if (!array_key_exists($g['kode'], $jawaban)) {
                return [
                    'status'           => 'tanya',
                    'gejala'           => $g['kode'],
                    'goal'             => format_hipotesis($h),
                    'jejak'            => $jejak,
                    'nomor'            => count($sudahDipakai) + 1,
                    'jumlah_hipotesis' => count($penyakit),
                ];
            }

            // Premis sudah diketahui: pakai jawabannya.
            $x = $jawaban[$g['kode']] === 1 ? 1 : 0;
            $sisa -= $g['bobot'];
            $i++;
            if ($x === 1) {
                $h['mb'] += $g['bobot'];
                $h['cocok'][] = $g['kode'];
            }
            $h['diperiksa'][] = $g['kode'];

            $jejak[] = [
                'goal'    => $kode,
                'gejala'  => $g['kode'],
                'bobot'   => $g['bobot'],
                'jawaban' => $x,
                'sumber'  => isset($sudahDipakai[$g['kode']]) ? 'diketahui' : 'ditanya',
                'mb'      => min(100, $h['mb']),
            ];
            $sudahDipakai[$g['kode']] = true;
        }

        $hipotesis[] = $h;
        if ($h['status'] === STATUS_TERBUKTI) {
            $terbukti = $h;
        }
    }

    // Tidak ada yang terbukti: ambil MB tertinggi sebagai indikasi lemah.
    $utama = $terbukti;
    if ($utama === null) {
        foreach ($hipotesis as $h) {
            if ($h['mb'] > 0 && ($utama === null || [$h['mb'], count($h['cocok'])] > [$utama['mb'], count($utama['cocok'])])) {
                $utama = $h;
            }
        }
    }

    return [
        'status'            => 'selesai',
        'terbukti'          => $terbukti !== null,
        'utama'             => $utama ? format_hipotesis($utama) : null,
        'hipotesis'         => array_map('format_hipotesis', $hipotesis),
        'jejak'             => $jejak,
        'jumlah_pertanyaan' => count($sudahDipakai),
    ];
}

/** Lengkapi data hipotesis dengan persen, CF, dan label untuk ditampilkan. */
function format_hipotesis(array $h): array
{
    $persen = min(100, $h['mb']);
    $h['persen']         = $persen;
    $h['cf']             = $persen / 100;
    $h['bobot_penyakit'] = $h['ambang'] / 100;
    $h['label']          = $h['status'] === STATUS_TERBUKTI ? LABEL_KUAT : ($persen > 0 ? LABEL_LEMAH : LABEL_NOL);
    return $h;
}

/**
 * Muat basis pengetahuan dari database.
 * @return array{0: array<string, array{nama: string, bobot: float}>, 1: list<array>, 2: array<string, array{nama: string, pertanyaan: string}>}
 *         [penyakit (urut kode), rules, gejala]
 */
function muat_basis_pengetahuan(PDO $pdo): array
{
    $penyakit = [];
    foreach ($pdo->query('SELECT kode_penyakit, nama_penyakit, bobot_penyakit FROM penyakit ORDER BY ' . urut_kode('kode_penyakit')) as $p) {
        $penyakit[$p['kode_penyakit']] = ['nama' => $p['nama_penyakit'], 'bobot' => (float) $p['bobot_penyakit']];
    }

    $rules = $pdo->query('SELECT kode_penyakit, kode_gejala, bobot_gejala FROM `rule`')->fetchAll();

    $gejala = [];
    foreach ($pdo->query('SELECT kode_gejala, nama_gejala, pertanyaan FROM gejala ORDER BY ' . urut_kode('kode_gejala')) as $g) {
        $gejala[$g['kode_gejala']] = ['nama' => $g['nama_gejala'], 'pertanyaan' => $g['pertanyaan']];
    }

    return [$penyakit, $rules, $gejala];
}

/**
 * Simpan hasil penelusuran yang sudah selesai beserta semua jawaban dalam satu transaksi.
 *
 * @param array $hasil   keluaran telusuri() dengan status 'selesai'
 * @param array<string, int> $jawaban  jawaban pasien, urut waktu dijawab
 * @param array<string, array{nama: string}> $gejala
 * @return int id_diagnosa baru
 */
function simpan_diagnosa(PDO $pdo, int $idUser, array $hasil, array $jawaban, array $gejala): int
{
    $namaGejala = [];
    foreach ($jawaban as $kode => $_) {
        if (isset($gejala[$kode])) {
            $namaGejala[$kode] = $gejala[$kode]['nama'];
        }
    }

    // Snapshot penelusuran supaya riwayat tetap sama walau bobot/rule diubah kemudian.
    $ringkasan = json_encode([
        'metode'            => 'backward_chaining',
        'dugaan'            => $hasil['dugaan'] ?? null,
        'terbukti'          => $hasil['terbukti'],
        'utama'             => $hasil['utama'],
        'hipotesis'         => $hasil['hipotesis'],
        'jejak'             => $hasil['jejak'],
        'jumlah_pertanyaan' => $hasil['jumlah_pertanyaan'],
        'gejala'            => $namaGejala,
    ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

    $utama = $hasil['utama'];

    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare('INSERT INTO diagnosa (id_user, kode_penyakit, nilai_cf, ringkasan) VALUES (?, ?, ?, ?)');
        $st->execute([
            $idUser,
            $hasil['terbukti'] ? $utama['kode'] : null,     // hanya penyakit terbukti yang jadi hasil utama
            number_format($utama['cf'] ?? 0, 2, '.', ''),
            $ringkasan,
        ]);
        $idDiagnosa = (int) $pdo->lastInsertId();

        $st = $pdo->prepare('INSERT INTO detail_diagnosa (id_diagnosa, kode_gejala, jawaban) VALUES (?, ?, ?)');
        foreach ($jawaban as $kode => $x) {
            if (isset($gejala[$kode])) {
                $st->execute([$idDiagnosa, $kode, $x]);
            }
        }

        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }

    return $idDiagnosa;
}

/**
 * Jalankan kuesioner terstruktur (minimal 20 pertanyaan):
 * - 10 pertanyaan awal (G1-G10): gejala umum/tergabung di beberapa penyakit.
 * - Pertanyaan selanjutnya (G11+): gejala pemecah yang diurutkan mulai dari
 *   penyakit dengan skor sementara tertinggi (atau dugaan awal bila seri).
 *
 * @param array<string, array{nama: string, bobot: float}> $penyakit
 * @param list<array{kode_penyakit: string, kode_gejala: string, bobot_gejala: float|string}> $rules
 * @param array<string, array{nama: string, pertanyaan: string}> $gejala
 * @param array<string, int> $jawaban
 */
function telusuri_kuesioner(array $penyakit, array $rules, array $gejala, array $jawaban, string $dugaan = ''): array
{
    $premis = [];
    foreach ($rules as $r) {
        $premis[(string) $r['kode_penyakit']][] = [
            'kode'  => (string) $r['kode_gejala'],
            'bobot' => (int) round((float) $r['bobot_gejala'] * 100),
        ];
    }
    foreach ($premis as &$daftar) {
        usort($daftar, static fn (array $a, array $b): int => $b['bobot'] <=> $a['bobot'] ?: strnatcmp($a['kode'], $b['kode']));
    }
    unset($daftar);

    // Hitung skor sementara tiap penyakit berdasarkan jawaban yang sudah terkumpul.
    $skorSementara = [];
    $urutan        = 0;
    foreach ($penyakit as $kode => $p) {
        $kode   = (string) $kode;
        $daftar = $premis[$kode] ?? [];
        $mb     = 0;
        $cocok  = [];
        $diperiksa = [];
        foreach ($daftar as $g) {
            if (array_key_exists($g['kode'], $jawaban)) {
                $diperiksa[] = $g['kode'];
                if ($jawaban[$g['kode']] === 1) {
                    $mb += $g['bobot'];
                    $cocok[] = $g['kode'];
                }
            }
        }
        $skorSementara[$kode] = [
            'kode'        => $kode,
            'nama'        => $p['nama'],
            'urutan'      => ++$urutan,
            'ambang'      => (int) round((float) $p['bobot'] * 100),
            'mb'          => $mb,
            'sisa_maks'   => $mb,
            'cocok'       => $cocok,
            'diperiksa'   => $diperiksa,
            'jumlah_rule' => count($daftar),
            'status'      => ($mb > 0 && $mb >= (int) round((float) $p['bobot'] * 100)) ? STATUS_TERBUKTI : STATUS_GUGUR,
        ];
    }

    // Urutkan penyakit berdasarkan skor tertinggi -> jumlah cocok -> dugaan awal -> urutan kode.
    $peringkat = array_values($skorSementara);
    usort($peringkat, static function (array $a, array $b) use ($dugaan): int {
        return $b['mb'] <=> $a['mb']
            ?: count($b['cocok']) <=> count($a['cocok'])
            ?: ($b['kode'] === $dugaan ? 1 : 0) <=> ($a['kode'] === $dugaan ? 1 : 0)
            ?: $a['urutan'] <=> $b['urutan'];
    });

    // Tentukan pertanyaan berikutnya.
    $semuaKode = array_keys($gejala);
    $kodeUmum  = array_slice($semuaKode, 0, 10);
    $nextKode  = null;

    // Fase 1: 10 pertanyaan awal (gejala tergabung).
    foreach ($kodeUmum as $kg) {
        if (!array_key_exists($kg, $jawaban)) {
            $nextKode = $kg;
            break;
        }
    }

    // Fase 2: setelah pertanyaan awal terjawab, pecah ke gejala spesifik penyakit terdepan.
    if ($nextKode === null) {
        foreach ($peringkat as $p) {
            foreach ($premis[$p['kode']] ?? [] as $item) {
                $kg = $item['kode'];
                if (isset($gejala[$kg]) && !array_key_exists($kg, $jawaban)) {
                    $nextKode = $kg;
                    break 2;
                }
            }
        }
        // Cadangan bila ada gejala tambahan yang belum masuk rule.
        if ($nextKode === null) {
            foreach ($semuaKode as $kg) {
                if (!array_key_exists($kg, $jawaban)) {
                    $nextKode = $kg;
                    break;
                }
            }
        }
    }

    if ($nextKode !== null) {
        return [
            'status'    => 'tanya',
            'gejala'    => $nextKode,
            'nomor'     => count($jawaban) + 1,
            'total'     => count($semuaKode),
            'fase'      => count($jawaban) < count($kodeUmum) ? 1 : 2,
            'peringkat' => array_map('format_hipotesis', $peringkat),
            'terdepan'  => format_hipotesis($peringkat[0]),
        ];
    }

    // Semua pertanyaan kuesioner selesai: susun hasil akhir dan jejak tiap hipotesis.
    $hipotesis = [];
    $jejak     = [];
    foreach ($penyakit as $kode => $_) {
        $kode = (string) $kode;
        $h    = $skorSementara[$kode];
        $mbJalan = 0;
        foreach ($premis[$kode] ?? [] as $item) {
            $kg = $item['kode'];
            if (!array_key_exists($kg, $jawaban)) {
                continue;
            }
            $x = $jawaban[$kg] === 1 ? 1 : 0;
            if ($x === 1) {
                $mbJalan += $item['bobot'];
            }
            $jejak[] = [
                'goal'    => $kode,
                'gejala'  => $kg,
                'bobot'   => $item['bobot'],
                'jawaban' => $x,
                'sumber'  => 'ditanya',
                'mb'      => min(100, $mbJalan),
            ];
        }
        $hipotesis[] = format_hipotesis($h);
    }

    $utamaRaw = $peringkat[0] ?? null;
    $utama    = ($utamaRaw && $utamaRaw['mb'] > 0) ? format_hipotesis($utamaRaw) : null;
    $terbukti = $utama !== null && $utama['status'] === STATUS_TERBUKTI;

    return [
        'status'            => 'selesai',
        'dugaan'            => $dugaan !== '' ? $dugaan : null,
        'terbukti'          => $terbukti,
        'utama'             => $utama,
        'hipotesis'         => $hipotesis,
        'jejak'             => $jejak,
        'jumlah_pertanyaan' => count($jawaban),
    ];
}
