<?php
/**
 * Laporan publikasi data master; akses halaman dibatasi untuk administrator di dashboard.php.
 */
$connection = require __DIR__ . '/../config/koneksi.php';
$districtRows = $connection
  ->query('SELECT nama_kecamatan FROM kecamatan ORDER BY nama_kecamatan')
  ->fetch_all(MYSQLI_ASSOC);
$districtNames = array_column($districtRows, 'nama_kecamatan');
$districtFilter = $_GET['kecamatan'] ?? '';
$selectedDistrict = is_string($districtFilter) ? trim($districtFilter) : '';
$villageFilter = $_GET['desa_id'] ?? '';
$selectedVillageId = !is_string($villageFilter)
  ? false
  : ($villageFilter === '' ? 0 : filter_var($villageFilter, FILTER_VALIDATE_INT));
$selectedVillageName = '';
$reportError = '';

if (!is_string($districtFilter) || !is_string($villageFilter)) {
  $reportError = 'Filter wilayah tidak valid.';
}
if ($selectedDistrict !== '' && !in_array($selectedDistrict, $districtNames, true)) {
  $selectedDistrict = '';
  $reportError = 'Kecamatan yang dipilih tidak tersedia.';
}

$villageOptions = [];
if ($selectedDistrict !== '') {
  $villageStatement = $connection->prepare('SELECT id, nama_desa FROM desa WHERE kecamatan = ? ORDER BY nama_desa');
  $villageStatement->execute([$selectedDistrict]);
  $villageOptions = $villageStatement->get_result()->fetch_all(MYSQLI_ASSOC);
}

if ($selectedVillageId === false || $selectedVillageId === null || $selectedVillageId < 0) {
  $selectedVillageId = 0;
  $reportError = 'Filter desa tidak valid.';
}
if ($selectedVillageId > 0) {
  $validVillage = false;
  foreach ($villageOptions as $villageOption) {
    if ((int) $villageOption['id'] === $selectedVillageId) {
      $validVillage = true;
      $selectedVillageName = $villageOption['nama_desa'];
      break;
    }
  }
  if (!$validVillage) {
    $selectedVillageId = 0;
    $selectedVillageName = '';
    $reportError = 'Desa yang dipilih tidak termasuk dalam kecamatan tersebut.';
  }
}

