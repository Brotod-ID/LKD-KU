<?php
/**
 * Antarmuka CRUD administrator untuk tabel yang dikonfigurasi di config/pengaturan_crud.php.
 * Menampilkan form, pencarian, pagination, dan aksi yang hasilnya diproses backend tersebut.
 */
if ($role !== 'admin'):
?>
  <section class="page-section active" id="pengaturan">
    <div class="alert alert-warning" role="alert">Halaman pengelolaan database hanya dapat diakses administrator.</div>
  </section>
<?php
return;
endif;

if (($_GET['tab'] ?? '') === 'dokumen'):
  $documentDirectory = __DIR__ . '/../public/dokumen';
  $allowedDocumentExtensions = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx'];
  $documents = [];
  $documentDirectoryError = false;
  if (is_dir($documentDirectory)) {
    $files = scandir($documentDirectory);
    if ($files === false) {
      error_log('Pengaturan dokumen: folder public/dokumen tidak dapat dibaca.');
      $documentDirectoryError = true;
    } else {
      foreach ($files as $file) {
        $filePath = $documentDirectory . DIRECTORY_SEPARATOR . $file;
        if (
          $file !== '.'
          && $file !== '..'
          && in_array(strtolower(pathinfo($file, PATHINFO_EXTENSION)), $allowedDocumentExtensions, true)
          && is_file($filePath)
          && !is_link($filePath)
        ) {
          $documents[] = ['name' => $file, 'size' => filesize($filePath), 'modified' => filemtime($filePath)];
        }
      }
    }
  }
  usort($documents, static fn ($left, $right) => $right['modified'] <=> $left['modified']);
?>
  <section class="page-section active" id="pengaturan">
    <div class="d-flex flex-wrap align-items-start justify-content-between gap-2 mb-3">
      <div>
        <h1 class="h4 mb-1">Pengelolaan Data</h1>
        <p class="text-muted mb-0">Kelola dokumen yang ditampilkan pada halaman Dokumen &amp; Regulasi.</p>
      </div>
    </div>

    <?php if ($settingsFlash): ?>
      <div class="alert alert-<?= htmlspecialchars($settingsFlash['type'], ENT_QUOTES, 'UTF-8') ?> alert-dismissible fade show" role="alert">
        <?= htmlspecialchars($settingsFlash['message'], ENT_QUOTES, 'UTF-8') ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
      </div>
    <?php endif; ?>

    <ul class="nav nav-tabs mb-3" role="tablist">
      <?php foreach ($settingsTables as $tableKey => $tableConfig): ?>
        <li class="nav-item" role="presentation">
          <a class="nav-link" href="dashboard.php?menu=pengaturan&amp;tab=<?= rawurlencode($tableKey) ?>"><?= htmlspecialchars($tableConfig['label'], ENT_QUOTES, 'UTF-8') ?></a>
        </li>
      <?php endforeach; ?>
      <li class="nav-item" role="presentation">
        <a class="nav-link active" href="dashboard.php?menu=pengaturan&amp;tab=dokumen" aria-current="page">Dokumen &amp; Regulasi</a>
      </li>
    </ul>

    <div class="row g-3">
      <div class="col-12 col-xl-4">
        <div class="card-lkd h-100">
          <h2 class="card-title-lkd">Upload Dokumen</h2>
          <p class="small text-muted">Format: PDF, Word, Excel, atau PowerPoint. Maksimal 20 MB per file dan 10 file sekali unggah.</p>
          <form method="post" action="dashboard.php?menu=pengaturan&amp;tab=dokumen" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['settings_csrf'], ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="action" value="upload_document">
            <label class="form-label" for="document-upload">Pilih file</label>
            <input class="form-control" id="document-upload" type="file" name="documents[]" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx" multiple required>
            <button class="btn btn-primary mt-3" type="submit"><i class="bi bi-upload me-1"></i>Upload</button>
          </form>
        </div>
      </div>

      <div class="col-12 col-xl-8">
        <div class="card-lkd">
          <h2 class="card-title-lkd">Dokumen Tersedia <span class="text-muted fw-normal">(<?= count($documents) ?>)</span></h2>
          <?php if ($documentDirectoryError): ?>
            <div class="alert alert-danger mb-0" role="alert">Folder dokumen tidak dapat dibaca.</div>
          <?php elseif ($documents): ?>
            <div class="table-responsive">
              <table class="table table-hover align-middle mb-0">
                <thead><tr><th>Nama file</th><th>Ukuran</th><th>Diunggah</th><th class="text-end">Aksi</th></tr></thead>
                <tbody>
                  <?php foreach ($documents as $document): ?>
                    <tr>
                      <td><?= htmlspecialchars($document['name'], ENT_QUOTES, 'UTF-8') ?></td>
                      <td><?= number_format($document['size'] / 1024, 0, ',', '.') ?> KB</td>
                      <td><?= htmlspecialchars(date('d/m/Y H:i', $document['modified']), ENT_QUOTES, 'UTF-8') ?></td>
                      <td class="text-end">
                        <a class="btn btn-sm btn-outline-primary" href="public/dokumen/<?= rawurlencode($document['name']) ?>" target="_blank" rel="noopener noreferrer" aria-label="Buka dokumen"><i class="bi bi-box-arrow-up-right"></i></a>
                        <form class="d-inline" method="post" action="dashboard.php?menu=pengaturan&amp;tab=dokumen" onsubmit="return confirm('Hapus dokumen ini?')">
                          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['settings_csrf'], ENT_QUOTES, 'UTF-8') ?>">
                          <input type="hidden" name="action" value="delete_document">
                          <input type="hidden" name="document_name" value="<?= htmlspecialchars($document['name'], ENT_QUOTES, 'UTF-8') ?>">
                          <button class="btn btn-sm btn-outline-danger" type="submit" aria-label="Hapus dokumen"><i class="bi bi-trash"></i></button>
                        </form>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php else: ?>
            <p class="text-muted mb-0">Belum ada dokumen. File yang diunggah akan disimpan di <code>public/dokumen</code>.</p>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </section>
