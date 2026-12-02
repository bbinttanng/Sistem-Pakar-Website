<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

wajib_login('admin');
$pdo = db();

$kosong = ['kode_penyakit' => '', 'nama_penyakit' => '', 'bobot_penyakit' => '', 'deskripsi' => '', 'penanganan' => '', 'pencegahan' => ''];
$form   = $kosong;
$mode   = 'tambah';
$errors = [];

function cari_penyakit(PDO $pdo, string $kode): ?array
{
    $st = $pdo->prepare('SELECT * FROM penyakit WHERE kode_penyakit = ?');
    $st->execute([$kode]);
    return $st->fetch() ?: null;
}

if (is_post()) {
    cek_csrf();
    $aksi = input('aksi');

    if ($aksi === 'hapus') {
        $kode = input('kode_penyakit');
        $st = $pdo->prepare('DELETE FROM penyakit WHERE kode_penyakit = ?');
        $st->execute([$kode]);
        flash($st->rowCount() ? 'success' : 'error', $st->rowCount()
            ? "Penyakit $kode dihapus beserta rule-nya. Riwayat diagnosa tetap tersimpan."
            : 'Penyakit tidak ditemukan.');
        redirect('admin/penyakit.php');
    }

    if ($aksi === 'simpan') {
        $mode = input('mode') === 'ubah' ? 'ubah' : 'tambah';
        $form = [
            'kode_penyakit'  => strtoupper(input('kode_penyakit')),
            'nama_penyakit'  => input('nama_penyakit'),
            'bobot_penyakit' => input('bobot_penyakit'),
            'deskripsi'      => input('deskripsi'),
            'penanganan'     => input('penanganan'),
            'pencegahan'     => input('pencegahan'),
        ];

        if (!preg_match('/^[A-Z][A-Z0-9]{0,4}$/', $form['kode_penyakit'])) {
            $errors[] = 'Kode diawali huruf, maksimal 5 karakter huruf/angka (contoh: P5).';
        }
        if ($form['nama_penyakit'] === '' || panjang($form['nama_penyakit']) > 100) {
            $errors[] = 'Nama penyakit wajib diisi, maksimal 100 karakter.';
        }
        $bobot = parse_bobot($form['bobot_penyakit']);
        if ($bobot === null) {
            $errors[] = 'Bobot penyakit berupa angka 0 sampai 1, maksimal 2 desimal (contoh: 0,75).';
        }
        foreach (['deskripsi', 'penanganan', 'pencegahan'] as $k) {
            if (panjang($form[$k]) > 5000) {
                $errors[] = ucfirst($k) . ' maksimal 5000 karakter.';
            }
        }

        $ada = $form['kode_penyakit'] !== '' ? cari_penyakit($pdo, $form['kode_penyakit']) : null;
        if ($mode === 'tambah' && $ada) {
            $errors[] = 'Kode ' . $form['kode_penyakit'] . ' sudah dipakai.';
        }
        if ($mode === 'ubah' && !$ada) {
            $errors[] = 'Penyakit yang diubah tidak ditemukan.';
        }

        if (!$errors) {
            $nilai = [$form['nama_penyakit'], $bobot, $form['deskripsi'], $form['penanganan'], $form['pencegahan'], $form['kode_penyakit']];
            if ($mode === 'tambah') {
                $st = $pdo->prepare('INSERT INTO penyakit (nama_penyakit, bobot_penyakit, deskripsi, penanganan, pencegahan, kode_penyakit) VALUES (?, ?, ?, ?, ?, ?)');
                $st->execute($nilai);
                flash('success', 'Penyakit ' . $form['kode_penyakit'] . ' ditambahkan. Atur gejalanya di menu Rule & bobot.');
            } else {
                $st = $pdo->prepare('UPDATE penyakit SET nama_penyakit = ?, bobot_penyakit = ?, deskripsi = ?, penanganan = ?, pencegahan = ? WHERE kode_penyakit = ?');
                $st->execute($nilai);
                flash('success', 'Penyakit ' . $form['kode_penyakit'] . ' diperbarui.');
            }
            redirect('admin/penyakit.php');
        }
    }
} elseif (isset($_GET['edit']) && is_string($_GET['edit'])) {
    $data = cari_penyakit($pdo, $_GET['edit']);
    if ($data) {
        $form = $data;
        $form['bobot_penyakit'] = format_bobot($data['bobot_penyakit']);
        $mode = 'ubah';
    } else {
        flash('error', 'Penyakit tidak ditemukan.');
        redirect('admin/penyakit.php');
    }
}

$daftar = $pdo->query(
    'SELECT p.*,
            (SELECT COUNT(*) FROM `rule` r WHERE r.kode_penyakit = p.kode_penyakit) AS jml_rule,
            (SELECT COALESCE(SUM(r.bobot_gejala), 0) FROM `rule` r WHERE r.kode_penyakit = p.kode_penyakit) AS total_bobot
       FROM penyakit p
      ORDER BY ' . urut_kode('p.kode_penyakit')
)->fetchAll();

