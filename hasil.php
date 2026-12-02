<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/inferensi.php';
require_once __DIR__ . '/includes/hasil_view.php';

$pengguna = wajib_login('pasien');
$pdo      = db();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$id) {
    halaman_tidak_ditemukan('Diagnosa tidak ditemukan.');
}

// Pasien hanya boleh melihat diagnosa miliknya sendiri.
$st = $pdo->prepare('SELECT * FROM diagnosa WHERE id_diagnosa = ? AND id_user = ?');
$st->execute([$id, $pengguna['id']]);
$diagnosa = $st->fetch();
if (!$diagnosa) {
    halaman_tidak_ditemukan('Diagnosa tidak ditemukan.');
}

$judul = 'Hasil diagnosa';
$aktif = 'riwayat';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
    <div>
        <h1>Hasil diagnosa</h1>
    </div>
    <div class="actions">
        <a class="btn btn-ghost" href="<?= e(url('riwayat.php')) ?>">Lihat riwayat</a>
        <a class="btn btn-primary" href="<?= e(url('diagnosa.php')) ?>">Diagnosa ulang</a>
    </div>
</div>

<?php tampilkan_hasil($pdo, $diagnosa); ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
