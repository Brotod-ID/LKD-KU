<?php
/**
 * Halaman untuk mengirim aspirasi, melihat riwayat, dan menindaklanjuti pengaduan oleh admin.
 */
if (!isset($_SESSION['complaint_csrf'])) {
  $_SESSION['complaint_csrf'] = bin2hex(random_bytes(32));
}
$complaintFlash = $_SESSION['complaint_flash'] ?? null;
unset($_SESSION['complaint_flash']);

$connection = require __DIR__ . '/../config/koneksi.php';
$isAdmin = $role === 'admin';
$masterDistricts = $connection->query('SELECT nama_kecamatan FROM kecamatan ORDER BY nama_kecamatan')->fetch_all(MYSQLI_ASSOC);
$complaintVillages = $connection->query(
  'SELECT DISTINCT desa.id, desa.nama_desa, desa.kecamatan
   FROM desa JOIN lkd ON lkd.desa_id = desa.id
   ORDER BY desa.kecamatan, desa.nama_desa'
)->fetch_all(MYSQLI_ASSOC);
$complaintLkdOptions = $connection->query(
  'SELECT lkd.id, lkd.desa_id, lkd.jenis
   FROM lkd JOIN desa ON desa.id = lkd.desa_id
   ORDER BY desa.kecamatan, desa.nama_desa, lkd.jenis'
)->fetch_all(MYSQLI_ASSOC);
if ($isAdmin) {
  $statement = $connection->prepare(
    "SELECT pengaduan.id, pengaduan.judul, pengaduan.kategori, pengaduan.isi,
            pengaduan.status, pengaduan.respon_admin, pengaduan.created_at,
            pengaduan.desa_id, pengaduan.lkd_id,
            desa.nama_desa, desa.kecamatan, lkd.jenis AS master_jenis, lkd.status AS master_status,
            COALESCE(users.username, 'Akun dihapus') AS pelapor
     FROM pengaduan
     LEFT JOIN users ON users.id = pengaduan.user_id
     LEFT JOIN desa ON desa.id = pengaduan.desa_id
     LEFT JOIN lkd ON lkd.id = pengaduan.lkd_id
     ORDER BY pengaduan.created_at DESC, pengaduan.id DESC"
  );
  $statement->execute();
  $adminComplaints = $statement->get_result()->fetch_all(MYSQLI_ASSOC);
}
$statement = $connection->prepare(
  'SELECT judul, kategori, isi, status, respon_admin, created_at
   FROM pengaduan WHERE user_id = ? ORDER BY created_at DESC, id DESC'
);
$statement->execute([(int) $user_id]);
$complaints = $statement->get_result()->fetch_all(MYSQLI_ASSOC);
?>
<section class="page-section active" id="pengaduan">
  <?php if ($complaintFlash): ?>
    <div class="alert alert-<?= htmlspecialchars($complaintFlash['type'], ENT_QUOTES, 'UTF-8') ?>" role="alert">
      <?= htmlspecialchars($complaintFlash['message'], ENT_QUOTES, 'UTF-8') ?>
    </div>
  <?php endif; ?>

  <?php if ($isAdmin): ?>
    <div class="card-lkd mb-3">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h2 class="card-title-lkd mb-0">Kelola Pengaduan Pengguna</h2>
        <span class="badge text-bg-secondary"><?= count($adminComplaints) ?> pengaduan</span>
      </div>
      <?php if ($adminComplaints): ?>
        <div class="row g-3">
          <?php foreach ($adminComplaints as $complaint): ?>
            <div class="col-12 col-xl-6">
              <article class="border rounded-3 p-3 h-100">
                <div class="d-flex flex-wrap justify-content-between gap-2">
                  <h3 class="h5 mb-0"><?= htmlspecialchars($complaint['judul'], ENT_QUOTES, 'UTF-8') ?></h3>
                  <span class="badge text-bg-<?= $complaint['status'] === 'selesai' ? 'success' : ($complaint['status'] === 'diproses' ? 'primary' : 'secondary') ?>"><?= htmlspecialchars(ucfirst($complaint['status']), ENT_QUOTES, 'UTF-8') ?></span>
                </div>
                <?php if ($complaint['desa_id']): ?>
                  <div class="small text-primary mt-2">
                    Data terkait: <?= htmlspecialchars($complaint['kecamatan'] ?? '', ENT_QUOTES, 'UTF-8') ?> ·
                    <?= htmlspecialchars($complaint['nama_desa'] ?? 'Desa tidak tersedia', ENT_QUOTES, 'UTF-8') ?> ·
                    <?= htmlspecialchars($complaint['master_jenis'] ?? 'LKD tidak tersedia', ENT_QUOTES, 'UTF-8') ?>
                  </div>
                <?php endif; ?>
                <div class="nd"><?= htmlspecialchars($complaint['pelapor'], ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($complaint['kategori'], ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars(date('d/m/Y H:i', strtotime($complaint['created_at'])), ENT_QUOTES, 'UTF-8') ?></div>
                <p class="small mt-2 mb-2"><?= nl2br(htmlspecialchars($complaint['isi'], ENT_QUOTES, 'UTF-8')) ?></p>
                <form method="post" action="config/respond_complaint.php">
                  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['complaint_csrf'], ENT_QUOTES, 'UTF-8') ?>">
                  <input type="hidden" name="complaint_id" value="<?= (int) $complaint['id'] ?>">
                  <?php if ($complaint['desa_id'] && $complaint['lkd_id']): ?>
                    <details class="border rounded-3 p-3 mb-2">
                      <summary class="fw-semibold">Perbarui data master terkait</summary>
                      <p class="form-text mt-2">Perubahan ini disimpan bersama status pengaduan.</p>
                      <label class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="update_master" value="1" data-master-update-toggle>
                        <span class="form-check-label">Simpan perubahan ke master data</span>
                      </label>
                      <div class="row g-2" data-master-update-fields>
                        <div class="col-12">
                          <label class="form-label" for="masterVillage<?= (int) $complaint['id'] ?>">Nama desa</label>
                          <input class="form-control" id="masterVillage<?= (int) $complaint['id'] ?>" name="master_nama_desa" value="<?= htmlspecialchars($complaint['nama_desa'], ENT_QUOTES, 'UTF-8') ?>" maxlength="100" disabled>
                        </div>
                        <div class="col-12">
                          <label class="form-label" for="masterDistrict<?= (int) $complaint['id'] ?>">Kecamatan</label>
                          <select class="form-select" id="masterDistrict<?= (int) $complaint['id'] ?>" name="master_kecamatan" disabled>
                            <?php foreach ($masterDistricts as $district): ?>
                              <option value="<?= htmlspecialchars($district['nama_kecamatan'], ENT_QUOTES, 'UTF-8') ?>" <?= $complaint['kecamatan'] === $district['nama_kecamatan'] ? 'selected' : '' ?>><?= htmlspecialchars($district['nama_kecamatan'], ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                          </select>
                        </div>
                        <div class="col-6">
                          <label class="form-label" for="masterType<?= (int) $complaint['id'] ?>">Jenis LKD</label>
                          <select class="form-select" id="masterType<?= (int) $complaint['id'] ?>" name="master_jenis" disabled>
                            <?php foreach (['RT', 'RW', 'PKK', 'Posyandu', 'LPM', 'Karang Taruna'] as $type): ?>
                              <option value="<?= htmlspecialchars($type, ENT_QUOTES, 'UTF-8') ?>" <?= $complaint['master_jenis'] === $type ? 'selected' : '' ?>><?= htmlspecialchars($type, ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                          </select>
                        </div>
                        <div class="col-6">
                          <label class="form-label" for="masterStatus<?= (int) $complaint['id'] ?>">Status LKD</label>
                          <select class="form-select" id="masterStatus<?= (int) $complaint['id'] ?>" name="master_status" disabled>
                            <option value="aktif" <?= $complaint['master_status'] === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                            <option value="tidak_aktif" <?= $complaint['master_status'] === 'tidak_aktif' ? 'selected' : '' ?>>Tidak aktif</option>
                          </select>
                        </div>
                      </div>
                    </details>
                  <?php endif; ?>
                  <div class="mb-2">
                    <label class="form-label" for="complaintStatus<?= (int) $complaint['id'] ?>">Status</label>
                    <select class="form-select" id="complaintStatus<?= (int) $complaint['id'] ?>" name="status" required>
                      <option value="baru" <?= $complaint['status'] === 'baru' ? 'selected' : '' ?>>Baru</option>
                      <option value="diproses" <?= $complaint['status'] === 'diproses' ? 'selected' : '' ?>>Diproses</option>
                      <option value="selesai" <?= $complaint['status'] === 'selesai' ? 'selected' : '' ?>>Selesai</option>
                    </select>
                  </div>
                  <div class="mb-2">
                    <label class="form-label" for="complaintResponse<?= (int) $complaint['id'] ?>">Tanggapan administrator</label>
                    <textarea class="form-control" id="complaintResponse<?= (int) $complaint['id'] ?>" name="respon_admin" rows="3" maxlength="5000"><?= htmlspecialchars((string) ($complaint['respon_admin'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                  </div>
                  <button class="btn btn-primary btn-sm" type="submit"><i class="bi bi-send me-1"></i>Simpan tanggapan</button>
                </form>
              </article>
            </div>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <p class="text-muted mb-0">Belum ada pengaduan dari pengguna.</p>
      <?php endif; ?>
    </div>
  <?php endif; ?>

  <div class="row g-3">
    <div class="col-12 col-lg-5">
      <div class="card-lkd">
        <h2 class="card-title-lkd">Kirim Pengaduan &amp; Aspirasi</h2>
        <form id="complaintForm" method="post" action="config/submit_complaint.php">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['complaint_csrf'], ENT_QUOTES, 'UTF-8') ?>">
          <div class="mb-3">
            <label class="form-label" for="complaintTitle">Judul</label>
            <input class="form-control" id="complaintTitle" name="judul" maxlength="150" required>
          </div>
          <div class="mb-3">
            <label class="form-label" for="complaintCategory">Kategori</label>
            <select class="form-select" id="complaintCategory" name="kategori" required>
              <option value="">Pilih kategori</option>
              <option value="Data LKD">Data LKD</option>
              <option value="Program">Program</option>
              <option value="Pelayanan">Pelayanan</option>
              <option value="Lainnya">Lainnya</option>
            </select>
          </div>
          <div class="border rounded-3 p-3 mb-3" id="complaintDataFields" hidden>
            <h3 class="h6">Data master terkait</h3>
            <p class="small text-muted">Pengaduan Data LKD hanya dapat dikirim jika kecamatan, desa, dan LKD terkait sudah tercatat.</p>
            <?php if (!$complaintLkdOptions): ?>
              <div class="alert alert-warning mb-2" role="alert">Belum ada data master LKD yang dapat dipilih. Lengkapi data Kecamatan, Desa, dan LKD terlebih dahulu.</div>
            <?php endif; ?>
            <div class="mb-2">
              <label class="form-label" for="complaintVillage">Desa</label>
              <select class="form-select" id="complaintVillage" name="desa_id">
                <option value="">Pilih desa</option>
                <?php foreach ($complaintVillages as $village): ?>
                  <option value="<?= (int) $village['id'] ?>"><?= htmlspecialchars($village['nama_desa'] . ' (' . $village['kecamatan'] . ')', ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div>
              <label class="form-label" for="complaintLkd">Data LKD</label>
              <select class="form-select" id="complaintLkd" name="lkd_id" <?= !$complaintLkdOptions ? 'disabled' : '' ?>>
                <option value="">Pilih LKD</option>
                <?php foreach ($complaintLkdOptions as $lkdOption): ?>
                  <option value="<?= (int) $lkdOption['id'] ?>" data-village-id="<?= (int) $lkdOption['desa_id'] ?>"><?= htmlspecialchars($lkdOption['jenis'], ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label" for="complaintBody">Isi aspirasi</label>
            <textarea class="form-control" id="complaintBody" name="isi" rows="5" maxlength="5000" required></textarea>
          </div>
          <button class="btn btn-primary" type="submit" data-complaint-submit><i class="bi bi-send me-1"></i>Kirim</button>
        </form>
      </div>
    </div>

    <div class="col-12 col-lg-7">
      <div class="card-lkd">
        <h2 class="card-title-lkd">Riwayat Pengaduan Saya</h2>
        <?php if ($complaints): ?>
          <?php foreach ($complaints as $complaint): ?>
            <article class="news-item align-items-start">
              <span class="notification-icon"><i class="bi bi-chat-dots"></i></span>
              <div class="flex-grow-1">
                <div class="d-flex flex-wrap justify-content-between gap-2">
                  <h3 class="nt mb-0"><?= htmlspecialchars($complaint['judul'], ENT_QUOTES, 'UTF-8') ?></h3>
                  <span class="badge text-bg-<?= $complaint['status'] === 'selesai' ? 'success' : ($complaint['status'] === 'diproses' ? 'primary' : 'secondary') ?>"><?= htmlspecialchars(ucfirst($complaint['status']), ENT_QUOTES, 'UTF-8') ?></span>
                </div>
                <div class="nd"><?= htmlspecialchars($complaint['kategori'], ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars(date('d/m/Y H:i', strtotime($complaint['created_at'])), ENT_QUOTES, 'UTF-8') ?></div>
                <p class="small mt-2 mb-1"><?= nl2br(htmlspecialchars($complaint['isi'], ENT_QUOTES, 'UTF-8')) ?></p>
                <?php if ($complaint['respon_admin']): ?>
                  <div class="alert alert-light border mt-2 mb-0"><strong>Tanggapan:</strong> <?= nl2br(htmlspecialchars($complaint['respon_admin'], ENT_QUOTES, 'UTF-8')) ?></div>
                <?php endif; ?>
              </div>
            </article>
          <?php endforeach; ?>
        <?php else: ?>
          <p class="text-muted mb-0">Belum ada pengaduan yang dikirim.</p>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>
