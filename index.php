<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$pdo      = db();
$penyakit = $pdo->query('SELECT kode_penyakit, nama_penyakit, deskripsi FROM penyakit ORDER BY ' . urut_kode('kode_penyakit'))->fetchAll();
$jmlGejala = (int) $pdo->query('SELECT COUNT(*) FROM gejala')->fetchColumn();
$pengguna = user_login();

$judul = 'Beranda';
$aktif = 'beranda';
require __DIR__ . '/includes/header.php';

$tujuanMulai = !$pengguna ? 'register.php' : beranda_role($pengguna['role']);
?>
<section class="hero">
    <div>
        <p class="eyebrow">Sistem pakar · backward chaining </p>
        <h1>Kenali kemungkinan penyakit dari gejala yang Anda rasakan.</h1>
        <p class="lead">
            Tipes, DBD, campak, dan diare sering diawali gejala yang mirip: demam, lemas, nafsu makan turun.
            SiPakar memeriksa satu kemungkinan penyakit sekaligus dan hanya menanyakan gejala yang dibutuhkan,
            paling banyak <?= $jmlGejala ?> pertanyaan Ya atau Tidak. Hasilnya lengkap dengan langkah penanganan.
        </p>
        <div class="actions">
            <a class="btn btn-primary btn-lg" href="<?= e(url($tujuanMulai)) ?>">
                <?= $pengguna && $pengguna['role'] === 'admin' ? 'Buka panel admin' : 'Mulai diagnosa' ?>
            </a>
            <?php if (!$pengguna): ?>
                <a class="btn btn-ghost btn-lg" href="<?= e(url('login.php')) ?>">Sudah punya akun</a>
            <?php endif; ?>
        </div>
    </div>

    <div class="hero-panel">
        <h2>Cara pakai</h2>
        <ol class="langkah">
            <li><div><strong>Buat akun</strong>Daftar dengan nama, username, dan password.</div></li>
            <li><div><strong>Jawab pertanyaan</strong>Satu per satu, sistem yang memilih gejala berikutnya.</div></li>
            <li><div><strong>Lihat hasil</strong>Penyakit yang terbukti, kepastian, dan jalur penalarannya.</div></li>
            <li><div><strong>Bandingkan</strong>Semua hasil tersimpan di riwayat Anda.</div></li>
        </ol>
    </div>
</section>

<?php if ($penyakit): ?>
    <h2 class="section-title">Penyakit yang dapat dideteksi</h2>
    <div class="grid-4">
        <?php foreach ($penyakit as $p): ?>
            <article class="card penyakit-card">
                <span class="kode"><?= e($p['kode_penyakit']) ?></span>
                <h3><?= e($p['nama_penyakit']) ?></h3>
                <p><?= e($p['deskripsi'] ?: 'Belum ada deskripsi.') ?></p>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<aside class="catatan-medis" role="note" style="margin-top: 28px">
    <strong>Bukan pengganti dokter.</strong>
    SiPakar dipakai untuk pemeriksaan awal agar Anda lebih cepat mencari pertolongan medis.
    Bila mengalami demam tinggi lebih dari 3 hari, perdarahan, muntah terus, atau tanda dehidrasi berat, segera ke fasilitas kesehatan.
</aside>

<?php require __DIR__ . '/includes/footer.php'; ?>
