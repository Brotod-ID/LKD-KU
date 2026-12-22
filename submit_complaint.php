<?php

/**
 * Endpoint POST untuk menyimpan aspirasi dari pages/pengaduan.php.
 * Membatasi akses ke akun pengguna/admin, memvalidasi CSRF dan isi, lalu menyimpan pesan ke database.
 */
require __DIR__ . '/session.php';
startAppSession();

if (
  !isset($_SESSION['logged_in'], $_SESSION['role'], $_SESSION['user_id'])
  || $_SESSION['logged_in'] !== true
  || !in_array($_SESSION['role'], ['admin', 'user'], true)
) {
  http_response_code(403);
  exit('Akses ditolak.');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  http_response_code(405);
  header('Allow: POST');
  exit('Metode tidak diizinkan.');
}

$csrfToken = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : '';
if (!isset($_SESSION['complaint_csrf']) || !hash_equals($_SESSION['complaint_csrf'], $csrfToken)) {
  $_SESSION['complaint_flash'] = ['type' => 'danger', 'message' => 'Sesi formulir tidak valid. Muat ulang halaman dan coba lagi.'];
  header('Location: ../dashboard.php?menu=pengaduan');
  exit;
}

$title = is_string($_POST['judul'] ?? null) ? trim($_POST['judul']) : '';
$category = is_string($_POST['kategori'] ?? null) ? $_POST['kategori'] : '';
$body = is_string($_POST['isi'] ?? null) ? trim($_POST['isi']) : '';
$villageInput = $_POST['desa_id'] ?? '';
$lkdInput = $_POST['lkd_id'] ?? '';
$villageId = is_string($villageInput) ? filter_var($villageInput, FILTER_VALIDATE_INT) : false;
$lkdId = is_string($lkdInput) ? filter_var($lkdInput, FILTER_VALIDATE_INT) : false;
$allowedCategories = ['Data LKD', 'Program', 'Pelayanan', 'Lainnya'];

if (
  $title === ''
  || mb_strlen($title, 'UTF-8') > 150
  || !in_array($category, $allowedCategories, true)
  || $body === ''
  || mb_strlen($body, 'UTF-8') > 5000
) {
  $_SESSION['complaint_flash'] = ['type' => 'danger', 'message' => 'Periksa kembali judul, kategori, dan isi pengaduan.'];
  header('Location: ../dashboard.php?menu=pengaduan');
  exit;
}

if ($category === 'Data LKD') {
  if (
    $villageId === false || $villageId === null || $villageId < 1
    || $lkdId === false || $lkdId === null || $lkdId < 1
  ) {
    $_SESSION['complaint_flash'] = ['type' => 'danger', 'message' => 'Pilih kecamatan, desa, dan LKD yang sudah tersedia di data master.'];
    header('Location: ../dashboard.php?menu=pengaduan');
    exit;
  }
} elseif (
  ($villageId !== false && $villageId !== null && $villageId !== '')
  || ($lkdId !== false && $lkdId !== null && $lkdId !== '')
) {
  $_SESSION['complaint_flash'] = ['type' => 'danger', 'message' => 'Data wilayah hanya dapat dikirim untuk kategori Data LKD.'];
  header('Location: ../dashboard.php?menu=pengaduan');
  exit;
}

try {
  $connection = require __DIR__ . '/koneksi.php';
  if ($category === 'Data LKD') {
    $masterExists = $connection->prepare(
      'SELECT lkd.id
       FROM lkd
       JOIN desa ON desa.id = lkd.desa_id
       JOIN kecamatan ON kecamatan.nama_kecamatan = desa.kecamatan
       WHERE desa.id = ? AND lkd.id = ?'
    );
    $masterExists->execute([$villageId, $lkdId]);
    if (!$masterExists->get_result()->fetch_assoc()) {
      $masterExists->close();
      $connection->close();
      $_SESSION['complaint_flash'] = ['type' => 'danger', 'message' => 'Data kecamatan, desa, atau LKD yang dipilih belum tersedia. Lengkapi data master terlebih dahulu.'];
      header('Location: ../dashboard.php?menu=pengaduan');
      exit;
    }
    $masterExists->close();
  }

  $linkedVillageId = $category === 'Data LKD' ? $villageId : null;
  $linkedLkdId = $category === 'Data LKD' ? $lkdId : null;
  $statement = $connection->prepare(
    'INSERT INTO pengaduan (user_id, desa_id, lkd_id, judul, kategori, isi) VALUES (?, ?, ?, ?, ?, ?)'
  );
  $statement->execute([(int) $_SESSION['user_id'], $linkedVillageId, $linkedLkdId, $title, $category, $body]);
  $statement->close();
  $connection->close();
  $_SESSION['complaint_flash'] = ['type' => 'success', 'message' => 'Pengaduan berhasil dikirim. Anda dapat memantau statusnya di halaman ini.'];
} catch (mysqli_sql_exception $exception) {
  error_log('Pengaduan pengguna: ' . $exception->getMessage());
  $_SESSION['complaint_flash'] = ['type' => 'danger', 'message' => 'Pengaduan belum dapat disimpan karena kesalahan server. Silakan coba lagi.'];
} catch (RuntimeException $exception) {
  error_log('Pengaduan pengguna: ' . $exception->getMessage());
  $_SESSION['complaint_flash'] = ['type' => 'danger', 'message' => 'Pengaduan belum dapat disimpan karena kesalahan server. Silakan coba lagi.'];
}

header('Location: ../dashboard.php?menu=pengaduan');
exit;
