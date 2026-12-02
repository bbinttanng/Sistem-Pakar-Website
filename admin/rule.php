<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

wajib_login('admin');
$pdo = db();

$penyakit = $pdo->query('SELECT kode_penyakit, nama_penyakit, bobot_penyakit FROM penyakit ORDER BY ' . urut_kode('kode_penyakit'))->fetchAll();
$gejala   = $pdo->query('SELECT kode_gejala, nama_gejala FROM gejala ORDER BY ' . urut_kode('kode_gejala'))->fetchAll();
$kodePenyakit = array_column($penyakit, 'kode_penyakit');
$kodeGejala   = array_column($gejala, 'kode_gejala');

$errors  = [];
$kiriman = null; // isi form yang gagal divalidasi, supaya tidak hilang

if (is_post()) {
    cek_csrf();
    $kode = input('kode_penyakit');

    if (!in_array($kode, $kodePenyakit, true)) {
        flash('error', 'Penyakit tidak ditemukan.');
        redirect('admin/rule.php');
    }

    $dipilih = $_POST['gejala'] ?? [];
    $bobot   = $_POST['bobot'] ?? [];
    $dipilih = is_array($dipilih) ? $dipilih : [];
    $bobot   = is_array($bobot) ? $bobot : [];

    $baru = [];
    $kiriman = [];
    foreach ($kodeGejala as $kg) {
        $teks = is_string($bobot[$kg] ?? null) ? trim($bobot[$kg]) : '';
        $kiriman[$kg] = ['aktif' => isset($dipilih[$kg]), 'bobot' => $teks];
        if (!isset($dipilih[$kg])) {
            continue;
        }
        $nilai = parse_bobot($teks);
        if ($nilai === null || $nilai <= 0) {
            $errors[] = "Bobot $kg harus lebih dari 0 dan paling besar 1, maksimal 2 desimal.";
            continue;
        }
        $baru[$kg] = $nilai;
    }

    if (!$baru && !$errors) {
        $errors[] = 'Pilih minimal satu gejala untuk penyakit ini.';
    }

    if (!$errors) {
        $pdo->beginTransaction();
        try {
            $pdo->prepare('DELETE FROM `rule` WHERE kode_penyakit = ?')->execute([$kode]);
            $st = $pdo->prepare('INSERT INTO `rule` (kode_penyakit, kode_gejala, bobot_gejala) VALUES (?, ?, ?)');
            foreach ($baru as $kg => $nilai) {
                $st->execute([$kode, $kg, $nilai]);
            }
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            error_log('Gagal menyimpan rule: ' . $e->getMessage());
            flash('error', 'Rule gagal disimpan. Silakan coba lagi.');
            redirect('admin/rule.php?p=' . urlencode($kode));
        }

        $total = (int) round(array_sum($baru) * 100);
        flash('success', 'Rule ' . $kode . ' disimpan: ' . count($baru) . ' gejala, total bobot ' . format_bobot($total / 100) . '.');
        if ($total !== 100) {
            flash('warn', 'Total bobot gejala tidak sama dengan 1,00. CF maksimal penyakit ini menjadi ' . min($total, 100) . '%.');
        }
        redirect('admin/rule.php?p=' . urlencode($kode));
    }
}

$aktifKode = $_POST['kode_penyakit'] ?? $_GET['p'] ?? ($kodePenyakit[0] ?? '');
$aktifKode = is_string($aktifKode) && in_array($aktifKode, $kodePenyakit, true) ? $aktifKode : ($kodePenyakit[0] ?? '');
$aktifData = null;
foreach ($penyakit as $p) {
    if ($p['kode_penyakit'] === $aktifKode) {
        $aktifData = $p;
    }
}

// Semua rule untuk matriks dan form.
$matriks = [];
foreach ($pdo->query('SELECT kode_penyakit, kode_gejala, bobot_gejala FROM `rule`') as $r) {
    $matriks[$r['kode_gejala']][$r['kode_penyakit']] = (float) $r['bobot_gejala'];
}

$judul = 'Rule & bobot';
$aktif = 'rule';
$layoutAdmin = true;
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div>
        <h1>Rule &amp; bobot gejala</h1>
        <p class="muted">Centang gejala yang menjadi premis tiap penyakit dan isi bobotnya. Perubahan langsung dipakai pada diagnosa berikutnya.</p>
    </div>
</div>

