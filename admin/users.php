<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

$admin = wajib_login('admin');
$pdo   = db();

function cari_user(PDO $pdo, int $id): ?array
{
    $st = $pdo->prepare('SELECT id_user, nama, username, role FROM users WHERE id_user = ?');
    $st->execute([$id]);
    return $st->fetch() ?: null;
}

if (is_post()) {
    cek_csrf();
    $aksi   = input('aksi');
    $id     = (int) input('id_user');
    $target = $id > 0 ? cari_user($pdo, $id) : null;

    if (!$target) {
        flash('error', 'Pengguna tidak ditemukan.');
        redirect('admin/users.php');
    }

    if ($aksi === 'hapus') {
        // Akun admin tidak bisa dihapus dari panel supaya sistem tidak kehilangan pengelola.
        if ($target['role'] === 'admin') {
            flash('error', 'Akun admin tidak bisa dihapus dari sini.');
        } else {
            $pdo->prepare('DELETE FROM users WHERE id_user = ?')->execute([$id]);
            flash('success', 'Akun ' . $target['username'] . ' beserta riwayat diagnosanya dihapus.');
        }
        redirect('admin/users.php');
    }

    if ($aksi === 'reset') {
        $baru = $_POST['password_baru'] ?? '';
        $baru = is_string($baru) ? $baru : '';
        if (strlen($baru) < 6 || strlen($baru) > 72) {
            flash('error', 'Password baru untuk ' . $target['username'] . ' harus 6 sampai 72 karakter.');
        } else {
            $pdo->prepare('UPDATE users SET password = ? WHERE id_user = ?')->execute([password_hash($baru, PASSWORD_DEFAULT), $id]);
            flash('success', 'Password ' . $target['username'] . ' berhasil direset. Sampaikan password baru kepada pengguna.');
        }
        redirect('admin/users.php');
    }

    flash('error', 'Aksi tidak dikenal.');
    redirect('admin/users.php');
}

$users = $pdo->query(
    'SELECT u.id_user, u.nama, u.username, u.role, u.created_at,
            (SELECT COUNT(*) FROM diagnosa d WHERE d.id_user = u.id_user) AS jml_diagnosa
       FROM users u
      ORDER BY u.role = \'admin\' DESC, u.created_at DESC'
)->fetchAll();

$judul = 'Kelola pengguna';
$aktif = 'users';
$layoutAdmin = true;
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div>
        <h1>Pengguna</h1>
        <p class="muted"><?= count($users) ?> akun terdaftar. Menghapus pasien ikut menghapus riwayat diagnosanya.</p>
    </div>
</div>

<div class="table-wrap">
    <table>
        <thead>
        <tr>
            <th>Nama</th>
            <th>Username</th>
            <th>Role</th>
            <th class="num">Diagnosa</th>
            <th>Terdaftar</th>
            <th>Reset password</th>
            <th></th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($users as $u): ?>
            <tr>
                <td><?= e($u['nama']) ?><?= (int) $u['id_user'] === $admin['id'] ? ' <span class="muted small">(Anda)</span>' : '' ?></td>
                <td><?= e($u['username']) ?></td>
                <td><span class="badge <?= $u['role'] === 'admin' ? 'badge-admin' : 'badge-nol' ?>"><?= e(ucfirst($u['role'])) ?></span></td>
                <td class="num"><?= (int) $u['jml_diagnosa'] ?></td>
                <td><?= e(format_tanggal($u['created_at'], false)) ?></td>
                <td>
                    <form method="post" class="inline-form" data-confirm="Reset password <?= e($u['username']) ?>?">
                        <?= csrf_field() ?>
                        <input type="hidden" name="aksi" value="reset">
                        <input type="hidden" name="id_user" value="<?= (int) $u['id_user'] ?>">
                        <input type="password" name="password_baru" minlength="6" maxlength="72" placeholder="Password baru"
                               autocomplete="new-password" aria-label="Password baru untuk <?= e($u['username']) ?>" required>
                        <button class="btn btn-ghost btn-sm" type="submit">Reset</button>
                    </form>
                </td>
                <td class="num">
                    <?php if ($u['role'] !== 'admin'): ?>
                        <form method="post" data-confirm="Hapus akun <?= e($u['username']) ?> beserta <?= (int) $u['jml_diagnosa'] ?> riwayat diagnosanya?">
                            <?= csrf_field() ?>
                            <input type="hidden" name="aksi" value="hapus">
                            <input type="hidden" name="id_user" value="<?= (int) $u['id_user'] ?>">
                            <button class="btn btn-danger btn-sm" type="submit">Hapus</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