<?php
  return;
endif;

// Tab yang dipilih harus ada pada konfigurasi agar hanya tabel yang diizinkan bisa ditampilkan.
$activeTable = $_GET['tab'] ?? 'kecamatan';
if (!isset($settingsTables[$activeTable])) {
  $activeTable = 'berita';
}

$settingsConnection = require __DIR__ . '/../config/koneksi.php';
$districtOptions = $settingsConnection->query('SELECT nama_kecamatan FROM kecamatan ORDER BY nama_kecamatan')->fetch_all(MYSQLI_ASSOC);
foreach ($districtOptions as $districtOption) {
  $settingsTables['desa']['fields']['kecamatan']['options'][$districtOption['nama_kecamatan']] =
    $districtOption['nama_kecamatan'];
}
$desaOptions = $settingsConnection->query('SELECT id, nama_desa, kecamatan FROM desa ORDER BY kecamatan, nama_desa')->fetch_all(MYSQLI_ASSOC);
foreach ($desaOptions as $desaOption) {
  $settingsTables['lkd']['fields']['desa_id']['options'][(string) $desaOption['id']] = $desaOption['nama_desa'] . ' (' . $desaOption['kecamatan'] . ')';
}
if ($activeTable === 'pendanaan_lkd') {
  $programOptions = $settingsConnection->query('SELECT id, nama_program, status FROM program_lkd ORDER BY nama_program')->fetch_all(MYSQLI_ASSOC);
  foreach ($programOptions as $programOption) {
    $settingsTables['pendanaan_lkd']['fields']['program_id']['options'][(string) $programOption['id']] =
      $programOption['nama_program'] . ' (' . $programOption['status'] . ')';
  }
  $unlinkedFundingCount = (int) $settingsConnection
    ->query('SELECT COUNT(*) AS total FROM pendanaan_lkd WHERE program_id IS NULL')
    ->fetch_assoc()['total'];
}

