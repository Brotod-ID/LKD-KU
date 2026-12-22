<?php
/**
 * Menyajikan total LKD, agregat kegiatan terbaru, dan indikator kinerja.
 * Sumber datanya dikelola melalui Pengaturan dan ditampilkan dalam kartu statistik.
 */
$connection = require __DIR__ . '/../config/koneksi.php';
$indicators = $connection->query('SELECT nama, nilai, status, ikon, warna FROM indikator_kinerja ORDER BY id')->fetch_all(MYSQLI_ASSOC);
$indicatorStyles = [
  'blue' => ['background' => 'var(--lkd-blue-soft-bg)', 'color' => 'var(--lkd-blue)'],
  'green' => ['background' => 'var(--lkd-green-soft)', 'color' => 'var(--lkd-green)'],
  'teal' => ['background' => '#e6faf7', 'color' => 'var(--c-pkk)'],
  'amber' => ['background' => 'var(--lkd-amber-soft)', 'color' => 'var(--lkd-amber)'],
];
$activitySummary = $connection->query('SELECT COALESCE(MAX(tahun), YEAR(CURDATE())) AS tahun, COALESCE(SUM(jumlah), 0) AS total FROM kegiatan_lkd WHERE tahun = (SELECT MAX(tahun) FROM kegiatan_lkd)')->fetch_assoc();
$totalLkd = (int) $connection->query('SELECT COUNT(*) AS total FROM lkd')->fetch_assoc()['total'];
$activityYear = (int) $connection->query('SELECT COALESCE(MAX(tahun), YEAR(CURDATE())) AS tahun FROM kegiatan_lkd')->fetch_assoc()['tahun'];
$activityTypes = ['RT', 'RW', 'PKK', 'Posyandu', 'LPM', 'Karang Taruna'];
$activityStatement = $connection->prepare('SELECT jenis, bulan, SUM(jumlah) AS jumlah FROM kegiatan_lkd WHERE tahun = ? GROUP BY jenis, bulan ORDER BY bulan, jenis');
$activityStatement->execute([$activityYear]);
$activities = $activityStatement->get_result()->fetch_all(MYSQLI_ASSOC);
$activityChart = [];
foreach ($activityTypes as $type) {
  $activityChart[$type] = array_fill(0, 12, 0);
}
foreach ($activities as $activity) {
  $activityChart[$activity['jenis']][(int) $activity['bulan'] - 1] = (int) $activity['jumlah'];
}
$activityMax = 0;
foreach ($activityChart as $values) {
  $activityMax = max($activityMax, ...$values);
}
$activityColors = [
  'RT' => 'var(--c-rt)',
  'RW' => 'var(--c-rw)',
  'PKK' => 'var(--c-pkk)',
  'Posyandu' => 'var(--c-posyandu)',
  'LPM' => 'var(--c-lpm)',
  'Karang Taruna' => 'var(--c-karang)',
];
$activityGroups = [
  ['title' => 'Tren Kegiatan LKD ' . $activityYear, 'types' => ['RT', 'RW', 'PKK']],
  ['title' => 'Tren Kegiatan LKD ' . $activityYear, 'types' => ['Posyandu', 'LPM', 'Karang Taruna']],
];
?>
<section class="page-section active" id="statistik">
  <div class="card-lkd">
    <h2 class="card-title-lkd">Statistik &amp; Analitik</h2>
    <div class="row g-3">
      <div class="col-12 col-sm-6 col-lg-4">
        <div class="kpi-box" style="background:var(--lkd-blue-soft-bg)">
          <div class="kt"><i class="bi bi-people-fill kpi-ic" style="color:var(--lkd-blue)"></i> Total LKD terdaftar</div>
          <div class="kv" style="color:var(--lkd-blue)"><?= number_format($totalLkd, 0, ',', '.') ?></div>
        </div>
      </div>
      <div class="col-12 col-sm-6 col-lg-4">
        <div class="kpi-box" style="background:var(--lkd-green-soft)">
          <div class="kt"><i class="bi bi-calendar-check kpi-ic" style="color:var(--lkd-green)"></i> Kegiatan tahun <?= (int) $activitySummary['tahun'] ?></div>
          <div class="kv" style="color:var(--lkd-green)"><?= number_format((int) $activitySummary['total'], 0, ',', '.') ?></div>
        </div>
      </div>
      <?php foreach ($indicators as $indicator): ?>
        <?php $style = $indicatorStyles[$indicator['warna']] ?? $indicatorStyles['blue']; ?>
        <div class="col-12 col-sm-6 col-lg-4">
          <div class="kpi-box" style="background:<?= $style['background'] ?>">
            <div class="kt"><i class="bi <?= htmlspecialchars($indicator['ikon'], ENT_QUOTES, 'UTF-8') ?> kpi-ic" style="color:<?= $style['color'] ?>"></i> <?= htmlspecialchars($indicator['nama'], ENT_QUOTES, 'UTF-8') ?></div>
            <div class="kv" style="color:<?= $style['color'] ?>"><?= number_format((float) $indicator['nilai'], 1, ',', '.') ?>%</div>
            <div class="ks" style="color:<?= $style['color'] ?>"><?= htmlspecialchars($indicator['status'], ENT_QUOTES, 'UTF-8') ?></div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
    <?php if (!$indicators): ?>
      <p class="text-muted mt-3 mb-0">Belum ada indikator kinerja. Administrator dapat mengelolanya melalui menu Pengaturan.</p>
    <?php endif; ?>
  </div>
  <div class="row g-3 mt-1">
    <?php foreach ($activityGroups as $group): ?>
      <?php
      $groupSeries = array_intersect_key($activityChart, array_flip($group['types']));
      $groupColors = array_intersect_key($activityColors, array_flip($group['types']));
      ?>
      <div class="col-12 col-xl-6">
        <div class="card-lkd h-100">
          <h2 class="card-title-lkd"><?= htmlspecialchars($group['title'], ENT_QUOTES, 'UTF-8') ?></h2>
          <div class="line-legend">
            <?php foreach ($group['types'] as $type): ?>
              <span class="li"><span class="dot" style="background:<?= $activityColors[$type] ?>"></span><?= htmlspecialchars($type, ENT_QUOTES, 'UTF-8') ?></span>
            <?php endforeach; ?>
          </div>
          <?php if ($activities): ?>
            <div class="statistik-trend-chart"
              data-year="<?= $activityYear ?>"
              data-max="<?= $activityMax ?>"
              data-series='<?= htmlspecialchars(json_encode($groupSeries), ENT_QUOTES, 'UTF-8') ?>'
              data-colors='<?= htmlspecialchars(json_encode($groupColors), ENT_QUOTES, 'UTF-8') ?>'></div>
          <?php else: ?>
            <p class="text-muted small mb-0">Belum ada data kegiatan untuk tahun <?= $activityYear ?>.</p>
          <?php endif; ?>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
  <?php if ($activities): ?>
    <script>
      document.querySelectorAll(".statistik-trend-chart").forEach((el) => {
        const months = ["Jan", "Feb", "Mar", "Apr", "Mei", "Jun", "Jul", "Agu", "Sep", "Okt", "Nov", "Des"];
        const series = JSON.parse(el.dataset.series);
        const colors = JSON.parse(el.dataset.colors);
        const width = 500;
        const height = 260;
        const pad = { left: 44, right: 12, top: 16, bottom: 30 };
        const maxY = Math.max(100, Math.ceil(Number(el.dataset.max) / 250) * 250);
        const innerWidth = width - pad.left - pad.right;
        const innerHeight = height - pad.top - pad.bottom;
        const x = (index) => pad.left + (index / (months.length - 1)) * innerWidth;
        const y = (value) => pad.top + innerHeight - (value / maxY) * innerHeight;
        let grid = "";
        let labels = "";
        let paths = "";

        for (let index = 0; index <= 4; index++) {
          const value = (maxY / 4) * index;
          const position = y(value);
          grid += `<line x1="${pad.left}" y1="${position}" x2="${width - pad.right}" y2="${position}" stroke="#eef1f6"/>`;
          grid += `<text x="${pad.left - 8}" y="${position + 4}" text-anchor="end" font-size="10" fill="#9aa2b1">${value}</text>`;
        }

        months.forEach((month, index) => {
          labels += `<text x="${x(index)}" y="${height - 8}" text-anchor="middle" font-size="10" fill="#9aa2b1">${month}</text>`;
        });

        Object.entries(series).forEach(([type, values]) => {
          const points = values.map(Number);
          const line = points.map((value, index) => `${index === 0 ? "M" : "L"} ${x(index)} ${y(value)}`).join(" ");
          paths += `<path d="${line}" fill="none" stroke="${colors[type]}" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>`;
          points.forEach((value, index) => {
            paths += `<circle cx="${x(index)}" cy="${y(value)}" r="3" fill="#fff" stroke="${colors[type]}" stroke-width="2"/>`;
          });
        });

        el.innerHTML = `<svg viewBox="0 0 ${width} ${height}" width="100%" role="img" aria-label="Tren kegiatan LKD ${el.dataset.year}"><g>${grid}${labels}${paths}</g></svg>`;
      });
    </script>
  <?php endif; ?>
</section>
