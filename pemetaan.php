<?php
/**
 * Menampilkan peta interaktif LKD per kecamatan beserta legenda rentang jumlah.
 * config/map_data.php mencocokkan data desa dengan path SVG; js/main.js memberi warna dan interaksi.
 */
$connection = require __DIR__ . '/../config/koneksi.php';
$loadDistrictMapData = require __DIR__ . '/../config/map_data.php';
[$districtNames, $districtTotals, $districtRanges] = $loadDistrictMapData($connection);
$districtMapLinks = $connection
  ->query('SELECT kecamatan, url FROM peta_kecamatan ORDER BY kecamatan')
  ->fetch_all(MYSQLI_ASSOC);
$masterRows = $connection->query(
  "SELECT kecamatan.nama_kecamatan, desa.nama_desa, desa.lengkap,
          COUNT(lkd.id) AS total_lkd,
          GROUP_CONCAT(CONCAT(lkd.jenis, ' (', IF(lkd.status = 'aktif', 'Aktif', 'Tidak aktif'), ')')
            ORDER BY lkd.jenis SEPARATOR ', ') AS daftar_lkd
   FROM kecamatan
   LEFT JOIN desa ON desa.kecamatan = kecamatan.nama_kecamatan
   LEFT JOIN lkd ON lkd.desa_id = desa.id
   GROUP BY kecamatan.id, kecamatan.nama_kecamatan, desa.id, desa.nama_desa, desa.lengkap
   ORDER BY kecamatan.nama_kecamatan, desa.nama_desa"
)->fetch_all(MYSQLI_ASSOC);
?>
<section class="page-section active" id="pemetaan">
  <div class="card-lkd map-detail-card">
    <div class="map-detail-heading">
      <div>
        <h2 class="card-title-lkd mb-1">Pemetaan LKD per Kecamatan</h2>
        <p class="text-muted mb-0">Pilih kecamatan pada peta atau daftar untuk melihat jumlah LKD terdaftar.</p>
      </div>
      <label class="visually-hidden" for="districtSelect">Pilih Kecamatan</label>
      <select class="select-lkd" id="districtSelect" aria-label="Pilih Kecamatan">
        <option value="">Pilih Kecamatan</option>
        <?php foreach ($districtNames as $districtName): ?>
          <option value="<?= htmlspecialchars($districtName, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($districtName, ENT_QUOTES, 'UTF-8') ?></option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="map-wrap map-wrap--detail">
      <div class="map-svg map-svg--detail" id="mapSvg" data-names='<?= htmlspecialchars(json_encode($districtNames), ENT_QUOTES, 'UTF-8') ?>' data-values='<?= htmlspecialchars(json_encode($districtTotals), ENT_QUOTES, 'UTF-8') ?>' data-ranges='<?= htmlspecialchars(json_encode($districtRanges), ENT_QUOTES, 'UTF-8') ?>'>
        <?= file_get_contents(__DIR__ . '/../map_kuningan/kuningan.svg') ?>
      </div>
      <div class="map-legend map-legend--detail">
        <span class="lbl">Jumlah LKD</span>
        <?php foreach (array_reverse($districtRanges) as $range): ?>
          <?php $rangeLabel = $range['min'] === $range['max'] ? number_format($range['min'], 0, ',', '.') : number_format($range['min'], 0, ',', '.') . ' - ' . number_format($range['max'], 0, ',', '.'); ?>
          <span class="item"><span class="sw" style="background:<?= htmlspecialchars($range['color'], ENT_QUOTES, 'UTF-8') ?>"></span> <?= $rangeLabel ?></span>
        <?php endforeach; ?>
      </div>
    </div>

    <p class="small text-muted mt-3 mb-0" id="mapSelection" aria-live="polite">Pilih kecamatan pada peta atau daftar untuk melihat jumlah LKD.</p>
  </div>

  <div class="card-lkd mt-3">
    <h2 class="card-title-lkd mb-1">Selengkapnya</h2>
    <p class="text-muted mb-3">Pilih titik koordinat kecamatan lalu akan diarahkan ke Google Maps.</p>
    <?php if ($districtMapLinks): ?>
      <div class="row g-3">
        <?php foreach ($districtMapLinks as $mapLink): ?>
          <div class="col-12 col-md-6 col-xl-4">
            <div class="border rounded-3 p-3 h-100 d-flex align-items-center justify-content-between gap-3">
              <span class="fw-semibold"><?= htmlspecialchars($mapLink['kecamatan'], ENT_QUOTES, 'UTF-8') ?></span>
              <a class="btn btn-outline-primary btn-sm flex-shrink-0" href="<?= htmlspecialchars($mapLink['url'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer">
                <i class="bi bi-geo-alt"></i> Buka Maps
              </a>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <p class="text-muted mb-0">Tautan Google Maps kecamatan belum tersedia.</p>
    <?php endif; ?>
  </div>

  <div class="card-lkd mt-3">
    <h2 class="card-title-lkd mb-1">Data Master Kecamatan, Desa, dan LKD</h2>
    <p class="text-muted mb-3">Data ini dikelola administrator dan dapat dilihat oleh masyarakat.</p>
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead><tr><th>Kecamatan</th><th>Desa</th><th>Data LKD</th><th>Kelengkapan</th></tr></thead>
        <tbody>
          <?php if ($masterRows): ?>
            <?php foreach ($masterRows as $masterRow): ?>
              <tr>
                <td><?= htmlspecialchars($masterRow['nama_kecamatan'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($masterRow['nama_desa'] ?: 'Belum ada desa', ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($masterRow['daftar_lkd'] ?: 'Belum ada data LKD', ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= $masterRow['nama_desa'] === null ? '-' : ((int) $masterRow['lengkap'] === 1 ? 'Lengkap' : 'Belum lengkap') ?></td>
              </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr><td class="text-center text-muted py-4" colspan="4">Data master belum tersedia.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</section>
