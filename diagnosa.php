<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/inferensi.php';

$pengguna = wajib_login('pasien');
$pdo      = db();

[$penyakit, $rules, $gejala] = muat_basis_pengetahuan($pdo);

// Muat deskripsi singkat untuk kartu pilihan dugaan awal.
$deskripsiPenyakit = [];
foreach ($pdo->query('SELECT kode_penyakit, deskripsi FROM penyakit') as $row) {
    $deskripsiPenyakit[$row['kode_penyakit']] = (string) ($row['deskripsi'] ?? '');
}

/*
 * Sesi kuesioner diagnosa:
 * - dugaan : kode penyakit dugaan awal pasien (P1..P4)
 * - jawaban: array kode_gejala => 1/0 urut waktu dijawab
 */
$sesi = $_SESSION['diagnosa'] ?? null;
if (
    !is_array($sesi)
    || ($sesi['id_user'] ?? null) !== $pengguna['id']
    || !is_array($sesi['jawaban'] ?? null)
) {
    $sesi = ['id_user' => $pengguna['id'], 'dugaan' => '', 'jawaban' => []];
}
$dugaan = (string) ($sesi['dugaan'] ?? '');
if ($dugaan !== '' && !isset($penyakit[$dugaan])) {
    $dugaan = '';
}
$sesi['dugaan']  = $dugaan;
$sesi['jawaban'] = array_intersect_key($sesi['jawaban'], $gejala);

$simpan = static function (array $sesi): void {
    $_SESSION['diagnosa'] = $sesi;
};

$selesaikan = static function (array $hasil, array $sesi) use ($pdo, $pengguna, $gejala): void {
    try {
        $id = simpan_diagnosa($pdo, $pengguna['id'], $hasil, $sesi['jawaban'], $gejala);
    } catch (Throwable $e) {
        error_log('Gagal menyimpan diagnosa: ' . $e->getMessage());
        flash('error', 'Diagnosa gagal disimpan. Silakan coba lagi.');
        redirect('diagnosa.php');
    }
    unset($_SESSION['diagnosa']);
    redirect('hasil.php?id=' . $id);
};

if (is_post()) {
    cek_csrf();
    $aksi = input('aksi');

    if ($aksi === 'pilih_dugaan') {
        $kodeDugaan = input('kode_penyakit');
        if (isset($penyakit[$kodeDugaan])) {
            $sesi['dugaan']  = $kodeDugaan;
            $sesi['jawaban'] = [];
        } else {
            flash('error', 'Pilihan penyakit tidak valid.');
        }
    } elseif ($aksi === 'jawab') {
        if ($sesi['dugaan'] === '') {
            flash('info', 'Pilih dugaan penyakit awal terlebih dahulu.');
            redirect('diagnosa.php');
        }
        $kode    = input('gejala');
        $nilai   = input('jawaban');
        $saatIni = telusuri_kuesioner($penyakit, $rules, $gejala, $sesi['jawaban'], $sesi['dugaan']);

        if ($saatIni['status'] === 'tanya' && $saatIni['gejala'] === $kode && ($nilai === '1' || $nilai === '0')) {
            $sesi['jawaban'][$kode] = (int) $nilai;
        } else {
            flash('info', 'Pertanyaan sudah berganti. Silakan jawab pertanyaan yang tampil sekarang.');
        }
    } elseif ($aksi === 'kembali') {
        array_pop($sesi['jawaban']);
    } elseif ($aksi === 'ulang') {
        $sesi['dugaan']  = '';
        $sesi['jawaban'] = [];
    }

    $simpan($sesi);

    if ($sesi['dugaan'] !== '') {
        $hasil = telusuri_kuesioner($penyakit, $rules, $gejala, $sesi['jawaban'], $sesi['dugaan']);
        if ($hasil['status'] === 'selesai' && $sesi['jawaban'] && in_array($aksi, ['jawab', 'simpan'], true)) {
            $selesaikan($hasil, $sesi);
        }
    }
    redirect('diagnosa.php');
}

$simpan($sesi);
$langkah = $sesi['dugaan'] !== ''
    ? telusuri_kuesioner($penyakit, $rules, $gejala, $sesi['jawaban'], $sesi['dugaan'])
    : null;

