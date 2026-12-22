<?php
/**
 * Menampilkan ringkasan anggaran dan daftar pendanaan/hibah dari tabel pendanaan_lkd.
 * Administrator mengelola isinya melalui config/pengaturan_crud.php dan pages/pengaturan.php.
 */
$connection = require __DIR__ . '/../config/koneksi.php';
$fundingSummary = $connection->query(
  "SELECT COUNT(*) AS total_program,
      COALESCE(SUM(jumlah_anggaran), 0) AS total_anggaran,
      COALESCE(SUM(CASE WHEN status = 'aktif' THEN jumlah_anggaran ELSE 0 END), 0) AS anggaran_aktif
   FROM pendanaan_lkd"
)->fetch_assoc();
$fundingRows = $connection->query(
  'SELECT COALESCE(program_lkd.nama_program, pendanaan_lkd.nama_program) AS nama_program,
      pendanaan_lkd.sumber_dana, pendanaan_lkd.jumlah_anggaran, pendanaan_lkd.tahun,
      pendanaan_lkd.status, pendanaan_lkd.keterangan
   FROM pendanaan_lkd
   LEFT JOIN program_lkd ON program_lkd.id = pendanaan_lkd.program_id
   ORDER BY pendanaan_lkd.tahun DESC, nama_program'
)->fetch_all(MYSQLI_ASSOC);
?>
<section class="page-section active" id="pendanaan">
  <div class="card-lkd">
    <h2 class="card-title-lkd">Pendanaan &amp; Hibah</h2>
    <div class="row g-3 mb-4">
      <div class="col-12 col-md-4">
        <div class="kpi-box" style="background:var(--lkd-blue-soft-bg)">
          <div class="kt"><i class="bi bi-cash-stack kpi-ic" style="color:var(--lkd-blue)"></i> Total anggaran terdata</div>
          <div class="kv" style="color:var(--lkd-blue)">Rp <?= number_format((float) $fundingSummary['total_anggaran'], 0, ',', '.') ?></div>
        </div>
      </div>
      <div class="col-12 col-md-4">
        <div class="kpi-box" style="background:var(--lkd-green-soft)">
          <div class="kt"><i class="bi bi-bank kpi-ic" style="color:var(--lkd-green)"></i> Anggaran program aktif</div>
          <div class="kv" style="color:var(--lkd-green)">Rp <?= number_format((float) $fundingSummary['anggaran_aktif'], 0, ',', '.') ?></div>
        </div>
      </div>
      <div class="col-12 col-md-4">
        <div class="kpi-box" style="background:var(--lkd-amber-soft)">
          <div class="kt"><i class="bi bi-journal-check kpi-ic" style="color:var(--lkd-amber)"></i> Program terdata</div>
          <div class="kv" style="color:var(--lkd-amber)"><?= number_format((int) $fundingSummary['total_program'], 0, ',', '.') ?></div>
        </div>
      </div>
    </div>

    <?php if ($fundingRows): ?>
      <div class="table-responsive">
        <table class="table table-hover align-middle">
          <thead><tr><th>Program</th><th>Sumber dana</th><th>Anggaran</th><th>Tahun</th><th>Status</th><th>Keterangan</th></tr></thead>
          <tbody>
            <?php foreach ($fundingRows as $funding): ?>
              <tr>
                <td><?= htmlspecialchars($funding['nama_program'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($funding['sumber_dana'], ENT_QUOTES, 'UTF-8') ?></td>
                <td>Rp <?= number_format((float) $funding['jumlah_anggaran'], 0, ',', '.') ?></td>
                <td><?= (int) $funding['tahun'] ?></td>
                <td><span class="badge text-bg-<?= $funding['status'] === 'aktif' ? 'success' : ($funding['status'] === 'selesai' ? 'secondary' : 'warning') ?>"><?= htmlspecialchars(ucfirst($funding['status']), ENT_QUOTES, 'UTF-8') ?></span></td>
                <td><?= nl2br(htmlspecialchars((string) ($funding['keterangan'] ?? ''), ENT_QUOTES, 'UTF-8')) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <p class="text-muted mb-0">Belum ada data pendanaan. Administrator dapat menambahkan data melalui Pengaturan &gt; Pendanaan &amp; Hibah.</p>
    <?php endif; ?>
  </div>
</section>
