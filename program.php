<?php
/**
 * Menampilkan seluruh program LKD; beranda hanya menampilkan ringkasan program teratas.
 * Data program dikelola melalui menu Pengaturan administrator.
 */
$connection = require __DIR__ . '/../config/koneksi.php';
$programs = $connection->query('SELECT nama_program, jumlah_desa, status, ikon FROM program_lkd ORDER BY jumlah_desa DESC, nama_program')->fetch_all(MYSQLI_ASSOC);
?>
<section class="page-section active" id="program">
  <div class="card-lkd">
    <h2 class="card-title-lkd">Program &amp; Kegiatan</h2>
    <?php if ($programs): ?>
      <?php foreach ($programs as $program): ?>
        <article class="prog-item">
          <span class="prog-ic" style="background:var(--lkd-blue-soft-bg);color:var(--lkd-blue)"><i class="bi <?= htmlspecialchars($program['ikon'], ENT_QUOTES, 'UTF-8') ?>" aria-hidden="true"></i></span>
          <div class="flex-grow-1">
            <h3 class="prog-name mb-1"><?= htmlspecialchars($program['nama_program'], ENT_QUOTES, 'UTF-8') ?></h3>
            <span class="prog-desa"><?= number_format((int) $program['jumlah_desa'], 0, ',', '.') ?> desa</span>
          </div>
          <span class="badge-run"><?= htmlspecialchars($program['status'], ENT_QUOTES, 'UTF-8') ?></span>
        </article>
      <?php endforeach; ?>
    <?php else: ?>
      <p class="text-muted mb-0">Belum ada program. Administrator dapat menambahkan program melalui menu Pengaturan.</p>
    <?php endif; ?>
  </div>
</section>