if ($reportError !== '') {
  $reportRows = [];
} else {
  $reportStatement = $connection->prepare(
    "SELECT kecamatan.nama_kecamatan, desa.nama_desa, desa.lengkap,
            COUNT(lkd.id) AS total_lkd,
            GROUP_CONCAT(CONCAT(lkd.jenis, ' (', IF(lkd.status = 'aktif', 'Aktif', 'Tidak aktif'), ')')
              ORDER BY lkd.jenis SEPARATOR ', ') AS daftar_lkd
     FROM desa
     JOIN kecamatan ON kecamatan.nama_kecamatan = desa.kecamatan
     LEFT JOIN lkd ON lkd.desa_id = desa.id
     WHERE (? = '' OR kecamatan.nama_kecamatan = ?)
       AND (? = 0 OR desa.id = ?)
     GROUP BY desa.id, kecamatan.nama_kecamatan, desa.nama_desa, desa.lengkap
     ORDER BY kecamatan.nama_kecamatan, desa.nama_desa"
  );
  $reportStatement->execute([$selectedDistrict, $selectedDistrict, $selectedVillageId, $selectedVillageId]);
  $reportRows = $reportStatement->get_result()->fetch_all(MYSQLI_ASSOC);
}
?>
<section class="page-section active" id="laporan">
  <div class="card-lkd">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
      <div>
        <h2 class="card-title-lkd mb-1">Laporan Data Master LKD</h2>
        <p class="text-muted mb-0">Pilih kecamatan dan desa untuk menyaring rekap data LKD.</p>
      </div>
      <div class="report-actions d-flex flex-wrap gap-2">
        <button class="btn btn-outline-secondary" type="button" onclick="window.print()">
          <i class="bi bi-printer me-1"></i>Cetak
        </button>
        <a class="btn btn-primary" href="config/export_report.php?kecamatan=<?= rawurlencode($selectedDistrict) ?>&amp;desa_id=<?= $selectedVillageId ?>">
          <i class="bi bi-download me-1"></i>Ekspor CSV
        </a>
      </div>
    </div>

    <?php if ($reportError !== ''): ?>
      <div class="alert alert-warning" role="alert"><?= htmlspecialchars($reportError, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <form class="report-filters row g-3 align-items-end mb-4" method="get" action="dashboard.php" data-report-filter>
      <input type="hidden" name="menu" value="laporan">
      <div class="col-12 col-md-5">
        <label class="form-label" for="reportDistrict">Kecamatan</label>
        <select class="form-select" id="reportDistrict" name="kecamatan" data-report-district>
          <option value="">Semua kecamatan</option>
          <?php foreach ($districtNames as $districtName): ?>
            <option value="<?= htmlspecialchars($districtName, ENT_QUOTES, 'UTF-8') ?>" <?= $selectedDistrict === $districtName ? 'selected' : '' ?>><?= htmlspecialchars($districtName, ENT_QUOTES, 'UTF-8') ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-12 col-md-5">
        <label class="form-label" for="reportVillage">Desa</label>
        <select class="form-select" id="reportVillage" name="desa_id" <?= $selectedDistrict === '' ? 'disabled' : '' ?>>
          <option value=""><?= $selectedDistrict === '' ? 'Pilih kecamatan terlebih dahulu' : 'Semua desa' ?></option>
          <?php foreach ($villageOptions as $villageOption): ?>
            <option value="<?= (int) $villageOption['id'] ?>" <?= $selectedVillageId === (int) $villageOption['id'] ? 'selected' : '' ?>><?= htmlspecialchars($villageOption['nama_desa'], ENT_QUOTES, 'UTF-8') ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-12 col-md-2 d-flex gap-2">
        <button class="btn btn-primary flex-grow-1" type="submit"><i class="bi bi-funnel me-1"></i>Filter</button>
        <a class="btn btn-outline-secondary" href="dashboard.php?menu=laporan" aria-label="Reset filter"><i class="bi bi-arrow-counterclockwise"></i></a>
      </div>
    </form>

    <div class="d-flex justify-content-between small text-muted mb-2">
      <span>Filter: <?= htmlspecialchars($selectedDistrict !== '' ? $selectedDistrict : 'Semua kecamatan', ENT_QUOTES, 'UTF-8') ?><?= $selectedVillageId > 0 ? ' · ' . htmlspecialchars($selectedVillageName, ENT_QUOTES, 'UTF-8') : '' ?></span>
      <span><?= count($reportRows) ?> desa</span>
    </div>
    <div class="table-responsive">
      <table class="table table-hover align-middle report-table mb-0">
        <thead>
          <tr><th>No.</th><th>Kecamatan</th><th>Desa</th><th>Jumlah LKD</th><th>Data LKD</th><th>Kelengkapan</th></tr>
        </thead>
        <tbody>
          <?php if ($reportRows): ?>
            <?php foreach ($reportRows as $index => $reportRow): ?>
              <tr>
                <td><?= $index + 1 ?></td>
                <td><?= htmlspecialchars($reportRow['nama_kecamatan'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($reportRow['nama_desa'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= (int) $reportRow['total_lkd'] ?></td>
                <td><?= htmlspecialchars($reportRow['daftar_lkd'] ?: 'Belum ada data LKD', ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= (int) $reportRow['lengkap'] === 1 ? 'Lengkap' : 'Belum lengkap' ?></td>
              </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr><td class="text-center text-muted py-4" colspan="6">Belum ada data desa untuk filter ini.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</section>