$activeConfig = $settingsTables[$activeTable];
// Pencarian dan pagination diterapkan pada query daftar dari konfigurasi tabel aktif.
$queryText = trim($_GET['q'] ?? '');
$pageNumber = max(1, (int) ($_GET['p'] ?? 1));
$perPage = 25;
$searchSql = '';
$searchValues = [];
if ($queryText !== '') {
  $searchSql = ' WHERE ' . implode(' OR ', array_map(static fn ($field) => "CAST($field AS CHAR) LIKE ?", $activeConfig['search']));
  $searchValues = array_fill(0, count($activeConfig['search']), '%' . $queryText . '%');
}
$selectParts = preg_split('/\s+ORDER BY\s+/i', $activeConfig['list_sql'], 2);
$countQuery = 'SELECT COUNT(*) AS total FROM (' . $selectParts[0] . $searchSql . ') AS settings_records';
$countStatement = $settingsConnection->prepare($countQuery);
$countStatement->execute($searchValues);
$totalRecords = (int) $countStatement->get_result()->fetch_assoc()['total'];
$totalPages = max(1, (int) ceil($totalRecords / $perPage));
$pageNumber = min($pageNumber, $totalPages);
$offset = ($pageNumber - 1) * $perPage;
$listQuery = $selectParts[0] . $searchSql . ' ORDER BY ' . $selectParts[1] . ' LIMIT ' . $perPage . ' OFFSET ' . $offset;
$listStatement = $settingsConnection->prepare($listQuery);
$listStatement->execute($searchValues);
$records = $listStatement->get_result()->fetch_all(MYSQLI_ASSOC);

