<?php
declare(strict_types=1);

/*
 * Tampilan hasil diagnosa, dipakai bersama oleh hasil.php (pasien)
 * dan admin/riwayat.php (detail riwayat seluruh pasien).
 */

/** Decode snapshot ringkasan diagnosa dengan nilai bawaan yang aman. */
function ringkasan_diagnosa(array $diagnosa): array
{
    $data = json_decode((string) ($diagnosa['ringkasan'] ?? ''), true);
    $data = is_array($data) ? $data : [];

    // Diagnosa lama (sebelum backward chaining) menyimpan 'peringkat' tanpa jalur penalaran.
    if (!isset($data['utama']) && is_array($data['peringkat'] ?? null)) {
        $teratas = $data['peringkat'][0] ?? null;
        $adaHasil = is_array($teratas) && ($teratas['persen'] ?? 0) > 0;
        return [
            'terbukti'          => $adaHasil && ($teratas['label'] ?? '') === LABEL_KUAT,
            'utama'             => $adaHasil ? $teratas : null,
            'hipotesis'         => [],
            'jejak'             => [],
            'jumlah_pertanyaan' => 0,   // format lama tidak mencatat jumlah pertanyaan
            'gejala'            => is_array($data['gejala_ya'] ?? null) ? $data['gejala_ya'] : [],
        ];
    }

    return [
        'dugaan'            => is_string($data['dugaan'] ?? null) ? $data['dugaan'] : null,
        'terbukti'          => (bool) ($data['terbukti'] ?? false),
        'utama'             => is_array($data['utama'] ?? null) ? $data['utama'] : null,
        'hipotesis'         => is_array($data['hipotesis'] ?? null) ? $data['hipotesis'] : [],
        'jejak'             => is_array($data['jejak'] ?? null) ? $data['jejak'] : [],
        'jumlah_pertanyaan' => (int) ($data['jumlah_pertanyaan'] ?? 0),
        'gejala'            => is_array($data['gejala'] ?? null) ? $data['gejala'] : [],
    ];
}

/** Nama, persen, dan label hasil untuk tabel riwayat. */
function ringkas_hasil(array $diagnosa): array
{
    $r = ringkasan_diagnosa($diagnosa);
    $u = $r['utama'];
    return $u
        ? ['nama' => $u['nama'], 'persen' => (int) $u['persen'], 'label' => $u['label'], 'terbukti' => $r['terbukti']]
        : ['nama' => 'Tidak ada yang cocok', 'persen' => 0, 'label' => LABEL_NOL, 'terbukti' => false];
}

function kelas_label(string $label): string
{
    return match ($label) {
        LABEL_KUAT, STATUS_TERBUKTI => 'badge-kuat',
        LABEL_LEMAH, STATUS_GUGUR   => 'badge-lemah',
        default                     => 'badge-nol',
    };
}

function tampilkan_catatan_medis(): void
{
    ?>
    <aside class="catatan-medis" role="note">
        <strong>Hasil ini bukan diagnosis dokter.</strong>
        SiPakar hanya pemeriksaan awal berdasarkan jawaban Anda. Untuk kepastian dan pengobatan,
        periksakan diri ke dokter atau fasilitas kesehatan terdekat. Segera ke IGD bila kondisi memburuk.
    </aside>
    <?php
}

/** Kalimat penjelasan kenapa sebuah hipotesis terbukti, gugur, atau tidak dicek. */
function alasan_hipotesis(array $h): string
{
    $mb     = format_bobot($h['mb'] / 100);
    $ambang = format_bobot($h['bobot_penyakit']);
    return match ($h['status']) {
        STATUS_TERBUKTI => "MB $mb mencapai ambang $ambang.",
        STATUS_GUGUR    => $h['jumlah_rule'] === 0
            ? 'Belum punya rule gejala.'
            : 'MB ' . $mb . ' + sisa bobot ' . format_bobot(((int) $h['sisa_maks'] - $h['mb']) / 100)
              . ' = paling banyak ' . format_bobot(((int) $h['sisa_maks']) / 100)
              . ", tidak mungkin mencapai ambang $ambang.",
        default         => 'Tidak perlu diperiksa karena hipotesis sebelumnya sudah terbukti.',
    };
}

