<?php
/**
 * Beranda dashboard: merangkum LKD, desa, program, kegiatan, indikator, peta, dan berita.
 * Data berasal dari database melalui config/koneksi.php; grafik/peta dirender oleh js/main.js.
 */
$connection = require __DIR__ . '/../config/koneksi.php';

/** Mengambil seluruh baris hasil query dashboard dalam bentuk array asosiatif. */
function dashboardRows(mysqli $connection, string $query): array
{
  $result = $connection->query($query);
  return $result->fetch_all(MYSQLI_ASSOC);
}

/** Memformat angka dashboard dengan pemisah ribuan Indonesia. */
function dashboardNumber($value): string
{
  return number_format((float) $value, 0, ',', '.');
}

// Agregat utama dipakai oleh kartu ringkasan dan perhitungan persentase beranda.
$summary = $connection->query(
  "SELECT COUNT(*) AS total_lkd,
      SUM(status = 'aktif') AS aktif,
      SUM(status = 'tidak_aktif') AS tidak_aktif
   FROM lkd"
)->fetch_assoc();
$totalDesa = (int) $connection->query("SELECT COUNT(*) AS total FROM desa")->fetch_assoc()['total'];
$desaLengkap = (int) $connection->query("SELECT COUNT(*) AS total FROM desa WHERE lengkap = 1")->fetch_assoc()['total'];
$desaDenganLkd = (int) $connection->query('SELECT COUNT(DISTINCT desa_id) AS total FROM lkd')->fetch_assoc()['total'];
$totalLkd = (int) ($summary['total_lkd'] ?? 0);
$lkdAktif = (int) ($summary['aktif'] ?? 0);
$lkdTidakAktif = (int) ($summary['tidak_aktif'] ?? 0);
$activePercentage = $totalLkd > 0 ? ($lkdAktif / $totalLkd) * 100 : 0;
$inactivePercentage = $totalLkd > 0 ? ($lkdTidakAktif / $totalLkd) * 100 : 0;
$completePercentage = $totalDesa > 0 ? ($desaLengkap / $totalDesa) * 100 : 0;
$coveragePercentage = $totalDesa > 0 ? ($desaDenganLkd / $totalDesa) * 100 : 0;

// Bentuk seri grafik dan data peta sebagai atribut data yang dibaca oleh js/main.js.
$typeRows = dashboardRows($connection, "SELECT jenis, COUNT(*) AS total FROM lkd GROUP BY jenis ORDER BY FIELD(jenis, 'RT', 'RW', 'PKK', 'Posyandu', 'LPM', 'Karang Taruna')");
$typeTotals = array_fill_keys(['RT', 'RW', 'PKK', 'Posyandu', 'LPM', 'Karang Taruna'], 0);
foreach ($typeRows as $row) {
  $typeTotals[$row['jenis']] = (int) $row['total'];
}
$typePercentages = [];
foreach ($typeTotals as $type => $total) {
  $typePercentages[$type] = $totalLkd > 0 ? round(($total / $totalLkd) * 100) : 0;
}