// Data edit hanya dimuat dari tabel aktif dan ID numerik yang diminta.
$editRecord = null;
if (($_GET['edit_table'] ?? '') === $activeTable && (int) ($_GET['edit_id'] ?? 0) > 0) {
  $editStatement = $settingsConnection->prepare("SELECT * FROM `$activeTable` WHERE id = ?");
  $editStatement->execute([(int) $_GET['edit_id']]);
  $editRecord = $editStatement->get_result()->fetch_assoc() ?: null;
}
$formId = 'settings-form-' . $activeTable;
?>
<section class="page-section active" id="pengaturan">
  <div class="d-flex flex-wrap align-items-start justify-content-between gap-2 mb-3">
    <div>
      <h1 class="h4 mb-1">Pengelolaan Data</h1>
      <p class="text-muted mb-0">Tambah, ubah, atau hapus data aplikasi dari satu tempat.</p>
    </div>
  </div>

  <?php if ($activeTable === 'pendanaan_lkd' && $unlinkedFundingCount > 0): ?>
    <div class="alert alert-warning" role="alert">
      <?= $unlinkedFundingCount ?> catatan pendanaan lama belum tertaut ke program. Ubah catatan tersebut untuk memilih program; data lama tetap tersimpan sampai diperbarui.
    </div>
  <?php endif; ?>

  <?php if ($settingsFlash): ?>
    <div class="alert alert-<?= htmlspecialchars($settingsFlash['type'], ENT_QUOTES, 'UTF-8') ?> alert-dismissible fade show" role="alert">
      <?= htmlspecialchars($settingsFlash['message'], ENT_QUOTES, 'UTF-8') ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
  <?php endif; ?>

  <ul class="nav nav-tabs mb-3" role="tablist">
    <?php foreach ($settingsTables as $tableKey => $tableConfig): ?>
      <li class="nav-item" role="presentation">
        <a class="nav-link <?= $activeTable === $tableKey ? 'active' : '' ?>" href="dashboard.php?menu=pengaturan&amp;tab=<?= rawurlencode($tableKey) ?>" <?= $activeTable === $tableKey ? 'aria-current="page"' : '' ?>><?= htmlspecialchars($tableConfig['label'], ENT_QUOTES, 'UTF-8') ?></a>
      </li>
    <?php endforeach; ?>
    <li class="nav-item" role="presentation">
      <a class="nav-link" href="dashboard.php?menu=pengaturan&amp;tab=dokumen">Dokumen &amp; Regulasi</a>
    </li>
  </ul>

  <div class="row g-3">
    <div class="col-12 col-xl-4" id="form-<?= htmlspecialchars($activeTable, ENT_QUOTES, 'UTF-8') ?>">
      <div class="card-lkd h-100">
        <?php if (!empty($activeConfig['update_only']) && !$editRecord): ?>
          <h2 class="card-title-lkd"><?= htmlspecialchars($activeConfig['label'], ENT_QUOTES, 'UTF-8') ?></h2>
          <p class="text-muted mb-0">Pilih pengaduan dari daftar untuk memperbarui status dan memberikan tanggapan.</p>
        <?php elseif ($activeTable === 'desa' && !$districtOptions): ?>
          <h2 class="card-title-lkd">Tambah Data Desa</h2>
          <div class="alert alert-info mb-0">Tambahkan data kecamatan terlebih dahulu sebelum mengisi data desa.</div>
        <?php else: ?>
        <h2 class="card-title-lkd"><?= $editRecord ? 'Ubah' : 'Tambah' ?> <?= htmlspecialchars($activeConfig['label'], ENT_QUOTES, 'UTF-8') ?></h2>
        <?php if ($activeTable === 'lkd' && !$desaOptions): ?>
          <div class="alert alert-info">Tambahkan data desa terlebih dahulu sebelum mengisi data LKD.</div>
        <?php elseif ($activeTable === 'pendanaan_lkd' && !$programOptions): ?>
          <div class="alert alert-info">Tambahkan program LKD terlebih dahulu sebelum mengisi data pendanaan.</div>
        <?php endif; ?>
        <form method="post" action="dashboard.php?menu=pengaturan&amp;tab=<?= rawurlencode($activeTable) ?>">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['settings_csrf'], ENT_QUOTES, 'UTF-8') ?>">
          <input type="hidden" name="table" value="<?= htmlspecialchars($activeTable, ENT_QUOTES, 'UTF-8') ?>">
          <input type="hidden" name="action" value="save">
          <input type="hidden" name="id" value="<?= (int) ($editRecord['id'] ?? 0) ?>">
          <div class="row g-3">
            <?php foreach ($activeConfig['fields'] as $fieldName => $field): ?>
              <?php
                $fieldValue = $field['secret'] ?? false ? '' : ($editRecord[$fieldName] ?? '');
                $inputId = $formId . '-' . $fieldName;
                $isRequired = !empty($field['required']) && (empty($field['secret']) || !$editRecord);
              ?>
              <div class="col-12">
                <label class="form-label" for="<?= htmlspecialchars($inputId, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($field['label'], ENT_QUOTES, 'UTF-8') ?></label>
                <?php if ($field['type'] === 'select'): ?>
                  <select class="form-select" id="<?= htmlspecialchars($inputId, ENT_QUOTES, 'UTF-8') ?>" name="<?= htmlspecialchars($fieldName, ENT_QUOTES, 'UTF-8') ?>" <?= $isRequired ? 'required' : '' ?>>
                    <option value="">Pilih...</option>
                    <?php foreach ($field['options'] as $optionValue => $optionLabel): ?>
                      <option value="<?= htmlspecialchars((string) $optionValue, ENT_QUOTES, 'UTF-8') ?>" <?= (string) $fieldValue === (string) $optionValue ? 'selected' : '' ?>><?= htmlspecialchars($optionLabel, ENT_QUOTES, 'UTF-8') ?></option>
                    <?php endforeach; ?>
                  </select>
                <?php elseif ($field['type'] === 'textarea'): ?>
                  <textarea class="form-control" id="<?= htmlspecialchars($inputId, ENT_QUOTES, 'UTF-8') ?>" name="<?= htmlspecialchars($fieldName, ENT_QUOTES, 'UTF-8') ?>" rows="3" <?= $isRequired ? 'required' : '' ?>><?= htmlspecialchars((string) $fieldValue, ENT_QUOTES, 'UTF-8') ?></textarea>
                <?php else: ?>
                  <input class="form-control" id="<?= htmlspecialchars($inputId, ENT_QUOTES, 'UTF-8') ?>" name="<?= htmlspecialchars($fieldName, ENT_QUOTES, 'UTF-8') ?>" type="<?= htmlspecialchars($field['type'], ENT_QUOTES, 'UTF-8') ?>" value="<?= htmlspecialchars((string) $fieldValue, ENT_QUOTES, 'UTF-8') ?>" <?= isset($field['min']) ? 'min="' . htmlspecialchars((string) $field['min'], ENT_QUOTES, 'UTF-8') . '"' : '' ?> <?= isset($field['max']) ? 'max="' . htmlspecialchars((string) $field['max'], ENT_QUOTES, 'UTF-8') . '"' : '' ?> <?= isset($field['step']) ? 'step="' . htmlspecialchars((string) $field['step'], ENT_QUOTES, 'UTF-8') . '"' : '' ?> <?= isset($field['placeholder']) ? 'placeholder="' . htmlspecialchars($field['placeholder'], ENT_QUOTES, 'UTF-8') . '"' : '' ?> <?= $isRequired ? 'required' : '' ?>>
                <?php endif; ?>
                <?php if (!empty($field['secret']) && $editRecord): ?>
                  <div class="form-text">Kosongkan jika password tidak ingin diubah.</div>
                <?php endif; ?>
              </div>
            <?php endforeach; ?>
          </div>
          <div class="d-flex gap-2 mt-3">
            <button class="btn btn-primary" type="submit"><i class="bi bi-save me-1"></i><?= $editRecord ? 'Simpan Perubahan' : 'Tambah Data' ?></button>
            <?php if ($editRecord): ?>
              <a class="btn btn-outline-secondary" href="dashboard.php?menu=pengaturan&amp;tab=<?= rawurlencode($activeTable) ?>">Batal</a>
            <?php endif; ?>
          </div>
        </form>
        <?php endif; ?>
      </div>
    </div>

    <div class="col-12 col-xl-8">
      <div class="card-lkd">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
          <h2 class="card-title-lkd mb-0">Data <?= htmlspecialchars($activeConfig['label'], ENT_QUOTES, 'UTF-8') ?> <span class="text-muted fw-normal">(<?= $totalRecords ?>)</span></h2>
          <?php if ($activeTable === 'desa'): ?>
            <span class="small text-muted">Menghapus desa juga menghapus LKD yang terhubung.</span>
          <?php endif; ?>
        </div>
        <form class="row g-2 mb-3" method="get" action="dashboard.php">
          <input type="hidden" name="menu" value="pengaturan">
          <input type="hidden" name="tab" value="<?= htmlspecialchars($activeTable, ENT_QUOTES, 'UTF-8') ?>">
          <div class="col">
            <input class="form-control" type="search" name="q" value="<?= htmlspecialchars($queryText, ENT_QUOTES, 'UTF-8') ?>" placeholder="Cari <?= htmlspecialchars(strtolower($activeConfig['label']), ENT_QUOTES, 'UTF-8') ?>..." aria-label="Cari data">
          </div>
          <div class="col-auto"><button class="btn btn-outline-primary" type="submit"><i class="bi bi-search me-1"></i>Cari</button></div>
          <?php if ($queryText !== ''): ?>
            <div class="col-auto"><a class="btn btn-outline-secondary" href="dashboard.php?menu=pengaturan&amp;tab=<?= rawurlencode($activeTable) ?>">Reset</a></div>
          <?php endif; ?>
        </form>

        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead><tr><th>ID</th><?php foreach ($activeConfig['columns'] as $columnLabel): ?><th><?= htmlspecialchars($columnLabel, ENT_QUOTES, 'UTF-8') ?></th><?php endforeach; ?><th class="text-end">Aksi</th></tr></thead>
            <tbody>
              <?php if ($records): ?>
                <?php foreach ($records as $record): ?>
                  <tr>
                    <td><?= (int) $record['id'] ?></td>
                    <?php foreach ($activeConfig['columns'] as $columnName => $columnLabel): ?>
                      <td>
                        <?php if ($activeTable === 'desa' && $columnName === 'lengkap'): ?>
                          <?= (int) $record[$columnName] === 1 ? 'Lengkap' : 'Belum lengkap' ?>
                        <?php elseif ($activeTable === 'berita' && $columnName === 'url' && !empty($record[$columnName])): ?>
                          <a href="<?= htmlspecialchars($record[$columnName], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" title="<?= htmlspecialchars($record[$columnName], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars(mb_strimwidth($record[$columnName], 0, 52, '…', 'UTF-8'), ENT_QUOTES, 'UTF-8') ?></a>
                        <?php elseif ($activeTable === 'pengaduan' && $columnName === 'isi'): ?>
                          <span title="<?= htmlspecialchars($record[$columnName], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars(mb_strimwidth($record[$columnName], 0, 100, '…', 'UTF-8'), ENT_QUOTES, 'UTF-8') ?></span>
                        <?php else: ?>
                          <?= htmlspecialchars((string) ($record[$columnName] ?? '-'), ENT_QUOTES, 'UTF-8') ?>
                        <?php endif; ?>
                      </td>
                    <?php endforeach; ?>
                    <td class="text-end text-nowrap">
                      <a class="btn btn-sm btn-outline-primary" href="dashboard.php?menu=pengaturan&amp;tab=<?= rawurlencode($activeTable) ?>&amp;edit_table=<?= rawurlencode($activeTable) ?>&amp;edit_id=<?= (int) $record['id'] ?>#form-<?= rawurlencode($activeTable) ?>" aria-label="Ubah data <?= (int) $record['id'] ?>" title="Ubah"><i class="bi bi-pencil-square"></i></a>
                      <form class="d-inline" method="post" action="dashboard.php?menu=pengaturan&amp;tab=<?= rawurlencode($activeTable) ?>" onsubmit="return confirm('Yakin ingin menghapus data ini?')">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['settings_csrf'], ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="table" value="<?= htmlspecialchars($activeTable, ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= (int) $record['id'] ?>">
                        <button class="btn btn-sm btn-outline-danger" type="submit" aria-label="Hapus data <?= (int) $record['id'] ?>" title="Hapus"><i class="bi bi-trash"></i></button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php else: ?>
                <tr><td class="text-center text-muted py-4" colspan="<?= count($activeConfig['columns']) + 2 ?>">Data tidak ditemukan.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>

        <?php if ($totalPages > 1): ?>
          <nav class="mt-3" aria-label="Halaman data">
            <ul class="pagination pagination-sm justify-content-end mb-0">
              <?php for ($page = 1; $page <= $totalPages; $page++): ?>
                <li class="page-item <?= $page === $pageNumber ? 'active' : '' ?>"><a class="page-link" href="dashboard.php?menu=pengaturan&amp;tab=<?= rawurlencode($activeTable) ?>&amp;q=<?= rawurlencode($queryText) ?>&amp;p=<?= $page ?>"><?= $page ?></a></li>
              <?php endfor; ?>
            </ul>
          </nav>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>
