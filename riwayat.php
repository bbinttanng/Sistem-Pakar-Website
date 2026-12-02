<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/inferensi.php';
require_once __DIR__ . '/includes/hasil_view.php';

$pengguna = wajib_login('pasien');

$st = db()->prepare('SELECT id_diagnosa, tanggal, ringkasan FROM diagnosa WHERE id_user = ? ORDER BY tanggal DESC, id_diagnosa DESC');
$st->execute([$pengguna['id']]);
$riwayat = $st->fetchAll();

$judul = 'Riwayat diagnosa';
$aktif = 'riwayat';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
    <div>
        <h1>Riwayat diagnosa</h1>
        <p class="muted">Semua pemeriksaan yang pernah Anda lakukan, terbaru di atas.</p>
    </div>
    <a class="btn btn-primary" href="<?= e(url('diagnosa.php')) ?>">Diagnosa baru</a>
</div>

<?php if (!$riwayat): ?>
    <div class="card empty">
        <h2>Belum ada riwayat</h2>
        <p>Hasil setiap diagnosa akan tersimpan di sini.</p>
        <a class="btn btn-primary" href="<?= e(url('diagnosa.php')) ?>">Mulai diagnosa pertama</a>
    </div>
<?php else: ?>
    <div class="table-wrap">
        <table>
            <thead>
            <tr>
                <th>Tanggal</th>
                <th>Hasil utama</th>
                <th class="num">Kepastian</th>
                <th>Label</th>
                <th><span class="sr-only">Aksi</span></th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($riwayat as $r): $h = ringkas_hasil($r); ?>
                <tr>
                    <td><?= e(format_tanggal($r['tanggal'])) ?></td>
                    <td><strong><?= e($h['nama']) ?></strong></td>
                    <td class="num"><?= $h['persen'] ?>%</td>
                    <td><span class="badge <?= e(kelas_label($h['label'])) ?>"><?= e($h['label']) ?></span></td>
                    <td class="num"><a class="btn btn-ghost btn-sm" href="<?= e(url('hasil.php?id=' . (int) $r['id_diagnosa'])) ?>">Detail</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
