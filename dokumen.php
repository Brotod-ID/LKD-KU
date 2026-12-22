<?php
$documentDirectory = __DIR__ . '/../public/dokumen';
$documentUrl = 'public/dokumen/';
$allowedDocumentExtensions = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx'];
$documents = [];
$documentDirectoryError = false;

if (is_dir($documentDirectory)) {
  $files = scandir($documentDirectory);
  if ($files === false) {
    error_log('Dokumen: folder public/dokumen tidak dapat dibaca.');
    $documentDirectoryError = true;
  } else {
    foreach ($files as $file) {
      $filePath = $documentDirectory . DIRECTORY_SEPARATOR . $file;
      $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));
      if (
        $file !== '.'
        && $file !== '..'
        && in_array($extension, $allowedDocumentExtensions, true)
        && is_file($filePath)
        && !is_link($filePath)
      ) {
        $documents[] = [
          'name' => $file,
          'extension' => strtoupper($extension),
          'size' => filesize($filePath),
          'modified' => filemtime($filePath),
        ];
      }
    }
  }
}

usort($documents, static fn ($left, $right) => $right['modified'] <=> $left['modified']);
?>
<section class="page-section active" id="dokumen">
  <div class="card-lkd">
    <h2 class="card-title-lkd">Dokumen &amp; Regulasi</h2>
    <p class="text-muted">Unduh dokumen resmi yang tersedia.</p>
    <?php if ($documentDirectoryError): ?>
      <div class="alert alert-danger" role="alert">Dokumen belum dapat ditampilkan. Silakan coba kembali nanti.</div>
    <?php elseif ($documents): ?>
      <div class="list-group list-group-flush">
        <?php foreach ($documents as $document): ?>
          <article class="list-group-item px-0 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="d-flex align-items-center gap-3">
              <i class="bi bi-file-earmark-text fs-4 text-primary" aria-hidden="true"></i>
              <div>
                <h3 class="h6 mb-1"><?= htmlspecialchars($document['name'], ENT_QUOTES, 'UTF-8') ?></h3>
                <div class="small text-muted">
                  <?= htmlspecialchars($document['extension'], ENT_QUOTES, 'UTF-8') ?>
                  · <?= htmlspecialchars(date('d/m/Y H:i', $document['modified']), ENT_QUOTES, 'UTF-8') ?>
                </div>
              </div>
            </div>
            <a class="btn btn-sm btn-outline-primary" href="<?= htmlspecialchars($documentUrl . rawurlencode($document['name']), ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer">
              Buka dokumen <i class="bi bi-box-arrow-up-right"></i>
            </a>
          </article>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <p class="text-muted mb-0">Belum ada dokumen yang tersedia.</p>
    <?php endif; ?>
  </div>
</section>