$judul = 'Diagnosa';
$aktif = 'diagnosa';
require __DIR__ . '/includes/header.php';
?>
<div class="page-narrow">
    <div class="page-head">
        <div>
            <h1>Cek gejala Anda</h1>
            <p class="muted">
                <?php if ($sesi['dugaan'] === ''): ?>
                    Pilih penyakit yang paling Anda curigai terlebih dahulu, lalu jawab kuesioner <?= count($gejala) ?> pertanyaan.
                <?php else: ?>
                    10 pertanyaan awal menilai gejala umum yang sering mirip, lalu pertanyaan berikutnya memecah ke gejala khas tiap penyakit.
                <?php endif; ?>
            </p>
        </div>
    </div>

    <?php if (!$penyakit || !$rules || !$gejala): ?>
        <div class="card empty">
            <p>Basis pengetahuan belum lengkap. Hubungi admin untuk mengisi penyakit, gejala, dan rule.</p>
        </div>
    <?php elseif ($sesi['dugaan'] === ''): ?>
        <section class="card">
            <span class="eyebrow">Langkah 1 dari 2 · Dugaan awal</span>
            <h2>Kira-kira Anda merasa mengarah ke penyakit apa?</h2>
            <p class="muted">
                Pilih salah satu untuk memulai kuesioner <?= count($gejala) ?> pertanyaan.
                Sistem tetap menghitung kemungkinan keempat penyakit secara objektif dari jawaban Anda.
            </p>

            <?php
            $kartuDugaan = [
                'P2' => ['DBD', 'Demam Berdarah Dengue'],
                'P1' => ['Tipes', 'Demam Tifoid'],
                'P3' => ['Campak', 'Morbili / Rubella'],
                'P4' => ['Diare', 'Gangguan Pencernaan'],
            ];
            ?>
            <form method="post" class="dugaan-grid">
                <?= csrf_field() ?>
                <input type="hidden" name="aksi" value="pilih_dugaan">
                <?php foreach ($kartuDugaan as $kode => [$judulKartu, $subKartu]): if (!isset($penyakit[$kode])) continue; ?>
                    <button type="submit" name="kode_penyakit" value="<?= e($kode) ?>" class="dugaan-btn">
                        <strong><?= e($judulKartu) ?></strong>
                        <span class="dugaan-sub"><?= e($subKartu) ?></span>
                    </button>
                <?php endforeach; ?>
            </form>
        </section>
    <?php elseif ($langkah && $langkah['status'] === 'tanya'):
        $g      = $gejala[$langkah['gejala']];
        $persenProgress = (int) round(($langkah['nomor'] / max(1, $langkah['total'])) * 100);
        $faseTeks = $langkah['fase'] === 1
            ? 'Fase 1: Gejala umum (tergabung)'
            : 'Fase 2: Gejala pemecah (spesifik)';
    ?>
        <section class="tanya-card" aria-labelledby="teks-pertanyaan">
            <div class="tanya-meta">
                <span>Pertanyaan <?= (int) $langkah['nomor'] ?> dari <?= (int) $langkah['total'] ?></span>
                <span><?= e($faseTeks) ?></span>
            </div>

            <div class="goal">
                <span class="eyebrow">Progres kuesioner · dugaan awal: <?= e($penyakit[$sesi['dugaan']]['nama']) ?></span>
                <div class="meter" aria-hidden="true">
                    <span style="width: <?= $persenProgress ?>%"></span>
                </div>
                <span class="muted small">
                    <?php if ($langkah['nomor'] <= 7): ?>
                        Mengumpulkan gejala umum yang sering muncul bersamaan pada Tipes, DBD, Campak, dan Diare.
                    <?php elseif ($langkah['fase'] === 1): ?>
                        Mendekati pemecahan arah penyakit — sementara paling mendekati: <strong><?= e($langkah['terdepan']['nama']) ?></strong> (<?= (int) $langkah['terdepan']['persen'] ?>%).
                    <?php else: ?>
                        Mengarah ke gejala khas <strong><?= e($langkah['terdepan']['nama']) ?></strong> (<?= (int) $langkah['terdepan']['persen'] ?>%) dan pembanding penyakit lain.
                    <?php endif; ?>
                </span>
            </div>

            <h2 id="teks-pertanyaan" class="tanya-teks"><?= e($g['pertanyaan']) ?></h2>

            <form method="post" class="tanya-jawab">
                <?= csrf_field() ?>
                <input type="hidden" name="aksi" value="jawab">
                <input type="hidden" name="gejala" value="<?= e($langkah['gejala']) ?>">
                <button type="submit" name="jawaban" value="1" class="btn btn-primary btn-lg">Ya</button>
                <button type="submit" name="jawaban" value="0" class="btn btn-ghost btn-lg">Tidak</button>
            </form>

            <div class="tanya-aksi">
                <?php if ($sesi['jawaban']): ?>
                    <form method="post">
                        <?= csrf_field() ?>
                        <input type="hidden" name="aksi" value="kembali">
                        <button type="submit" class="btn btn-ghost btn-sm">Ubah jawaban sebelumnya</button>
                    </form>
                <?php endif; ?>
                <form method="post" data-confirm="Ulangi dari pilihan penyakit awal? Semua jawaban sesi ini dihapus.">
                    <?= csrf_field() ?>
                    <input type="hidden" name="aksi" value="ulang">
                    <button type="submit" class="btn btn-ghost btn-sm">Ganti dugaan awal / ulang</button>
                </form>
            </div>
        </section>

        <?php if ($sesi['jawaban']): ?>
            <details class="card penalaran" <?= $langkah['nomor'] >= 8 ? 'open' : '' ?>>
                <summary>Kecenderungan penyakit sejauh ini</summary>
                <ul class="kecenderungan-list">
                    <?php foreach ($langkah['peringkat'] as $p): ?>
                        <li class="kecenderungan-item">
                            <div class="kecenderungan-kepala">
                                <span><?= e($p['nama']) ?></span>
                                <span><?= (int) $p['persen'] ?>%</span>
                            </div>
                            <div class="meter" aria-hidden="true">
                                <span style="width: <?= (int) $p['persen'] ?>%"></span>
                                <i style="left: <?= (int) $p['ambang'] ?>%"></i>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </details>
        <?php endif; ?>
    <?php else: ?>
        <div class="card empty">
            <h2>Kuesioner selesai</h2>
            <p>Semua <?= count($gejala) ?> pertanyaan sudah dijawab.</p>
            <div class="actions" style="justify-content: center">
                <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="aksi" value="simpan">
                    <button type="submit" class="btn btn-primary" <?= $sesi['jawaban'] ? '' : 'disabled' ?>>Lihat hasil</button>
                </form>
                <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="aksi" value="ulang">
                    <button type="submit" class="btn btn-ghost">Mulai ulang</button>
                </form>
            </div>
        </div>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