$judul = 'Kelola penyakit';
$aktif = 'penyakit';
$layoutAdmin = true;
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div>
        <h1>Penyakit</h1>
        <p class="muted">Hipotesis yang ditelusuri sistem. Bobot penyakit dipakai sebagai ambang label "Kemungkinan besar".</p>
    </div>
</div>

<div class="table-wrap">
    <table>
        <thead>
        <tr>
            <th>Kode</th>
            <th>Nama</th>
            <th class="num">Bobot (ambang)</th>
            <th class="num">Gejala</th>
            <th class="num">Total bobot gejala</th>
            <th class="num">Aksi</th>
        </tr>
        </thead>
        <tbody>
        <?php if (!$daftar): ?>
            <tr><td colspan="6" class="muted center">Belum ada penyakit.</td></tr>
        <?php endif; ?>
        <?php foreach ($daftar as $p): ?>
            <tr>
                <td><span class="kode"><?= e($p['kode_penyakit']) ?></span></td>
                <td><?= e($p['nama_penyakit']) ?></td>
                <td class="num"><?= e(format_bobot($p['bobot_penyakit'])) ?></td>
                <td class="num"><?= (int) $p['jml_rule'] ?></td>
                <td class="num"><?= e(format_bobot($p['total_bobot'])) ?></td>
                <td>
                    <div class="actions" style="justify-content: flex-end">
                        <a class="btn btn-ghost btn-sm" href="<?= e(url('admin/penyakit.php?edit=' . urlencode($p['kode_penyakit']))) ?>#form">Ubah</a>
                        <a class="btn btn-ghost btn-sm" href="<?= e(url('admin/rule.php?p=' . urlencode($p['kode_penyakit']))) ?>">Rule</a>
                        <form method="post" data-confirm="Hapus <?= e($p['nama_penyakit']) ?>? Semua rule penyakit ini ikut terhapus.">
                            <?= csrf_field() ?>
                            <input type="hidden" name="aksi" value="hapus">
                            <input type="hidden" name="kode_penyakit" value="<?= e($p['kode_penyakit']) ?>">
                            <button class="btn btn-danger btn-sm" type="submit">Hapus</button>
                        </form>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<section class="card" id="form" style="margin-top: 24px">
    <div class="card-title">
        <h2><?= $mode === 'ubah' ? 'Ubah penyakit ' . e($form['kode_penyakit']) : 'Tambah penyakit' ?></h2>
        <?php if ($mode === 'ubah'): ?>
            <a class="btn btn-ghost btn-sm" href="<?= e(url('admin/penyakit.php')) ?>">Batal ubah</a>
        <?php endif; ?>
    </div>

    <?php if ($errors): ?>
        <div class="alert alert-error" role="alert"><ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>

    <form method="post" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="aksi" value="simpan">
        <input type="hidden" name="mode" value="<?= e($mode) ?>">
        <div class="field-row">
            <div class="field">
                <label for="kode_penyakit">Kode</label>
                <input type="text" id="kode_penyakit" name="kode_penyakit" value="<?= e($form['kode_penyakit']) ?>"
                       maxlength="5" required <?= $mode === 'ubah' ? 'readonly' : '' ?>>
                <p class="hint"><?= $mode === 'ubah' ? 'Kode tidak bisa diubah.' : 'Contoh: P5' ?></p>
            </div>
            <div class="field">
                <label for="bobot_penyakit">Bobot penyakit (0 sampai 1)</label>
                <input type="text" id="bobot_penyakit" name="bobot_penyakit" value="<?= e($form['bobot_penyakit']) ?>" inputmode="decimal" required>
                <p class="hint">Ambang label. Contoh: 0,80</p>
            </div>
        </div>
        <div class="field">
            <label for="nama_penyakit">Nama penyakit</label>
            <input type="text" id="nama_penyakit" name="nama_penyakit" value="<?= e($form['nama_penyakit']) ?>" maxlength="100" required>
        </div>
        <div class="field">
            <label for="deskripsi">Deskripsi singkat</label>
            <textarea id="deskripsi" name="deskripsi" rows="3"><?= e($form['deskripsi']) ?></textarea>
        </div>
        <div class="field-row">
            <div class="field">
                <label for="penanganan">Penanganan</label>
                <textarea id="penanganan" name="penanganan" rows="6"><?= e($form['penanganan']) ?></textarea>
                <p class="hint">Satu langkah per baris.</p>
            </div>
            <div class="field">
                <label for="pencegahan">Pencegahan</label>
                <textarea id="pencegahan" name="pencegahan" rows="6"><?= e($form['pencegahan']) ?></textarea>
                <p class="hint">Satu langkah per baris.</p>
            </div>
        </div>
        <button type="submit" class="btn btn-primary"><?= $mode === 'ubah' ? 'Simpan perubahan' : 'Tambah penyakit' ?></button>
    </form>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
