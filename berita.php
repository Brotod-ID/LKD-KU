<?php
/**
 * Menampilkan daftar berita terbaru dari tabel berita.
 * Data ini dikelola administrator melalui pages/pengaturan.php dan config/pengaturan_crud.php.
 */
$connection = require __DIR__ . '/../config/koneksi.php';
$result = $connection->query("SELECT judul, url, tanggal, ringkasan FROM berita ORDER BY tanggal DESC");
$news = $result->fetch_all(MYSQLI_ASSOC);
?>
<section class="page-section active" id="berita">
  <div class="card-lkd">
    <h2 class="card-title-lkd">Berita &amp; Informasi</h2>
    <?php if ($news): ?>
      <?php foreach ($news as $item): ?>
        <article class="news-item">
          <div>
            <h3 class="nt mb-1"><a href="<?= htmlspecialchars($item['url'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer"><?= htmlspecialchars($item['judul'], ENT_QUOTES, 'UTF-8') ?></a></h3>
            <div class="nd"><i class="bi bi-calendar3"></i> <?= date('d F Y', strtotime($item['tanggal'])) ?></div>
            <?php if (!empty($item['ringkasan'])): ?>
              <p class="text-muted small mt-2 mb-0"><?= nl2br(htmlspecialchars($item['ringkasan'], ENT_QUOTES, 'UTF-8')) ?></p>
            <?php endif; ?>
            <a class="small d-inline-block mt-2" href="<?= htmlspecialchars($item['url'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer">Baca berita <i class="bi bi-box-arrow-up-right"></i></a>
          </div>
        </article>
      <?php endforeach; ?>
    <?php else: ?>
      <p class="text-muted mb-0">Belum ada berita.</p>
    <?php endif; ?>
  </div>
</section>
