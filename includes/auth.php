<?php
declare(strict_types=1);

require_once __DIR__ . '/app.php';

/** Data user dari session, atau null jika belum login. */
function user_login(): ?array
{
    return $_SESSION['user'] ?? null;
}

function login_user(array $baris): void
{
    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id'       => (int) $baris['id_user'],
        'nama'     => $baris['nama'],
        'username' => $baris['username'],
        'role'     => $baris['role'],
    ];
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

function beranda_role(string $role): string
{
    return $role === 'admin' ? 'admin/index.php' : 'diagnosa.php';
}

/**
 * Wajibkan login (dan role tertentu bila diisi). Data user dicek ulang ke
 * database supaya akun yang sudah dihapus atau diubah role-nya ikut terkunci.
 */
function wajib_login(?string $role = null): array
{
    $sesi = user_login();
    if ($sesi === null) {
        flash('info', 'Silakan login terlebih dahulu.');
        redirect('login.php');
    }

    $st = db()->prepare('SELECT id_user, nama, username, role FROM users WHERE id_user = ?');
    $st->execute([$sesi['id']]);
    $baris = $st->fetch();

    if (!$baris) {
        logout_user();
        session_start();
        flash('error', 'Akun Anda tidak ditemukan. Silakan login kembali.');
        redirect('login.php');
    }

    $_SESSION['user']['nama'] = $baris['nama'];
    $_SESSION['user']['role'] = $baris['role'];

    if ($role !== null && $baris['role'] !== $role) {
        flash('error', 'Anda tidak punya akses ke halaman tersebut.');
        redirect(beranda_role($baris['role']));
    }

    return $_SESSION['user'];
}
