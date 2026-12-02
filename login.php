<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

if ($u = user_login()) {
    redirect(beranda_role($u['role']));
}

$username = $_SESSION['username_terakhir'] ?? '';
unset($_SESSION['username_terakhir']);
$error = '';

if (is_post()) {
    cek_csrf();

    $username = input('username');
    $password = $_POST['password'] ?? '';
    $password = is_string($password) ? $password : '';

    if ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } else {
        $st = db()->prepare('SELECT id_user, nama, username, password, role FROM users WHERE username = ?');
        $st->execute([$username]);
        $baris = $st->fetch();

        if ($baris && password_verify($password, $baris['password'])) {
            if (password_needs_rehash($baris['password'], PASSWORD_DEFAULT)) {
                $up = db()->prepare('UPDATE users SET password = ? WHERE id_user = ?');
                $up->execute([password_hash($password, PASSWORD_DEFAULT), $baris['id_user']]);
            }
            login_user($baris);
            flash('success', 'Selamat datang, ' . $baris['nama'] . '.');
            redirect(beranda_role($baris['role']));
        }

        // Pesan sama untuk username atau password salah agar tidak membocorkan akun yang ada.
        $error = 'Username atau password salah.';
    }
}

$judul = 'Masuk';
$aktif = 'login';
require __DIR__ . '/includes/header.php';
?>
<div class="page-auth">
    <div class="card">
        <h1>Masuk</h1>
        <p class="muted">Masuk untuk melakukan diagnosa dan melihat riwayat.</p>

        <?php if ($error): ?>
            <div class="alert alert-error" role="alert"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" novalidate>
            <?= csrf_field() ?>
            <div class="field">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" value="<?= e($username) ?>" autocomplete="username"
                       autocapitalize="none" required <?= $username === '' ? 'autofocus' : '' ?>>
            </div>
            <div class="field">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" autocomplete="current-password" required <?= $username !== '' ? 'autofocus' : '' ?>>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Masuk</button>
        </form>
        <p class="muted small" style="margin: 16px 0 0; text-align: center">
            Belum punya akun? <a href="<?= e(url('register.php')) ?>">Daftar</a>
        </p>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