/** Cetak halaman hasil satu diagnosa. */
function tampilkan_hasil(PDO $pdo, array $diagnosa): void
{
    $r         = ringkasan_diagnosa($diagnosa);
    $utama     = $r['utama'];
    $namaG     = $r['gejala'];
    $jejakGoal = [];
    foreach ($r['jejak'] as $j) {
        $jejakGoal[$j['goal']][] = $j;
    }

    $info = null;
    if ($utama) {
        $st = $pdo->prepare('SELECT deskripsi, penanganan, pencegahan FROM penyakit WHERE kode_penyakit = ?');
        $st->execute([$utama['kode']]);
        $info = $st->fetch() ?: null;
    }
    ?>
    <p class="meta">Diagnosa #<?= (int) $diagnosa['id_diagnosa'] ?> · <?= e(format_tanggal($diagnosa['tanggal'])) ?>
        <?php if ($r['jumlah_pertanyaan'] > 0): ?>· <?= $r['jumlah_pertanyaan'] ?> pertanyaan dijawab<?php endif; ?></p>

    <?php if (!$utama || (!$r['terbukti'] && (int) $utama['persen'] < 35)): ?>
        <section class="card hasil-kosong">
            <h2>Tidak cocok dengan keempat penyakit</h2>
            <p>Mungkin penyakit kamu bukan dari keempat ini, sebaiknya periksakan langsung ke dokter untuk mengetahuinya.</p>
        </section>
        <?php tampilkan_catatan_medis(); ?>
    <?php else: ?>
        <?php
        $dugaanKode = $r['dugaan'];
        $namaDugaan = null;
        if ($dugaanKode) {
            foreach ($r['hipotesis'] as $hItem) {
                if (($hItem['kode'] ?? '') === $dugaanKode) {
                    $namaDugaan = $hItem['nama'] ?? null;
                    break;
                }
            }
        }
        ?>
        <?php if ($dugaanKode && $dugaanKode !== $utama['kode']): ?>
            <div class="alert alert-info">
                <strong>Kayaknya kamu lebih cocok ke <?= e($utama['nama']) ?> deh.</strong>
                <?php if ($namaDugaan): ?>
                    Sebelumnya kamu memilih dugaan awal <?= e($namaDugaan) ?>, namun dari gejala yang dijawab hasilnya paling mengarah ke <?= e($utama['nama']) ?> (<?= (int) $utama['persen'] ?>%).
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if (!$r['terbukti']): ?>
            <div class="alert alert-warn">
                <strong>Belum ada penyakit yang terbukti penuh.</strong> Nilai tertinggi sementara adalah
                <strong><?= e($utama['nama']) ?></strong> sebagai indikasi lemah. Jika keluhan berlanjut, sebaiknya periksakan langsung ke dokter.
            </div>
        <?php endif; ?>

        <section class="hasil-hero">
            <div class="hasil-hero-teks">
                <p class="eyebrow"><?= $r['terbukti'] ? 'Hipotesis terbukti' : 'Indikasi terkuat' ?></p>
                <h2><?= e($utama['nama']) ?></h2>
                <p>
                    <span class="badge <?= e(kelas_label($utama['label'])) ?>"><?= e($utama['label']) ?></span>
                    <span class="muted"><?= count($utama['cocok']) ?> gejala cocok · ambang <?= (int) round($utama['bobot_penyakit'] * 100) ?>%</span>
                </p>
            </div>
            <div class="skor" role="img" aria-label="Tingkat kepastian <?= (int) $utama['persen'] ?> persen"
                 style="--nilai: <?= (int) $utama['persen'] ?>">
                <span><?= (int) $utama['persen'] ?><small>%</small></span>
                <em>kepastian</em>
            </div>
        </section>

        <?php tampilkan_catatan_medis(); ?>

        <div class="grid-2">
            <section class="card">
                <h3>Gejala yang cocok</h3>
                <ul class="chips">
                    <?php foreach ($utama['cocok'] as $kode): ?>
                        <li><?= e($namaG[$kode] ?? $kode) ?></li>
                    <?php endforeach; ?>
                </ul>
                <?php if (!empty($info['deskripsi'])): ?>
                    <h3>Tentang penyakit ini</h3>
                    <p><?= e($info['deskripsi']) ?></p>
                <?php endif; ?>
            </section>

            <section class="card">
                <h3>Penanganan</h3>
                <?= $info ? teks_ke_daftar($info['penanganan']) : '<p class="muted">Data penyakit ini sudah dihapus admin.</p>' ?>
                <h3>Pencegahan</h3>
                <?= $info ? teks_ke_daftar($info['pencegahan']) : '<p class="muted">Data penyakit ini sudah dihapus admin.</p>' ?>
            </section>
        </div>
    <?php endif; ?>

    <?php if ($r['hipotesis']): ?>
        <section class="card">
            <h3>Jalur penalaran (backward chaining)</h3>
            <p class="muted small">Setiap penyakit diperiksa sebagai hipotesis secara berurutan. Gejala ditanyakan dari bobot terbesar.
                Hipotesis terbukti jika MB mencapai ambang, dan gugur jika sisa bobotnya sudah tidak mungkin mencapai ambang.</p>
            <ol class="jalur">
                <?php foreach ($r['hipotesis'] as $h): ?>
                    <li class="jalur-item jalur-<?= e(strtolower(str_replace(' ', '-', $h['status']))) ?>">
                        <div class="jalur-kepala">
                            <span><strong><?= e($h['nama']) ?></strong> <span class="muted small">ambang <?= e(format_bobot($h['bobot_penyakit'])) ?></span></span>
                            <span class="badge <?= e(kelas_label($h['status'])) ?>"><?= e($h['status']) ?></span>
                        </div>
                        <?php if (!empty($jejakGoal[$h['kode']])): ?>
                            <table class="jalur-tabel">
                                <thead><tr><th>Gejala</th><th class="num">Bobot</th><th>Jawaban</th><th class="num">MB</th></tr></thead>
                                <tbody>
                                <?php foreach ($jejakGoal[$h['kode']] as $j): ?>
                                    <tr>
                                        <td><?= e($namaG[$j['gejala']] ?? $j['gejala']) ?>
                                            <?php if ($j['sumber'] === 'diketahui'): ?><span class="muted small">(sudah diketahui)</span><?php endif; ?>
                                        </td>
                                        <td class="num"><?= e(format_bobot($j['bobot'] / 100)) ?></td>
                                        <td><?= $j['jawaban'] ? 'Ya' : 'Tidak' ?></td>
                                        <td class="num"><?= e(format_bobot($j['mb'] / 100)) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php endif; ?>
                        <p class="muted small jalur-alasan"><?= e(alasan_hipotesis($h)) ?></p>
                    </li>
                <?php endforeach; ?>
            </ol>
        </section>
    <?php endif; ?>
    <?php
}
