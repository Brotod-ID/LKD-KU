<?php

/**
 * Endpoint admin untuk memperbarui status dan tanggapan pengaduan pengguna.
 */
require __DIR__ . '/session.php';
startAppSession();

if (
  !isset($_SESSION['logged_in'], $_SESSION['role'])
  || $_SESSION['logged_in'] !== true
  || $_SESSION['role'] !== 'admin'
) {
  http_response_code(403);
  exit('Akses ditolak.');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  http_response_code(405);
  header('Allow: POST');
  exit('Metode tidak diizinkan.');
}

$redirect = 'Location: ../dashboard.php?menu=pengaduan';
$csrfToken = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : '';
if (!isset($_SESSION['complaint_csrf']) || !hash_equals($_SESSION['complaint_csrf'], $csrfToken)) {
  $_SESSION['complaint_flash'] = ['type' => 'danger', 'message' => 'Sesi formulir tidak valid. Muat ulang halaman dan coba lagi.'];
  header($redirect);
  exit;
}

$complaintIdInput = $_POST['complaint_id'] ?? null;
$complaintId = is_string($complaintIdInput) ? filter_var($complaintIdInput, FILTER_VALIDATE_INT) : false;
$status = is_string($_POST['status'] ?? null) ? $_POST['status'] : '';
$response = is_string($_POST['respon_admin'] ?? null) ? trim($_POST['respon_admin']) : '';
$updateMaster = ($_POST['update_master'] ?? '') === '1';
$masterVillageName = is_string($_POST['master_nama_desa'] ?? null) ? trim($_POST['master_nama_desa']) : '';
$masterDistrict = is_string($_POST['master_kecamatan'] ?? null) ? trim($_POST['master_kecamatan']) : '';
$masterType = is_string($_POST['master_jenis'] ?? null) ? $_POST['master_jenis'] : '';
$masterStatus = is_string($_POST['master_status'] ?? null) ? $_POST['master_status'] : '';
$allowedStatuses = ['baru', 'diproses', 'selesai'];
$allowedTypes = ['RT', 'RW', 'PKK', 'Posyandu', 'LPM', 'Karang Taruna'];

if (
  $complaintId === false
  || $complaintId === null
  || $complaintId < 1
  || !in_array($status, $allowedStatuses, true)
  || mb_strlen($response, 'UTF-8') > 5000
  || ($updateMaster && (
    $masterVillageName === ''
    || mb_strlen($masterVillageName, 'UTF-8') > 100
    || $masterDistrict === ''
    || !in_array($masterType, $allowedTypes, true)
    || !in_array($masterStatus, ['aktif', 'tidak_aktif'], true)
  ))
) {
  $_SESSION['complaint_flash'] = ['type' => 'danger', 'message' => 'Status atau tanggapan tidak valid. Periksa kembali isian Anda.'];
  header($redirect);
  exit;
}

try {
  $connection = require __DIR__ . '/koneksi.php';
  $connection->begin_transaction();
  $exists = $connection->prepare('SELECT id, desa_id, lkd_id FROM pengaduan WHERE id = ? FOR UPDATE');
  $exists->execute([$complaintId]);
  $complaint = $exists->get_result()->fetch_assoc();
  $exists->close();
  if (!$complaint) {
    throw new RuntimeException('Pengaduan tidak ditemukan atau sudah dihapus.');
  }

  if ($updateMaster) {
    if (!$complaint['desa_id'] || !$complaint['lkd_id']) {
      throw new RuntimeException('Pengaduan ini tidak memiliki data master terkait yang dapat diperbarui.');
    }
    $masterRecord = $connection->prepare(
      'SELECT lkd.id
       FROM lkd JOIN desa ON desa.id = lkd.desa_id
       WHERE lkd.id = ? AND desa.id = ?
       FOR UPDATE'
    );
    $masterRecord->execute([(int) $complaint['lkd_id'], (int) $complaint['desa_id']]);
    if (!$masterRecord->get_result()->fetch_assoc()) {
      throw new RuntimeException('Data LKD terkait sudah tidak tersedia.');
    }
    $masterRecord->close();

    $districtExists = $connection->prepare('SELECT id FROM kecamatan WHERE nama_kecamatan = ?');
    $districtExists->execute([$masterDistrict]);
    if (!$districtExists->get_result()->fetch_assoc()) {
      throw new RuntimeException('Kecamatan master yang dipilih tidak tersedia.');
    }
    $districtExists->close();

    $updateVillage = $connection->prepare('UPDATE desa SET nama_desa = ?, kecamatan = ? WHERE id = ?');
    $updateVillage->execute([$masterVillageName, $masterDistrict, (int) $complaint['desa_id']]);
    $updateVillage->close();
    $updateLkd = $connection->prepare('UPDATE lkd SET jenis = ?, status = ? WHERE id = ?');
    $updateLkd->execute([$masterType, $masterStatus, (int) $complaint['lkd_id']]);
    $updateLkd->close();
  }

  $statement = $connection->prepare('UPDATE pengaduan SET status = ?, respon_admin = ? WHERE id = ?');
  $statement->execute([$status, $response === '' ? null : $response, $complaintId]);
  $statement->close();
  $connection->commit();
  $connection->close();
  $_SESSION['complaint_flash'] = [
    'type' => 'success',
    'message' => $updateMaster
      ? 'Data master terkait, status, dan tanggapan pengaduan berhasil disimpan.'
      : 'Status dan tanggapan pengaduan berhasil disimpan.'
  ];
} catch (mysqli_sql_exception $exception) {
  if (isset($connection) && $connection instanceof mysqli) {
    $connection->rollback();
    $connection->close();
  }
  error_log('Tanggapan pengaduan admin: ' . $exception->getMessage());
  $_SESSION['complaint_flash'] = ['type' => 'danger', 'message' => 'Perubahan belum dapat disimpan. Periksa kemungkinan data duplikat lalu coba lagi.'];
} catch (RuntimeException $exception) {
  if (isset($connection) && $connection instanceof mysqli) {
    $connection->rollback();
    $connection->close();
  }
  error_log('Tanggapan pengaduan admin: ' . $exception->getMessage());
  $_SESSION['complaint_flash'] = ['type' => 'danger', 'message' => $exception->getMessage()];
}

header($redirect);
exit;
