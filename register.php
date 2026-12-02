<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

if ($u = user_login()) {
    redirect(beranda_role($u['role']));
}

$nama = $username = '';
$errors = [];

if (is_post()) {
    cek_csrf();

    $nama       = input('nama');
    $username   = input('username');
    $password   = $_POST['password'] ?? '';
    $konfirmasi = $_POST['konfirmasi'] ?? '';
    $password   = is_string($password) ? $password : '';
    $konfirmasi = is_string($konfirmasi) ? $konfirmasi : '';

    if ($nama === '' || panjang($nama) > 100) {
        $errors[] = 'Nama wajib diisi, maksimal 100 karakter.';
    }
    if (!preg_match('/^[A-Za-z0-9_]{3,30}$/', $username)) {
        $errors[] = 'Username 3 sampai 30 karakter, hanya huruf, angka, dan garis bawah.';
    }
    if (strlen($password) < 6) {
        $errors[] = 'Password minimal 6 karakter.';
    } elseif (strlen($password) > 72) {
        $errors[] = 'Password maksimal 72 karakter.';
    }
    if ($password !== $konfirmasi) {
        $errors[] = 'Konfirmasi password tidak sama.';
    }

    if (!$errors) {
        $st = db()->prepare('SELECT 1 FROM users WHERE username = ?');
        $st->execute([$username]);
        if ($st->fetchColumn()) {
            $errors[] = 'Username sudah dipakai. Pilih username lain.';
        }
    }

    if (!$errors) {
        try {
            $st = db()->prepare("INSERT INTO users (nama, username, password, role) VALUES (?, ?, ?, 'pasien')");
            $st->execute([$nama, $username, password_hash($password, PASSWORD_DEFAULT)]);
            flash('success', 'Akun berhasil dibuat. Silakan masuk.');
            $_SESSION['username_terakhir'] = $username;
            redirect('login.php');
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $errors[] = 'Username sudah dipakai. Pilih username lain.';
            } else {
                error_log('Registrasi gagal: ' . $e->getMessage());
                $errors[] = 'Registrasi gagal. Silakan coba lagi.';
            }
        }
    }
}

$judul = 'Daftar';
$aktif = 'register';
require __DIR__ . '/includes/header.php';
?>
<div class="page-auth">
    <div class="card">
        <h1>Buat akun</h1>
        <p class="muted">Akun dipakai untuk menyimpan riwayat diagnosa Anda.</p>

        <?php if ($errors): ?>
            <div class="alert alert-error" role="alert">
                <ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul>
            </div>
        <?php endif; ?>

        <form method="post" novalidate>
            <?= csrf_field() ?>
            <div class="field">
                <label for="nama">Nama lengkap</label>
                <input type="text" id="nama" name="nama" value="<?= e($nama) ?>" maxlength="100" autocomplete="name" required autofocus>
            </div>
            <div class="field">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" value="<?= e($username) ?>" maxlength="30"
                       pattern="[A-Za-z0-9_]{3,30}" autocomplete="username" autocapitalize="none" required>
                <p class="hint">3 sampai 30 karakter: huruf, angka, atau garis bawah.</p>
            </div>
            <div class="field-row">
                <div class="field">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" minlength="6" maxlength="72" autocomplete="new-password" required>
                </div>
                <div class="field">
                    <label for="konfirmasi">Ulangi password</label>
                    <input type="password" id="konfirmasi" name="konfirmasi" minlength="6" maxlength="72" autocomplete="new-password" required>
                </div>
            </div>
            <p class="hint muted small">Minimal 6 karakter.</p>
            <button type="submit" class="btn btn-primary btn-block">Daftar</button>
        </form>
        <p class="muted small" style="margin: 16px 0 0; text-align: center">
            Sudah punya akun? <a href="<?= e(url('login.php')) ?>">Masuk</a>
        </p>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
