<?php
/**
 * Variabel opsional dari halaman pemanggil:
 * $judul (string), $aktif (string kunci menu), $layoutAdmin (bool)
 */
$judul       = $judul ?? 'SiPakar';
$aktif       = $aktif ?? '';
$layoutAdmin = $layoutAdmin ?? false;
$pengguna    = user_login();

$menuAdmin = [
    'dashboard' => ['admin/index.php', 'Dashboard'],
    'penyakit'  => ['admin/penyakit.php', 'Penyakit'],
    'gejala'    => ['admin/gejala.php', 'Gejala'],
    'rule'      => ['admin/rule.php', 'Rule & bobot'],
    'riwayat'   => ['admin/riwayat.php', 'Riwayat diagnosa'],
    'users'     => ['admin/users.php', 'Pengguna'],
];

$tautan = static function (string $kunci, string $path, string $label) use ($aktif): string {
    $attr = $kunci === $aktif ? ' aria-current="page"' : '';
    return '<a href="' . e(url($path)) . '"' . $attr . '>' . e($label) . '</a>';
};
?><!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($judul) ?> · SiPakar</title>
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'><rect width='32' height='32' rx='8' fill='%230f5d57'/><path d='M13 7h6v6h6v6h-6v6h-6v-6H7v-6h6z' fill='%23fff'/></svg>">
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>?v=<?= filemtime(__DIR__ . '/../assets/css/style.css') ?>">
</head>
<body class="<?= $layoutAdmin ? 'layout-admin' : 'layout-publik' ?>">
<a class="skip-link" href="#konten">Lewati ke konten</a>

<header class="topbar">
    <div class="topbar-inner">
        <a class="brand" href="<?= e(url($pengguna ? beranda_role($pengguna['role']) : 'index.php')) ?>">
            <span class="brand-mark" aria-hidden="true"></span>
            <span>SiPakar<small>Deteksi dini 4 penyakit</small></span>
        </a>

        <nav class="nav" aria-label="Navigasi utama">
            <?php if (!$pengguna): ?>
                <?= $tautan('beranda', 'index.php', 'Beranda') ?>
                <?= $tautan('jurnal', 'jurnal.php', 'Jurnal') ?>
                <?= $tautan('login', 'login.php', 'Masuk') ?>
                <a class="btn btn-primary btn-sm" href="<?= e(url('register.php')) ?>">Daftar</a>
            <?php elseif ($pengguna['role'] === 'pasien'): ?>
                <?= $tautan('beranda', 'index.php', 'Beranda') ?>
                <?= $tautan('diagnosa', 'diagnosa.php', 'Diagnosa') ?>
                <?= $tautan('riwayat', 'riwayat.php', 'Riwayat') ?>
                <?= $tautan('jurnal', 'jurnal.php', 'Jurnal') ?>
            <?php else: ?>
                <span class="nav-role">Admin</span>
            <?php endif; ?>

            <?php if ($pengguna): ?>
                <form method="post" action="<?= e(url('logout.php')) ?>" class="nav-logout">
                    <?= csrf_field() ?>
                    <span class="nav-user" title="<?= e($pengguna['username']) ?>"><?= e($pengguna['nama']) ?></span>
                    <button type="submit" class="btn btn-ghost btn-sm">Keluar</button>
                </form>
            <?php endif; ?>
        </nav>
    </div>
</header>

<?php if ($layoutAdmin): ?>
<div class="admin-shell">
    <aside class="sidebar">
        <nav aria-label="Menu admin">
            <?php foreach ($menuAdmin as $kunci => [$path, $label]): ?>
                <?= $tautan($kunci, $path, $label) ?>
            <?php endforeach; ?>
        </nav>
    </aside>
    <main id="konten" class="admin-main">
<?php else: ?>
    <main id="konten" class="page">
<?php endif; ?>

<?php foreach (ambil_flash() as $f): ?>
    <div class="alert alert-<?= e($f['jenis']) ?>" role="<?= $f['jenis'] === 'error' ? 'alert' : 'status' ?>"><?= e($f['pesan']) ?></div>
<?php endforeach; ?>
