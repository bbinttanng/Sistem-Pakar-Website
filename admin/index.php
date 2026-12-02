<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/inferensi.php';
require_once __DIR__ . '/../includes/hasil_view.php';

wajib_login('admin');
$pdo = db();

$jmlPasien   = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'pasien'")->fetchColumn();
$jmlDiagnosa = (int) $pdo->query('SELECT COUNT(*) FROM diagnosa')->fetchColumn();
$jmlGejala   = (int) $pdo->query('SELECT COUNT(*) FROM gejala')->fetchColumn();
$jmlRule     = (int) $pdo->query('SELECT COUNT(*) FROM `rule`')->fetchColumn();

// Distribusi hasil utama per penyakit (termasuk penyakit yang belum pernah muncul).
$distribusi = $pdo->query(
    'SELECT p.kode_penyakit, p.nama_penyakit, COUNT(d.id_diagnosa) AS jumlah
       FROM penyakit p
       LEFT JOIN diagnosa d ON d.kode_penyakit = p.kode_penyakit
      GROUP BY p.kode_penyakit, p.nama_penyakit
      ORDER BY jumlah DESC, ' . urut_kode('p.kode_penyakit')
)->fetchAll();
$jmlTanpaHasil = (int) $pdo->query('SELECT COUNT(*) FROM diagnosa WHERE kode_penyakit IS NULL')->fetchColumn();
$terbanyak = ($distribusi && (int) $distribusi[0]['jumlah'] > 0) ? $distribusi[0] : null;
$maksimum  = max(1, ...array_map(fn ($d) => (int) $d['jumlah'], $distribusi ?: [['jumlah' => 0]]));

$terbaru = $pdo->query(
    'SELECT d.id_diagnosa, d.tanggal, d.ringkasan, u.nama
       FROM diagnosa d JOIN users u ON u.id_user = d.id_user
      ORDER BY d.tanggal DESC, d.id_diagnosa DESC
      LIMIT 5'
)->fetchAll();

$judul = 'Dashboard';
$aktif = 'dashboard';
$layoutAdmin = true;
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div>
        <h1>Dashboard</h1>
        <p class="muted">Ringkasan penggunaan dan basis pengetahuan.</p>
    </div>
</div>

<div class="grid-4">
    <div class="stat">
        <div class="stat-label">Pasien terdaftar</div>
        <div class="stat-nilai"><?= $jmlPasien ?></div>
    </div>
    <div class="stat">
        <div class="stat-label">Total diagnosa</div>
        <div class="stat-nilai"><?= $jmlDiagnosa ?></div>
    </div>
    <div class="stat">
        <div class="stat-label">Penyakit terbanyak</div>
        <div class="stat-nilai teks"><?= $terbanyak ? e($terbanyak['nama_penyakit']) : '-' ?></div>
        <div class="stat-sub"><?= $terbanyak ? (int) $terbanyak['jumlah'] . ' diagnosa' : 'Belum ada diagnosa' ?></div>
    </div>
    <div class="stat">
        <div class="stat-label">Basis pengetahuan</div>
        <div class="stat-nilai"><?= count($distribusi) ?> · <?= $jmlGejala ?></div>
        <div class="stat-sub">penyakit · gejala, <?= $jmlRule ?> rule</div>
    </div>
</div>

<div class="grid-2">
    <section class="card">
        <h3>Penyakit terbukti per diagnosa</h3>
        <?php if (!$distribusi): ?>
            <p class="muted">Belum ada data penyakit.</p>
        <?php else: ?>
            <ul class="distribusi">
                <?php foreach ($distribusi as $d): ?>
                    <li>
                        <span><?= e($d['nama_penyakit']) ?></span>
                        <div class="meter"><span style="width: <?= round((int) $d['jumlah'] / $maksimum * 100) ?>%"></span></div>
                        <b><?= (int) $d['jumlah'] ?></b>
                    </li>
                <?php endforeach; ?>
                <?php if ($jmlTanpaHasil): ?>
                    <li class="muted">
                        <span>Tidak terbukti</span>
                        <div class="meter"><span style="width: <?= round($jmlTanpaHasil / $maksimum * 100) ?>%; background: #b8b0a3"></span></div>
                        <b><?= $jmlTanpaHasil ?></b>
                    </li>
                <?php endif; ?>
            </ul>
        <?php endif; ?>
    </section>

    <section class="card">
        <div class="card-title">
            <h3>Diagnosa terbaru</h3>
            <a class="small" href="<?= e(url('admin/riwayat.php')) ?>">Semua riwayat</a>
        </div>
        <?php if (!$terbaru): ?>
            <p class="muted">Belum ada diagnosa.</p>
        <?php else: ?>
            <ul class="distribusi">
                <?php foreach ($terbaru as $r): $h = ringkas_hasil($r); ?>
                    <li style="grid-template-columns: minmax(0, 1fr) auto">
                        <span>
                            <a href="<?= e(url('admin/riwayat.php?id=' . (int) $r['id_diagnosa'])) ?>"><?= e($r['nama']) ?></a><br>
                            <span class="muted small"><?= e(format_tanggal($r['tanggal'])) ?></span>
                        </span>
                        <span class="badge <?= e(kelas_label($h['label'])) ?>"><?= e($h['nama']) ?> · <?= $h['persen'] ?>%</span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