<?php if (!$penyakit || !$gejala): ?>
    <div class="card empty">
        <p>Tambahkan penyakit dan gejala terlebih dahulu.</p>
    </div>
<?php else: ?>
    <nav class="tabs" aria-label="Pilih penyakit">
        <?php foreach ($penyakit as $p): ?>
            <a href="<?= e(url('admin/rule.php?p=' . urlencode($p['kode_penyakit']))) ?>"
                <?= $p['kode_penyakit'] === $aktifKode ? 'aria-current="page"' : '' ?>>
                <?= e($p['kode_penyakit']) ?> · <?= e($p['nama_penyakit']) ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <?php if ($errors): ?>
        <div class="alert alert-error" role="alert"><ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>

    <form method="post" id="form-rule" class="card" style="padding: 0; overflow: hidden" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="kode_penyakit" value="<?= e($aktifKode) ?>">
        <div style="padding: 18px 18px 6px">
            <h2 style="margin-bottom: .2em"><?= e($aktifData['nama_penyakit']) ?></h2>
            <p class="muted small">Bobot penyakit (ambang): <?= e(format_bobot($aktifData['bobot_penyakit'])) ?>.
                Ubah ambang di menu <a href="<?= e(url('admin/penyakit.php?edit=' . urlencode($aktifKode))) ?>#form">Penyakit</a>.</p>
        </div>

        <?php foreach ($gejala as $g):
            $kg     = $g['kode_gejala'];
            $simpan = $matriks[$kg][$aktifKode] ?? null;
            $cek    = $kiriman ? $kiriman[$kg]['aktif'] : $simpan !== null;
            $nilai  = $kiriman ? $kiriman[$kg]['bobot'] : ($simpan !== null ? format_bobot($simpan) : '');
        ?>
            <div class="rule-baris<?= $cek ? ' aktif' : '' ?>">
                <label>
                    <input type="checkbox" name="gejala[<?= e($kg) ?>]" value="1" <?= $cek ? 'checked' : '' ?>>
                    <span class="kode"><?= e($kg) ?></span>
                </label>
                <span><?= e($g['nama_gejala']) ?></span>
                <input type="text" name="bobot[<?= e($kg) ?>]" value="<?= e($nilai) ?>" inputmode="decimal"
                       placeholder="0,00" aria-label="Bobot <?= e($g['nama_gejala']) ?>" <?= $cek ? '' : 'disabled' ?>>
            </div>
        <?php endforeach; ?>

        <div class="rule-total">
            <span>Total bobot: <span id="total-bobot">-</span> · <span id="status-bobot"></span></span>
            <button type="submit" class="btn btn-primary">Simpan rule</button>
        </div>
    </form>

    <section style="margin-top: 28px">
        <h2>Matriks basis pengetahuan</h2>
        <div class="table-wrap">
            <table class="matriks">
                <thead>
                <tr>
                    <th>Kode</th>
                    <th>Gejala</th>
                    <?php foreach ($penyakit as $p): ?>
                        <th class="center" title="<?= e($p['nama_penyakit']) ?>"><?= e($p['kode_penyakit']) ?></th>
                    <?php endforeach; ?>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($gejala as $g): ?>
                    <tr>
                        <td><span class="kode"><?= e($g['kode_gejala']) ?></span></td>
                        <td><?= e($g['nama_gejala']) ?></td>
                        <?php foreach ($penyakit as $p): $b = $matriks[$g['kode_gejala']][$p['kode_penyakit']] ?? null; ?>
                            <td class="center"><?= $b !== null ? e(format_bobot($b)) : '<span class="muted">·</span>' ?></td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
                </tbody>
                <tfoot>
                <tr>
                    <td colspan="2">Total bobot gejala</td>
                    <?php foreach ($penyakit as $p):
                        $total = 0;
                        foreach ($matriks as $baris) {
                            $total += (int) round(($baris[$p['kode_penyakit']] ?? 0) * 100);
                        } ?>
                        <td class="center"><?= e(format_bobot($total / 100)) ?></td>
                    <?php endforeach; ?>
                </tr>
                <tr>
                    <td colspan="2">Bobot penyakit (ambang)</td>
                    <?php foreach ($penyakit as $p): ?>
                        <td class="center"><?= e(format_bobot($p['bobot_penyakit'])) ?></td>
                    <?php endforeach; ?>
                </tr>
                </tfoot>
            </table>
        </div>
    </section>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
