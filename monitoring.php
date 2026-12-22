<?php
/**
 * Menyajikan rekap kegiatan per tahun dan indikator kinerja dari database.
 * Tahun kegiatan dapat dipilih melalui query string; pengelolaan datanya ada di Pengaturan.
 */
$connection = require __DIR__ . '/../config/koneksi.php';
$availableYears = array_map(
  static fn (array $row): int => (int) $row['tahun'],
  $connection->query('SELECT DISTINCT tahun FROM kegiatan_lkd ORDER BY tahun DESC')->fetch_all(MYSQLI_ASSOC)
);
$selectedYear = filter_var($_GET['tahun'] ?? null, FILTER_VALIDATE_INT);
if (!$selectedYear || !in_array($selectedYear, $availableYears, true)) {
  $selectedYear = $availableYears[0] ?? (int) date('Y');
}
$activityStatement = $connection->prepare(
  'SELECT jenis, SUM(jumlah) AS total_kegiatan, COUNT(*) AS bulan_terlapor
   FROM kegiatan_lkd WHERE tahun = ? GROUP BY jenis
   ORDER BY jenis'
);
$activityStatement->execute([$selectedYear]);
$activitySummary = $activityStatement->get_result()->fetch_all(MYSQLI_ASSOC);
$indicators = $connection->query('SELECT nama, nilai, status FROM indikator_kinerja ORDER BY id')->fetch_all(MYSQLI_ASSOC);
$totalActivities = array_sum(array_map(static fn (array $row): int => (int) $row['total_kegiatan'], $activitySummary));
?>
<section class="page-section active" id="monitoring">
  <div class="card-lkd">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
      <div>
        <h2 class="card-title-lkd mb-1">Monitoring &amp; Evaluasi</h2>
        <p class="text-muted mb-0">Rekap kegiatan dan indikator kinerja yang dikelola melalui database.</p>
      </div>
      <form class="d-flex align-items-center gap-2" method="get" action="dashboard.php">
        <input type="hidden" name="menu" value="monitoring">
        <label class="form-label mb-0" for="monitoringYear">Tahun</label>
        <select class="form-select" id="monitoringYear" name="tahun" onchange="this.form.submit()">
          <?php if (!$availableYears): ?>
            <option value="<?= (int) $selectedYear ?>"><?= (int) $selectedYear ?></option>
          <?php else: ?>
            <?php foreach ($availableYears as $year): ?>
              <option value="<?= $year ?>" <?= $year === $selectedYear ? 'selected' : '' ?>><?= $year ?></option>
            <?php endforeach; ?>
          <?php endif; ?>
        </select>
      </form>
    </div>

    <div class="kpi-box mb-4" style="background:var(--lkd-blue-soft-bg)">
      <div class="kt"><i class="bi bi-calendar-check kpi-ic" style="color:var(--lkd-blue)"></i> Total kegiatan tercatat pada <?= (int) $selectedYear ?></div>
      <div class="kv" style="color:var(--lkd-blue)"><?= number_format($totalActivities, 0, ',', '.') ?></div>
    </div>

    <h3 class="h6">Rekap kegiatan per jenis LKD</h3>
    <?php if ($activitySummary): ?>
      <div class="table-responsive mb-4">
        <table class="table table-hover align-middle">
          <thead><tr><th>Jenis LKD</th><th>Total kegiatan</th><th>Bulan terlapor</th><th>Cakupan pelaporan</th></tr></thead>
          <tbody>
            <?php foreach ($activitySummary as $activity): ?>
              <?php $reportingPercentage = min(100, (int) $activity['bulan_terlapor'] / 12 * 100); ?>
              <tr>
                <td><?= htmlspecialchars($activity['jenis'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= number_format((int) $activity['total_kegiatan'], 0, ',', '.') ?></td>
                <td><?= (int) $activity['bulan_terlapor'] ?>/12</td>
                <td>
                  <div class="d-flex align-items-center gap-2">
                    <div class="progress flex-grow-1" role="progressbar" aria-label="Cakupan pelaporan <?= htmlspecialchars($activity['jenis'], ENT_QUOTES, 'UTF-8') ?>" aria-valuenow="<?= (int) round($reportingPercentage) ?>" aria-valuemin="0" aria-valuemax="100">
                      <div class="progress-bar" style="width:<?= $reportingPercentage ?>%"></div>
                    </div>
                    <span class="small"><?= number_format($reportingPercentage, 0) ?>%</span>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <p class="text-muted">Belum ada data kegiatan untuk tahun <?= (int) $selectedYear ?>. Administrator dapat mengisi data melalui Pengaturan &gt; Kegiatan LKD.</p>
    <?php endif; ?>

    <h3 class="h6">Indikator kinerja</h3>
    <?php if ($indicators): ?>
      <div class="row g-3">
        <?php foreach ($indicators as $indicator): ?>
          <div class="col-12 col-sm-6 col-lg-3">
            <div class="kpi-box" style="background:var(--lkd-blue-soft-bg)">
              <div class="kt"><?= htmlspecialchars($indicator['nama'], ENT_QUOTES, 'UTF-8') ?></div>
              <div class="kv" style="color:var(--lkd-blue)"><?= number_format((float) $indicator['nilai'], 1, ',', '.') ?>%</div>
              <div class="ks text-muted"><?= htmlspecialchars($indicator['status'], ENT_QUOTES, 'UTF-8') ?></div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <p class="text-muted mb-0">Belum ada indikator kinerja yang diatur.</p>
    <?php endif; ?>
  </div>
</section>
