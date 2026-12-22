<?php
/**
 * Satu-satunya penghubung aplikasi ke MySQL.
 * File pemanggil menggunakan nilai koneksi mysqli yang dikembalikan di bagian akhir.
 */

// Nilai DPMD_DB_* dapat mengganti konfigurasi Laragon bawaan tanpa mengubah file aplikasi.
$db_host = getenv('DPMD_DB_HOST') ?: 'localhost';
$db_user = getenv('DPMD_DB_USER') ?: 'root';
$db_pass = getenv('DPMD_DB_PASS') ?: '';
$db_name = getenv('DPMD_DB_NAME') ?: 'dpmd_app_2_test';
$db_port = (int) (getenv('DPMD_DB_PORT') ?: 3306);

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $connection = new mysqli($db_host, $db_user, $db_pass, $db_name, $db_port);
    $connection->set_charset('utf8mb4');
} catch (mysqli_sql_exception $exception) {
    error_log('Database connection error: ' . $exception->getMessage());
    throw new RuntimeException('Koneksi database gagal.', 0, $exception);
}

return $connection;