$programs = dashboardRows($connection, "SELECT nama_program, jumlah_desa, status, ikon FROM program_lkd ORDER BY jumlah_desa DESC, nama_program LIMIT 4");
$news = dashboardRows($connection, "SELECT judul, url, tanggal FROM berita ORDER BY tanggal DESC LIMIT 3");
$activityYear = (int) $connection->query('SELECT COALESCE(MAX(tahun), YEAR(CURDATE())) AS tahun FROM kegiatan_lkd')->fetch_assoc()['tahun'];
$activityStatement = $connection->prepare('SELECT jenis, bulan, SUM(jumlah) AS jumlah FROM kegiatan_lkd WHERE tahun = ? GROUP BY jenis, bulan ORDER BY bulan, jenis');
$activityStatement->execute([$activityYear]);
$activities = $activityStatement->get_result()->fetch_all(MYSQLI_ASSOC);
$activityChart = [];
foreach (array_keys($typeTotals) as $type) {
  $activityChart[$type] = array_fill(0, 12, 0);
}
foreach ($activities as $activity) {
  $activityChart[$activity['jenis']][(int) $activity['bulan'] - 1] = (int) $activity['jumlah'];
}
$indicators = dashboardRows($connection, "SELECT nama, nilai, status, ikon, warna FROM indikator_kinerja ORDER BY id");
$loadDistrictMapData = require __DIR__ . '/../config/map_data.php';
[$districtNames, $districtTotals, $districtRanges] = $loadDistrictMapData($connection);
$typeColors = ['RT' => 'var(--c-rt)', 'RW' => 'var(--c-rw)', 'PKK' => 'var(--c-pkk)', 'Posyandu' => 'var(--c-posyandu)', 'LPM' => 'var(--c-lpm)', 'Karang Taruna' => 'var(--c-karang)'];
$indicatorStyles = [
  'blue' => ['background' => 'var(--lkd-blue-soft-bg)', 'color' => 'var(--lkd-blue)'],
  'green' => ['background' => 'var(--lkd-green-soft)', 'color' => 'var(--lkd-green)'],
  'teal' => ['background' => '#e6faf7', 'color' => 'var(--c-pkk)'],
  'amber' => ['background' => 'var(--lkd-amber-soft)', 'color' => 'var(--lkd-amber)']
];
?>
<!-- Kartu ringkasan, visualisasi, dan daftar ringkas yang menghubungkan pengguna ke halaman detail. -->
<section class="page-section active" id="beranda">
  <div class="row g-3">
    <div class="col-12 col-sm-6 col-xl-3">
      <div class="card-lkd stat-card">
        <div>
          <div class="stat-label">Total LKD Terdaftar</div>
          <div class="stat-value"><?= dashboardNumber($totalLkd) ?></div>
          <div class="stat-foot">Cakupan <?= dashboardNumber($desaDenganLkd) ?>/<?= dashboardNumber($totalDesa) ?> desa (<?= number_format($coveragePercentage, 1, ',', '.') ?>%)</div>
        </div>
        <div class="stat-icon blue"><i class="bi bi-people-fill"></i></div>
      </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
      <div class="card-lkd stat-card on-green">
        <div>
          <div class="stat-label">LKD Aktif</div>
          <div class="stat-value text-success"><?= dashboardNumber($lkdAktif) ?></div>
          <div class="stat-foot"><?= number_format($activePercentage, 2, ',', '.') ?>% aktif</div>
        </div>
        <div class="stat-icon green"><i class="bi bi-check-circle-fill"></i></div>
      </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
      <div class="card-lkd stat-card on-amber">
        <div>
          <div class="stat-label">LKD Tidak Aktif</div>
          <div class="stat-value" style="color: var(--lkd-amber)"><?= dashboardNumber($lkdTidakAktif) ?></div>
          <div class="stat-foot"><?= number_format($inactivePercentage, 2, ',', '.') ?>% tidak aktif</div>
        </div>
        <div class="stat-icon amber"><i class="bi bi-exclamation-triangle-fill"></i></div>
      </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
      <div class="card-lkd stat-card">
        <div>
          <div class="stat-label">Desa dengan LKD Lengkap</div>
          <div class="stat-value"><?= dashboardNumber($desaLengkap) ?></div>
          <div class="stat-foot"><?= number_format($completePercentage, 2, ',', '.') ?>% dari total desa</div>
        </div>
        <div class="stat-icon purple"><i class="bi bi-bank2"></i></div>
      </div>
    </div>
  </div>

  <div class="row g-3 mt-1">
    <div class="col-12 col-xl-4">
      <div class="card-lkd">
        <h2 class="card-title-lkd">Sebaran LKD per Kecamatan</h2>
        <div class="map-wrap">
          <div class="map-svg" id="mapSvg" data-names='<?= htmlspecialchars(json_encode($districtNames), ENT_QUOTES, 'UTF-8') ?>' data-values='<?= htmlspecialchars(json_encode($districtTotals), ENT_QUOTES, 'UTF-8') ?>' data-ranges='<?= htmlspecialchars(json_encode($districtRanges), ENT_QUOTES, 'UTF-8') ?>'>
            <?= file_get_contents(__DIR__ . '/../map_kuningan/kuningan.svg') ?>
          </div>
          <div class="map-legend">
            <span class="lbl">Jumlah LKD</span>
            <?php foreach (array_reverse($districtRanges) as $range): ?>
              <?php $rangeLabel = $range['min'] === $range['max'] ? dashboardNumber($range['min']) : dashboardNumber($range['min']) . ' - ' . dashboardNumber($range['max']); ?>
              <span class="item"><span class="sw" style="background:<?= htmlspecialchars($range['color'], ENT_QUOTES, 'UTF-8') ?>"></span> <?= $rangeLabel ?></span>
            <?php endforeach; ?>
          </div>
        </div>
        <div class="d-flex justify-content-between align-items-center gap-2 mt-3">
          <select class="select-lkd" id="districtSelect" aria-label="Pilih Kecamatan">
            <option value="">Pilih Kecamatan</option>
            <?php foreach ($districtNames as $districtName): ?>
              <option value="<?= htmlspecialchars($districtName, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($districtName, ENT_QUOTES, 'UTF-8') ?></option>
            <?php endforeach; ?>
          </select>
          <a class="link-btn" href="dashboard.php?menu=pemetaan">Lihat Detail Peta <i class="bi bi-map"></i></a>
        </div>
        <p class="small text-muted mt-2 mb-0" id="mapSelection" aria-live="polite">Pilih kecamatan pada peta atau daftar untuk melihat jumlah LKD.</p>
      </div>
    </div>

    <div class="col-12 col-xl-4">
      <div class="card-lkd">
        <h2 class="card-title-lkd">Jenis LKD</h2>
        <div class="donut-wrap">
          <div id="donut" data-total="<?= $totalLkd ?>" data-values='<?= htmlspecialchars(json_encode($typeTotals), ENT_QUOTES, 'UTF-8') ?>'></div>
          <div class="donut-legend">
            <?php foreach ($typeTotals as $type => $total): ?>
              <div class="leg-item"><span class="dot" style="background:<?= $typeColors[$type] ?>"></span><span class="nm"><?= htmlspecialchars($type, ENT_QUOTES, 'UTF-8') ?></span><span class="vl"><?= $typePercentages[$type] ?>%</span></div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </div>

    <div class="col-12 col-xl-4">
      <div class="card-lkd">
        <h2 class="card-title-lkd">Kelengkapan LKD di Desa</h2>
        <?php foreach ($typeTotals as $type => $total): ?>
          <?php $typePercentage = $totalDesa > 0 ? round(($total / $totalDesa) * 100) : 0; ?>
          <div class="hbar-row">
            <div class="hbar-head"><span class="k"><?= htmlspecialchars($type, ENT_QUOTES, 'UTF-8') ?></span><span class="v"><?= dashboardNumber($total) ?> (<?= $typePercentage ?>%)</span></div>
            <div class="hbar-track"><div class="hbar-fill" style="width:<?= min(100, $typePercentage) ?>%;background:<?= $typeColors[$type] ?>"></div></div>
          </div>
        <?php endforeach; ?>
        <div class="d-flex justify-content-between text-muted small mt-2 px-1">
          <span>0%</span><span>25%</span><span>50%</span><span>75%</span><span>100%</span>
        </div>
        <div class="text-center text-muted small mt-1">Persentase desa dengan masing-masing jenis LKD</div>
      </div>
    </div>
  </div>

  <div class="row g-3 mt-1">
    <div class="col-12 col-xl-4">
      <div class="card-lkd">
        <h2 class="card-title-lkd">Program Prioritas LKD</h2>
        <?php foreach ($programs as $program): ?>
          <div class="prog-item">
            <span class="prog-ic" style="background:var(--lkd-blue-soft-bg);color:var(--lkd-blue)"><i class="bi <?= htmlspecialchars($program['ikon'], ENT_QUOTES, 'UTF-8') ?>"></i></span>
            <span class="flex-grow-1"><span class="prog-name d-block"><?= htmlspecialchars($program['nama_program'], ENT_QUOTES, 'UTF-8') ?></span></span>
            <span class="prog-desa"><?= dashboardNumber($program['jumlah_desa']) ?> Desa</span>
            <span class="badge-run"><?= htmlspecialchars($program['status'], ENT_QUOTES, 'UTF-8') ?></span>
          </div>
        <?php endforeach; ?>
        <a class="link-btn w-100 justify-content-center mt-3" href="dashboard.php?menu=program">Lihat Semua Program <i class="bi bi-arrow-right"></i></a>
      </div>
    </div>

    <div class="col-12 col-xl-4">
      <div class="card-lkd">
        <h2 class="card-title-lkd">Tren Kegiatan LKD <?= $activityYear ?></h2>
        <div class="line-legend">
          <span class="li"><span class="dot" style="background:var(--c-rt)"></span>RT</span>
          <span class="li"><span class="dot" style="background:var(--c-rw)"></span>RW</span>
          <span class="li"><span class="dot" style="background:var(--c-pkk)"></span>PKK</span>
          <span class="li"><span class="dot" style="background:var(--c-posyandu)"></span>Posyandu</span>
          <span class="li"><span class="dot" style="background:var(--c-lpm)"></span>LPM</span>
          <span class="li"><span class="dot" style="background:var(--c-karang)"></span>Karang Taruna</span>
        </div>
        <?php if ($activities): ?>
          <div id="lineChart" data-year="<?= $activityYear ?>" data-series='<?= htmlspecialchars(json_encode($activityChart), ENT_QUOTES, 'UTF-8') ?>'></div>
        <?php else: ?>
          <p class="text-muted small mb-0">Belum ada data kegiatan untuk tahun <?= $activityYear ?>.</p>
        <?php endif; ?>
        <a class="link-btn w-100 justify-content-center mt-3" href="dashboard.php?menu=statistik">Lihat Statistik <i class="bi bi-arrow-right"></i></a>
      </div>
    </div>

    <div class="col-12 col-xl-4">
      <div class="card-lkd">
        <h2 class="card-title-lkd">Berita &amp; Informasi Terbaru</h2>
        <?php if ($news): ?>
          <?php foreach ($news as $item): ?>
            <div class="news-item">
              <div>
                <div class="nt"><a href="<?= htmlspecialchars($item['url'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer"><?= htmlspecialchars($item['judul'], ENT_QUOTES, 'UTF-8') ?></a></div>
                <div class="nd"><i class="bi bi-calendar3"></i> <?= date('d F Y', strtotime($item['tanggal'])) ?></div>
              </div>
            </div>
          <?php endforeach; ?>
        <?php else: ?>
          <p class="text-muted small mb-0">Belum ada berita.</p>
        <?php endif; ?>
        <a class="link-btn w-100 justify-content-center mt-3" href="dashboard.php?menu=berita">Lihat Semua Berita <i class="bi bi-arrow-right"></i></a>
      </div>
    </div>
  </div>

  <div class="row g-3 mt-1">
    <div class="col-12 col-xl-8">
      <div class="card-lkd">
        <h2 class="card-title-lkd">Indikator Kinerja LKD Kabupaten Kuningan</h2>
        <div class="row g-3">
          <?php foreach ($indicators as $indicator): ?>
            <div class="col-12 col-sm-6 col-lg-3">
              <?php $indicatorStyle = $indicatorStyles[$indicator['warna']] ?? $indicatorStyles['blue']; ?>
              <div class="kpi-box" style="background:<?= $indicatorStyle['background'] ?>;color:<?= $indicatorStyle['color'] ?>">
                <div class="kt"><i class="bi <?= htmlspecialchars($indicator['ikon'], ENT_QUOTES, 'UTF-8') ?> kpi-ic" style="color:<?= $indicatorStyle['color'] ?>"></i> <?= htmlspecialchars($indicator['nama'], ENT_QUOTES, 'UTF-8') ?></div>
                <div class="kv" style="color:<?= $indicatorStyle['color'] ?>"><?= number_format((float) $indicator['nilai'], 1, ',', '.') ?>%</div>
                <div class="ks" style="color:<?= $indicatorStyle['color'] ?>"><?= htmlspecialchars($indicator['status'], ENT_QUOTES, 'UTF-8') ?> <i class="bi bi-arrow-up-short"></i></div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>

    <div class="col-12 col-xl-4">
      <div class="card-lkd">
        <h2 class="card-title-lkd">Akses Cepat</h2>
        <div class="row g-3">
          <div class="col-6 col-md-3 col-xl-6">
            <a class="qa-btn text-decoration-none" href="<?= $role === 'admin' ? 'dashboard.php?menu=pengaturan&tab=lkd' : 'dashboard.php?menu=pemetaan' ?>">
              <span class="qa-ic" style="background:var(--lkd-blue)"><i class="bi <?= $role === 'admin' ? 'bi-database-add' : 'bi-geo-alt-fill' ?>"></i></span>
              <span class="ql"><?= $role === 'admin' ? 'Kelola Data LKD' : 'Lihat Data LKD' ?></span>
            </a>
          </div>
          <div class="col-6 col-md-3 col-xl-6">
            <a class="qa-btn text-decoration-none" href="dashboard.php?menu=pemetaan">
              <span class="qa-ic" style="background:var(--c-posyandu)"><i class="bi bi-geo-alt-fill"></i></span>
              <span class="ql">Rekap Kecamatan</span>
            </a>
          </div>
          <?php if (!$isGuest): ?>
            <div class="col-6 col-md-3 col-xl-6">
              <a class="qa-btn text-decoration-none" href="<?= $role === 'admin' ? 'dashboard.php?menu=laporan' : 'config/export_report.php' ?>">
                <span class="qa-ic" style="background:var(--lkd-green)"><i class="bi bi-download"></i></span>
                <span class="ql"><?= $role === 'admin' ? 'Lihat Laporan' : 'Unduh Laporan' ?></span>
              </a>
            </div>
          <?php endif; ?>
          <?php if (!$isGuest): ?>
            <div class="col-6 col-md-3 col-xl-6">
              <a class="qa-btn text-decoration-none" href="dashboard.php?menu=pengaduan">
                <span class="qa-ic" style="background:var(--lkd-purple)"><i class="bi bi-journal-text"></i></span>
                <span class="ql">Kirim Aspirasi</span>
              </a>
            </div>
          <?php endif; ?>
          <?php if (!$isGuest): ?>
            <div class="col-6 col-md-3 col-xl-6">
              <a class="qa-btn text-decoration-none" href="dashboard.php?menu=dokumen">
                <span class="qa-ic" style="background:var(--lkd-blue)"><i class="bi bi-file-earmark-text"></i></span>
                <span class="ql">File Dokumen</span>
              </a>
            </div>
            <div class="col-6 col-md-3 col-xl-6">
              <a class="qa-btn text-decoration-none" href="dashboard.php?menu=monitoring">
                <span class="qa-ic" style="background:var(--lkd-green)"><i class="bi bi-check2-circle"></i></span>
                <span class="ql">Monitoring</span>
              </a>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</section>
