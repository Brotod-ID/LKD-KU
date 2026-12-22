<?php
/**
 * Menghasilkan unduhan CSV data LKD untuk pengguna yang sudah login.
 * Dipanggil dari dashboard; mengambil relasi lkd-desa melalui koneksi.php.
 */

require __DIR__ . '/session.php';
startAppSession();

if (
  !isset($_SESSION['logged_in'], $_SESSION['role'])
  || $_SESSION['logged_in'] !== true
  || !in_array($_SESSION['role'], ['admin', 'user'], true)
) {
  http_response_code(403);
  exit('Akses ditolak.');
}

try {
  $connection = require __DIR__ . '/koneksi.php';
  $districtFilter = $_GET['kecamatan'] ?? '';
  if (!is_string($districtFilter)) {
    http_response_code(400);
    exit('Filter kecamatan tidak valid.');
  }
  $district = trim($districtFilter);
  $villageFilter = $_GET['desa_id'] ?? '';
  if (!is_string($villageFilter)) {
    http_response_code(400);
    exit('Filter desa tidak valid.');
  }
  $villageId = is_string($villageFilter) && $villageFilter !== ''
    ? filter_var($villageFilter, FILTER_VALIDATE_INT)
    : 0;
  if ($villageId === false || $villageId === null || $villageId < 0) {
    http_response_code(400);
    exit('Filter desa tidak valid.');
  }
  if ($villageId === 0) {
    $villageId = 0;
  }
  if ($district !== '') {
    $districtExists = $connection->prepare('SELECT id FROM kecamatan WHERE nama_kecamatan = ?');
    $districtExists->execute([$district]);
    if (!$districtExists->get_result()->fetch_assoc()) {
      http_response_code(400);
      exit('Filter kecamatan tidak valid.');
    }
  }
  if ($villageId > 0) {
    $villageExists = $connection->prepare('SELECT id FROM desa WHERE id = ? AND kecamatan = ?');
    $villageExists->execute([$villageId, $district]);
    if ($district === '' || !$villageExists->get_result()->fetch_assoc()) {
      http_response_code(400);
      exit('Filter desa tidak sesuai dengan kecamatan.');
    }
  }

  $statement = $connection->prepare(
    "SELECT desa.kecamatan, desa.nama_desa, COUNT(lkd.id) AS total_lkd,
            COALESCE(GROUP_CONCAT(CONCAT(lkd.jenis, ' (', IF(lkd.status = 'aktif', 'Aktif', 'Tidak aktif'), ')')
              ORDER BY lkd.jenis SEPARATOR ', '), 'Belum ada data LKD') AS daftar_lkd,
            IF(desa.lengkap = 1, 'Lengkap', 'Belum lengkap') AS kelengkapan
     FROM desa
     LEFT JOIN lkd ON lkd.desa_id = desa.id
     WHERE (? = '' OR desa.kecamatan = ?)
       AND (? = 0 OR desa.id = ?)
     GROUP BY desa.id, desa.kecamatan, desa.nama_desa, desa.lengkap
     ORDER BY desa.kecamatan, desa.nama_desa"
  );
  $statement->execute([$district, $district, $villageId, $villageId]);
  $result = $statement->get_result();
} catch (mysqli_sql_exception $exception) {
  error_log('Ekspor laporan LKD: ' . $exception->getMessage());
  http_response_code(503);
  exit('Laporan sementara tidak tersedia.');
} catch (RuntimeException $exception) {
  error_log('Ekspor laporan LKD: ' . $exception->getMessage());
  http_response_code(503);
  exit('Laporan sementara tidak tersedia.');
}

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="laporan-lkd-' . date('Y-m-d') . '.csv"');
header('X-Content-Type-Options: nosniff');

$output = fopen('php://output', 'w');
if ($output === false) {
  throw new RuntimeException('Gagal membuka output laporan.');
}

// BOM membantu aplikasi spreadsheet mengenali teks beraksara UTF-8.
fwrite($output, "\xEF\xBB\xBF");
fputcsv($output, ['Kecamatan', 'Desa', 'Jumlah LKD', 'Data LKD', 'Kelengkapan'], ',', '"', '');
while ($row = $result->fetch_row()) {
  // Awalan formula spreadsheet dinetralkan agar isi database tidak dieksekusi sebagai rumus.
  $safeRow = array_map(static function ($value): string {
    $value = (string) $value;
    return preg_match('/^[\x00-\x20]*[=+\-@]/', $value) ? "'" . $value : $value;
  }, $row);
  fputcsv($output, $safeRow, ',', '"', '');
}

fclose($output);
$connection->close();
