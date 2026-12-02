<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/inferensi.php';
require_once __DIR__ . '/../includes/hasil_view.php';

wajib_login('admin');
$pdo = db();

$layoutAdmin = true;
$aktif = 'riwayat';

/* ---------- Detail satu diagnosa ---------- */
if (isset($_GET['id'])) {
    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $st = $pdo->prepare('SELECT d.*, u.nama, u.username FROM diagnosa d JOIN users u ON u.id_user = d.id_user WHERE d.id_diagnosa = ?');
    $st->execute([$id ?: 0]);
    $diagnosa = $st->fetch();
    if (!$diagnosa) {
        halaman_tidak_ditemukan('Diagnosa tidak ditemukan.');
    }

    $judul = 'Detail diagnosa #' . $diagnosa['id_diagnosa'];
    require __DIR__ . '/../includes/header.php';
    ?>
    <div class="page-head">
        <div>
            <h1>Detail diagnosa</h1>
            <p class="muted">Pasien: <strong><?= e($diagnosa['nama']) ?></strong> (<?= e($diagnosa['username']) ?>)</p>
        </div>
        <a class="btn btn-ghost" href="<?= e(url('admin/riwayat.php')) ?>">Kembali ke riwayat</a>
    </div>
    <?php
    tampilkan_hasil($pdo, $diagnosa);
    require __DIR__ . '/../includes/footer.php';
    exit;
}

/* ---------- Daftar riwayat dengan filter dan halaman ---------- */
$penyakit = $pdo->query('SELECT kode_penyakit, nama_penyakit FROM penyakit ORDER BY ' . urut_kode('kode_penyakit'))->fetchAll();
$filter   = is_string($_GET['penyakit'] ?? null) ? $_GET['penyakit'] : '';
$valid    = array_column($penyakit, 'kode_penyakit');
if ($filter !== '' && $filter !== '-' && !in_array($filter, $valid, true)) {
    $filter = '';
}

$where  = '';
$params = [];
if ($filter === '-') {
    $where = 'WHERE d.kode_penyakit IS NULL';
} elseif ($filter !== '') {
    $where = 'WHERE d.kode_penyakit = ?';
    $params[] = $filter;
}

$perHalaman = 20;
$st = $pdo->prepare("SELECT COUNT(*) FROM diagnosa d $where");
$st->execute($params);
$total   = (int) $st->fetchColumn();
$jmlHal  = max(1, (int) ceil($total / $perHalaman));
$halaman = min($jmlHal, max(1, (int) filter_input(INPUT_GET, 'hal', FILTER_VALIDATE_INT)));

$st = $pdo->prepare(
    "SELECT d.id_diagnosa, d.tanggal, d.ringkasan, u.nama, u.username
       FROM diagnosa d JOIN users u ON u.id_user = d.id_user
       $where
      ORDER BY d.tanggal DESC, d.id_diagnosa DESC
      LIMIT $perHalaman OFFSET " . (($halaman - 1) * $perHalaman)
);
$st->execute($params);
$riwayat = $st->fetchAll();

$tautanHal = static fn (int $h): string => url('admin/riwayat.php?' . http_build_query(array_filter(['penyakit' => $filter, 'hal' => $h > 1 ? $h : null])));

$judul = 'Riwayat diagnosa';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div>
        <h1>Riwayat diagnosa</h1>
        <p class="muted"><?= $total ?> diagnosa<?= $filter !== '' ? ' sesuai filter' : '' ?> dari seluruh pasien.</p>
    </div>
</div>

<form method="get" class="filter">
    <div class="field">
        <label for="penyakit">Filter hasil utama</label>
        <select id="penyakit" name="penyakit">
            <option value="">Semua penyakit</option>
            <?php foreach ($penyakit as $p): ?>
                <option value="<?= e($p['kode_penyakit']) ?>" <?= $filter === $p['kode_penyakit'] ? 'selected' : '' ?>><?= e($p['nama_penyakit']) ?></option>
            <?php endforeach; ?>
            <option value="-" <?= $filter === '-' ? 'selected' : '' ?>>Tidak terbukti / penyakit terhapus</option>
        </select>
    </div>
    <button type="submit" class="btn btn-ghost">Terapkan</button>
    <?php if ($filter !== ''): ?>
        <a class="btn btn-ghost" href="<?= e(url('admin/riwayat.php')) ?>">Reset</a>
    <?php endif; ?>
</form>

<div class="table-wrap">
    <table>
        <thead>
        <tr>
            <th>Tanggal</th>
            <th>Pasien</th>
            <th>Hasil utama</th>
            <th class="num">Kepastian</th>
            <th>Label</th>
            <th></th>
        </tr>
        </thead>
        <tbody>
        <?php if (!$riwayat): ?>
            <tr><td colspan="6" class="muted center">Belum ada diagnosa.</td></tr>
        <?php endif; ?>
        <?php foreach ($riwayat as $r): $h = ringkas_hasil($r); ?>
            <tr>
                <td><?= e(format_tanggal($r['tanggal'])) ?></td>
                <td><?= e($r['nama']) ?><br><span class="muted small"><?= e($r['username']) ?></span></td>
                <td><strong><?= e($h['nama']) ?></strong></td>
                <td class="num"><?= $h['persen'] ?>%</td>
                <td><span class="badge <?= e(kelas_label($h['label'])) ?>"><?= e($h['label']) ?></span></td>
                <td class="num"><a class="btn btn-ghost btn-sm" href="<?= e(url('admin/riwayat.php?id=' . (int) $r['id_diagnosa'])) ?>">Detail</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php if ($jmlHal > 1): ?>
    <nav class="pagination" aria-label="Halaman">
        <?php for ($h = 1; $h <= $jmlHal; $h++): ?>
            <?php if ($h === $halaman): ?>
                <span aria-current="page"><?= $h ?></span>
            <?php else: ?>
                <a href="<?= e($tautanHal($h)) ?>"><?= $h ?></a>
            <?php endif; ?>
        <?php endfor; ?>
    </nav>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
