<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

wajib_login('admin');
$pdo = db();

$form   = ['kode_gejala' => '', 'nama_gejala' => '', 'pertanyaan' => ''];
$mode   = 'tambah';
$errors = [];

function cari_gejala(PDO $pdo, string $kode): ?array
{
    $st = $pdo->prepare('SELECT * FROM gejala WHERE kode_gejala = ?');
    $st->execute([$kode]);
    return $st->fetch() ?: null;
}

if (is_post()) {
    cek_csrf();
    $aksi = input('aksi');

    if ($aksi === 'hapus') {
        $kode = input('kode_gejala');
        $st = $pdo->prepare('DELETE FROM gejala WHERE kode_gejala = ?');
        $st->execute([$kode]);
        flash($st->rowCount() ? 'success' : 'error', $st->rowCount()
            ? "Gejala $kode dihapus beserta rule terkait. Riwayat diagnosa tetap tersimpan."
            : 'Gejala tidak ditemukan.');
        redirect('admin/gejala.php');
    }

    if ($aksi === 'simpan') {
        $mode = input('mode') === 'ubah' ? 'ubah' : 'tambah';
        $form = [
            'kode_gejala' => strtoupper(input('kode_gejala')),
            'nama_gejala' => input('nama_gejala'),
            'pertanyaan'  => input('pertanyaan'),
        ];

        if (!preg_match('/^[A-Z][A-Z0-9]{0,4}$/', $form['kode_gejala'])) {
            $errors[] = 'Kode diawali huruf, maksimal 5 karakter huruf/angka (contoh: G14).';
        }
        if ($form['nama_gejala'] === '' || panjang($form['nama_gejala']) > 100) {
            $errors[] = 'Nama gejala wajib diisi, maksimal 100 karakter.';
        }
        if ($form['pertanyaan'] === '' || panjang($form['pertanyaan']) > 255) {
            $errors[] = 'Pertanyaan wajib diisi, maksimal 255 karakter.';
        }

        $ada = $form['kode_gejala'] !== '' ? cari_gejala($pdo, $form['kode_gejala']) : null;
        if ($mode === 'tambah' && $ada) {
            $errors[] = 'Kode ' . $form['kode_gejala'] . ' sudah dipakai.';
        }
        if ($mode === 'ubah' && !$ada) {
            $errors[] = 'Gejala yang diubah tidak ditemukan.';
        }

        if (!$errors) {
            if ($mode === 'tambah') {
                $st = $pdo->prepare('INSERT INTO gejala (nama_gejala, pertanyaan, kode_gejala) VALUES (?, ?, ?)');
                flash('success', 'Gejala ' . $form['kode_gejala'] . ' ditambahkan. Hubungkan ke penyakit di menu Rule & bobot.');
            } else {
                $st = $pdo->prepare('UPDATE gejala SET nama_gejala = ?, pertanyaan = ? WHERE kode_gejala = ?');
                flash('success', 'Gejala ' . $form['kode_gejala'] . ' diperbarui.');
            }
            $st->execute([$form['nama_gejala'], $form['pertanyaan'], $form['kode_gejala']]);
            redirect('admin/gejala.php');
        }
    }
} elseif (isset($_GET['edit']) && is_string($_GET['edit'])) {
    $data = cari_gejala($pdo, $_GET['edit']);
    if ($data) {
        $form = $data;
        $mode = 'ubah';
    } else {
        flash('error', 'Gejala tidak ditemukan.');
        redirect('admin/gejala.php');
    }
}

$daftar = $pdo->query(
    'SELECT g.*,
            (SELECT GROUP_CONCAT(r.kode_penyakit ORDER BY CHAR_LENGTH(r.kode_penyakit), r.kode_penyakit SEPARATOR \', \')
               FROM `rule` r WHERE r.kode_gejala = g.kode_gejala) AS dipakai
       FROM gejala g
      ORDER BY ' . urut_kode('g.kode_gejala')
)->fetchAll();

$judul = 'Kelola gejala';
$aktif = 'gejala';
$layoutAdmin = true;
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div>
        <h1>Gejala</h1>
        <p class="muted">Setiap gejala tampil sebagai satu pertanyaan Ya/Tidak di form diagnosa.</p>
    </div>
</div>

<div class="table-wrap">
    <table>
        <thead>
        <tr>
            <th>Kode</th>
            <th>Gejala</th>
            <th>Pertanyaan</th>
            <th>Dipakai di</th>
            <th class="num">Aksi</th>
        </tr>
        </thead>
        <tbody>
        <?php if (!$daftar): ?>
            <tr><td colspan="5" class="muted center">Belum ada gejala.</td></tr>
        <?php endif; ?>
        <?php foreach ($daftar as $g): ?>
            <tr>
                <td><span class="kode"><?= e($g['kode_gejala']) ?></span></td>
                <td><?= e($g['nama_gejala']) ?></td>
                <td class="muted"><?= e($g['pertanyaan']) ?></td>
                <td><?= $g['dipakai'] ? e($g['dipakai']) : '<span class="badge badge-lemah">Belum di rule</span>' ?></td>
                <td>
                    <div class="actions" style="justify-content: flex-end; flex-wrap: nowrap">
                        <a class="btn btn-ghost btn-sm" href="<?= e(url('admin/gejala.php?edit=' . urlencode($g['kode_gejala']))) ?>#form">Ubah</a>
                        <form method="post" data-confirm="Hapus gejala <?= e($g['nama_gejala']) ?>? Rule yang memakai gejala ini ikut terhapus.">
                            <?= csrf_field() ?>
                            <input type="hidden" name="aksi" value="hapus">
                            <input type="hidden" name="kode_gejala" value="<?= e($g['kode_gejala']) ?>">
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
        <h2><?= $mode === 'ubah' ? 'Ubah gejala ' . e($form['kode_gejala']) : 'Tambah gejala' ?></h2>
        <?php if ($mode === 'ubah'): ?>
            <a class="btn btn-ghost btn-sm" href="<?= e(url('admin/gejala.php')) ?>">Batal ubah</a>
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
                <label for="kode_gejala">Kode</label>
                <input type="text" id="kode_gejala" name="kode_gejala" value="<?= e($form['kode_gejala']) ?>"
                       maxlength="5" required <?= $mode === 'ubah' ? 'readonly' : '' ?>>
                <p class="hint"><?= $mode === 'ubah' ? 'Kode tidak bisa diubah.' : 'Contoh: G14' ?></p>
            </div>
            <div class="field">
                <label for="nama_gejala">Nama gejala</label>
                <input type="text" id="nama_gejala" name="nama_gejala" value="<?= e($form['nama_gejala']) ?>" maxlength="100" required>
            </div>
        </div>
        <div class="field">
            <label for="pertanyaan">Pertanyaan untuk pasien</label>
            <input type="text" id="pertanyaan" name="pertanyaan" value="<?= e($form['pertanyaan']) ?>" maxlength="255" required>
            <p class="hint">Contoh: Apakah Anda mengalami batuk?</p>
        </div>
        <button type="submit" class="btn btn-primary"><?= $mode === 'ubah' ? 'Simpan perubahan' : 'Tambah gejala' ?></button>
    </form>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
