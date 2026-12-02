<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/koneksi.php';

if (session_status() !== PHP_SESSION_ACTIVE && PHP_SAPI !== 'cli') {
    session_name('SIPAKAR');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_start();
}

/** Escape output HTML. */
function e(mixed $nilai): string
{
    return htmlspecialchars((string) $nilai, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Path dasar aplikasi relatif ke document root, misalnya "/sistem-pakar"
 * di http://localhost/sistem-pakar atau "" di virtual host sistem-pakar.test.
 */
function base_url(): string
{
    static $base = null;

    if ($base === null) {
        $root = str_replace('\\', '/', (string) realpath(__DIR__ . '/..'));
        $doc  = str_replace('\\', '/', (string) realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
        $base = ($doc !== '' && stripos($root, $doc) === 0)
            ? '/' . trim(substr($root, strlen($doc)), '/')
            : '';
        $base = rtrim($base, '/');
    }

    return $base;
}

function url(string $path = ''): string
{
    return base_url() . '/' . ltrim($path, '/');
}

function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/** Ambil input POST string yang sudah di-trim. Nilai non-string dianggap kosong. */
function input(string $kunci): string
{
    $nilai = $_POST[$kunci] ?? '';
    return is_string($nilai) ? trim($nilai) : '';
}

function panjang(string $teks): int
{
    return function_exists('mb_strlen') ? mb_strlen($teks, 'UTF-8') : strlen($teks);
}

/* ---------- Pesan sekali tampil (flash) ---------- */

function flash(string $jenis, string $pesan): void
{
    $_SESSION['flash'][] = ['jenis' => $jenis, 'pesan' => $pesan];
}

function ambil_flash(): array
{
    $daftar = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $daftar;
}

/* ---------- CSRF ---------- */

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function cek_csrf(): void
{
    $token = $_POST['csrf'] ?? '';
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        http_response_code(400);
        exit('Sesi formulir sudah tidak berlaku. Muat ulang halaman lalu coba lagi.');
    }
}

/* ---------- Format dan validasi ---------- */

/**
 * Validasi bobot 0 sampai 1 dengan maksimal 2 desimal. Koma diterima sebagai pemisah desimal.
 * Mengembalikan null jika tidak valid.
 */
function parse_bobot(string $teks): ?float
{
    $teks = str_replace(',', '.', trim($teks));
    if (!preg_match('/^(0(\.\d{1,2})?|1(\.0{1,2})?|\.\d{1,2})$/', $teks)) {
        return null;
    }
    return round((float) $teks, 2);
}

function format_bobot(float|string $bobot): string
{
    return number_format((float) $bobot, 2, ',', '');
}

function format_tanggal(string $datetime, bool $denganJam = true): string
{
    $bulan = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $ts = strtotime($datetime);
    if ($ts === false) {
        return $datetime;
    }
    $hasil = date('j', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y', $ts);
    return $denganJam ? $hasil . ', ' . date('H.i', $ts) : $hasil;
}

/** Ubah teks multi-baris menjadi daftar <ul>. */
function teks_ke_daftar(?string $teks): string
{
    $baris = array_filter(array_map('trim', preg_split('/\R/', (string) $teks) ?: []), 'strlen');
    if (!$baris) {
        return '<p class="muted">Belum diisi.</p>';
    }
    if (count($baris) === 1) {
        return '<p>' . e(reset($baris)) . '</p>';
    }
    return '<ul class="list">' . implode('', array_map(fn ($b) => '<li>' . e($b) . '</li>', $baris)) . '</ul>';
}

/** Urutan kode alami (G2 sebelum G10) untuk klausa ORDER BY. */
function urut_kode(string $kolom): string
{
    return "CHAR_LENGTH($kolom), $kolom";
}

function halaman_tidak_ditemukan(string $pesan = 'Halaman yang dicari tidak ditemukan.'): void
{
    http_response_code(404);
    $judul = 'Tidak ditemukan';
    require __DIR__ . '/header.php';
    echo '<section class="empty"><h1>Tidak ditemukan</h1><p>' . e($pesan) . '</p>'
        . '<a class="btn btn-primary" href="' . e(url('index.php')) . '">Kembali ke beranda</a></section>';
    require __DIR__ . '/footer.php';
    exit;
}
