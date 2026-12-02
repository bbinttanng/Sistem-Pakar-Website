<?php
declare(strict_types=1);

// Sesuaikan dengan pengaturan MySQL lokal (default XAMPP/Laragon: root tanpa password).
const DB_HOST = '127.0.0.1';
const DB_PORT = 3306;
const DB_NAME = 'sistem_pakar';
const DB_USER = 'root';
const DB_PASS = '';

/**
 * Koneksi PDO tunggal untuk seluruh aplikasi.
 * Prepared statement asli (emulasi dimatikan) dan mode error exception.
 */
function db(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME);
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            error_log('Koneksi database gagal: ' . $e->getMessage());
            http_response_code(500);
            exit('Koneksi database gagal. Pastikan MySQL berjalan dan database "sistem_pakar" sudah diimpor dari database/sistem_pakar.sql.');
        }
    }

    return $pdo;
}
