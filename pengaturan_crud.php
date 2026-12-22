<?php

/**
 * Backend pengelolaan data administrator yang dimuat oleh dashboard.php.
 * $settingsTables menjadi kontrak bersama untuk validasi penyimpanan dan form/list di pages/pengaturan.php.
 */

// Skema UI per tabel: label, input yang diizinkan, kolom tampilan, pencarian, dan query daftar.
$settingsTables = [
  'kecamatan' => [
    'label' => 'Kecamatan',
    'fields' => [
      'nama_kecamatan' => ['label' => 'Nama kecamatan', 'type' => 'text', 'required' => true],
    ],
    'columns' => ['nama_kecamatan' => 'Nama kecamatan'],
    'search' => ['nama_kecamatan'],
    'list_sql' => 'SELECT id, nama_kecamatan FROM kecamatan ORDER BY nama_kecamatan'
  ],
  'desa' => [
    'label' => 'Desa',
    'fields' => [
      'nama_desa' => ['label' => 'Nama desa', 'type' => 'text', 'required' => true],
      'kecamatan' => ['label' => 'Kecamatan', 'type' => 'select', 'required' => true, 'options' => []],
      'lengkap' => ['label' => 'Status kelengkapan LKD', 'type' => 'select', 'required' => true, 'options' => ['0' => 'Belum lengkap', '1' => 'Lengkap']],
    ],
    'columns' => ['nama_desa' => 'Nama desa', 'kecamatan' => 'Kecamatan', 'lengkap' => 'LKD lengkap'],
    'search' => ['nama_desa', 'kecamatan'],
    'list_sql' => 'SELECT id, nama_desa, kecamatan, lengkap FROM desa ORDER BY kecamatan, nama_desa'
  ],
  'lkd' => [
    'label' => 'Data LKD',
    'fields' => [
      'desa_id' => ['label' => 'Desa', 'type' => 'select', 'required' => true, 'options' => []],
      'jenis' => ['label' => 'Jenis LKD', 'type' => 'select', 'required' => true, 'options' => ['RT' => 'RT', 'RW' => 'RW', 'PKK' => 'PKK', 'Posyandu' => 'Posyandu', 'LPM' => 'LPM', 'Karang Taruna' => 'Karang Taruna']],
      'status' => ['label' => 'Status', 'type' => 'select', 'required' => true, 'options' => ['aktif' => 'Aktif', 'tidak_aktif' => 'Tidak aktif']],
    ],
    'columns' => ['nama_desa' => 'Desa', 'kecamatan' => 'Kecamatan', 'jenis' => 'Jenis LKD', 'status' => 'Status'],
    'search' => ['desa.nama_desa', 'desa.kecamatan', 'lkd.jenis', 'lkd.status'],
    'list_sql' => 'SELECT lkd.id, desa.nama_desa, desa.kecamatan, lkd.jenis, lkd.status FROM lkd JOIN desa ON desa.id = lkd.desa_id ORDER BY lkd.id DESC'
  ],
  'users' => [
    'label' => 'Pengguna',
    'fields' => [
      'username' => ['label' => 'Username', 'type' => 'text', 'required' => true],
      'email' => ['label' => 'Email', 'type' => 'email', 'required' => true],
      'password' => ['label' => 'Password', 'type' => 'password', 'required' => true, 'secret' => true],
      'nama_lengkap' => ['label' => 'Nama lengkap', 'type' => 'text', 'required' => true],
      'role' => ['label' => 'Role', 'type' => 'select', 'required' => true, 'options' => ['admin' => 'Admin', 'user' => 'User']],
    ],
    'columns' => ['username' => 'Username', 'email' => 'Email', 'nama_lengkap' => 'Nama lengkap', 'role' => 'Role'],
    'search' => ['username', 'email', 'nama_lengkap', 'role'],
    'list_sql' => 'SELECT id, username, email, nama_lengkap, role FROM users ORDER BY id DESC'
  ],
  'peta_kecamatan' => [
    'label' => 'Tautan Google Maps Kecamatan',
    'fields' => [
      'kecamatan' => ['label' => 'Nama kecamatan', 'type' => 'text', 'required' => true],
      'url' => ['label' => 'Tautan Google Maps', 'type' => 'url', 'required' => true],
    ],
    'columns' => ['kecamatan' => 'Kecamatan', 'url' => 'Tautan Google Maps'],
    'search' => ['kecamatan', 'url'],
    'list_sql' => 'SELECT id, kecamatan, url FROM peta_kecamatan ORDER BY kecamatan'
  ],
  'program_lkd' => [
    'label' => 'Program LKD',
    'fields' => [
      'nama_program' => ['label' => 'Nama program', 'type' => 'text', 'required' => true],
      'jumlah_desa' => ['label' => 'Jumlah desa', 'type' => 'number', 'min' => 0, 'integer' => true, 'required' => true],
      'status' => ['label' => 'Status', 'type' => 'text', 'required' => true],
      'ikon' => ['label' => 'Ikon Bootstrap', 'type' => 'text', 'required' => true],
    ],
    'columns' => ['nama_program' => 'Nama program', 'jumlah_desa' => 'Jumlah desa', 'status' => 'Status', 'ikon' => 'Ikon'],
    'search' => ['nama_program', 'status'],
    'list_sql' => 'SELECT id, nama_program, jumlah_desa, status, ikon FROM program_lkd ORDER BY id DESC'
  ],
  'berita' => [
    'label' => 'Berita',
    'fields' => [
      'judul' => ['label' => 'Judul', 'type' => 'text', 'required' => true],
      'tanggal' => ['label' => 'Tanggal', 'type' => 'date', 'required' => true],
      'ringkasan' => ['label' => 'Ringkasan', 'type' => 'textarea', 'required' => false],
      'url' => ['label' => 'URL berita', 'type' => 'url', 'required' => true],
    ],
    'columns' => ['judul' => 'Judul', 'tanggal' => 'Tanggal', 'url' => 'URL berita'],
    'search' => ['judul', 'ringkasan', 'url'],
    'list_sql' => 'SELECT id, judul, tanggal, url FROM berita ORDER BY tanggal DESC, id DESC'
  ],
  'pendanaan_lkd' => [
    'label' => 'Pendanaan & Hibah',
    'fields' => [
      'program_id' => ['label' => 'Program', 'type' => 'select', 'required' => true, 'options' => []],
      'sumber_dana' => ['label' => 'Sumber dana', 'type' => 'text', 'required' => true],
      'jumlah_anggaran' => ['label' => 'Jumlah anggaran (Rp)', 'type' => 'number', 'min' => 0, 'max' => 9999999999999.99, 'step' => '0.01', 'required' => true],
      'tahun' => ['label' => 'Tahun', 'type' => 'number', 'min' => 2000, 'max' => 2155, 'integer' => true, 'required' => true],
      'status' => ['label' => 'Status', 'type' => 'select', 'required' => true, 'options' => ['direncanakan' => 'Direncanakan', 'aktif' => 'Aktif', 'selesai' => 'Selesai']],
      'keterangan' => ['label' => 'Keterangan', 'type' => 'textarea', 'required' => false],
    ],
    'columns' => ['nama_program' => 'Program', 'sumber_dana' => 'Sumber dana', 'jumlah_anggaran' => 'Anggaran (Rp)', 'tahun' => 'Tahun', 'status' => 'Status'],
    'search' => ['COALESCE(program_lkd.nama_program, pendanaan_lkd.nama_program)', 'pendanaan_lkd.sumber_dana', 'pendanaan_lkd.status', 'pendanaan_lkd.tahun'],
    'list_sql' => 'SELECT pendanaan_lkd.id, COALESCE(program_lkd.nama_program, pendanaan_lkd.nama_program) AS nama_program, pendanaan_lkd.sumber_dana, pendanaan_lkd.jumlah_anggaran, pendanaan_lkd.tahun, pendanaan_lkd.status FROM pendanaan_lkd LEFT JOIN program_lkd ON program_lkd.id = pendanaan_lkd.program_id ORDER BY pendanaan_lkd.tahun DESC, pendanaan_lkd.id DESC'
  ],
  'pengaduan' => [
    'label' => 'Pengaduan',
    'update_only' => true,
    'fields' => [
      'status' => ['label' => 'Status', 'type' => 'select', 'required' => true, 'options' => ['baru' => 'Baru', 'diproses' => 'Diproses', 'selesai' => 'Selesai']],
      'respon_admin' => ['label' => 'Tanggapan administrator', 'type' => 'textarea', 'required' => false],
    ],
    'columns' => ['pelapor' => 'Pelapor', 'judul' => 'Judul', 'kategori' => 'Kategori', 'isi' => 'Isi pengaduan', 'status' => 'Status', 'created_at' => 'Tanggal'],
    'search' => ['users.username', 'pengaduan.judul', 'pengaduan.kategori', 'pengaduan.status'],
    'list_sql' => "SELECT pengaduan.id, COALESCE(users.username, 'Akun dihapus') AS pelapor, pengaduan.judul, pengaduan.kategori, pengaduan.isi, pengaduan.status, pengaduan.created_at FROM pengaduan LEFT JOIN users ON users.id = pengaduan.user_id ORDER BY pengaduan.created_at DESC, pengaduan.id DESC"
  ],
  'kegiatan_lkd' => [
    'label' => 'Kegiatan LKD',
    'fields' => [
      'jenis' => ['label' => 'Jenis LKD', 'type' => 'select', 'required' => true, 'options' => ['RT' => 'RT', 'RW' => 'RW', 'PKK' => 'PKK', 'Posyandu' => 'Posyandu', 'LPM' => 'LPM', 'Karang Taruna' => 'Karang Taruna']],
      'bulan' => ['label' => 'Bulan (1-12)', 'type' => 'number', 'min' => 1, 'max' => 12, 'integer' => true, 'required' => true],
      'tahun' => ['label' => 'Tahun', 'type' => 'number', 'min' => 2000, 'max' => 2155, 'integer' => true, 'required' => true],
      'jumlah' => ['label' => 'Jumlah kegiatan', 'type' => 'number', 'min' => 0, 'integer' => true, 'required' => true],
    ],
    'columns' => ['jenis' => 'Jenis LKD', 'bulan' => 'Bulan', 'tahun' => 'Tahun', 'jumlah' => 'Jumlah'],
    'search' => ['jenis', 'bulan', 'tahun'],
    'list_sql' => 'SELECT id, jenis, bulan, tahun, jumlah FROM kegiatan_lkd ORDER BY tahun DESC, bulan DESC, jenis'
  ],
  'indikator_kinerja' => [
    'label' => 'Indikator Kinerja',
    'fields' => [
      'nama' => ['label' => 'Nama indikator', 'type' => 'text', 'required' => true],
      'nilai' => ['label' => 'Nilai (%)', 'type' => 'number', 'min' => 0, 'max' => 100, 'step' => '0.01', 'required' => true],
      'status' => ['label' => 'Keterangan', 'type' => 'text', 'required' => true],
      'ikon' => ['label' => 'Ikon Bootstrap', 'type' => 'text', 'required' => true],
      'warna' => ['label' => 'Warna', 'type' => 'select', 'required' => true, 'options' => ['blue' => 'Biru', 'green' => 'Hijau', 'teal' => 'Teal', 'amber' => 'Amber']],
    ],
    'columns' => ['nama' => 'Nama indikator', 'nilai' => 'Nilai (%)', 'status' => 'Keterangan', 'warna' => 'Warna'],
    'search' => ['nama', 'status'],
    'list_sql' => 'SELECT id, nama, nilai, status, warna FROM indikator_kinerja ORDER BY id DESC'
  ],
];

// Token ini melindungi operasi tambah, ubah, dan hapus yang diproses di bawah.
if (!isset($_SESSION['settings_csrf'])) {
  $_SESSION['settings_csrf'] = bin2hex(random_bytes(32));
}

$allowedDocumentExtensions = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx'];

// Dokumen disimpan langsung di public/dokumen dan tidak memakai tabel database.
if (
  $menu === 'pengaturan'
  && $_SERVER['REQUEST_METHOD'] === 'POST'
  && in_array($_POST['action'] ?? '', ['upload_document', 'delete_document'], true)
) {
  $message = '';
  $messageType = 'success';

  try {
    if ($role !== 'admin') {
      throw new RuntimeException('Hanya administrator yang dapat mengelola dokumen.');
    }
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!is_string($csrfToken) || !hash_equals($_SESSION['settings_csrf'], $csrfToken)) {
      throw new RuntimeException('Sesi formulir tidak valid. Muat ulang halaman dan coba lagi.');
    }

    $documentDirectory = dirname(__DIR__) . '/public/dokumen';
    if (!is_dir($documentDirectory) && !mkdir($documentDirectory, 0755, true) && !is_dir($documentDirectory)) {
      throw new RuntimeException('Folder dokumen tidak dapat dibuat.');
    }

    if ($_POST['action'] === 'delete_document') {
      $fileName = $_POST['document_name'] ?? '';
      if (
        !is_string($fileName)
        || basename($fileName) !== $fileName
        || !in_array(strtolower(pathinfo($fileName, PATHINFO_EXTENSION)), $allowedDocumentExtensions, true)
      ) {
        throw new RuntimeException('Nama dokumen tidak valid.');
      }
      $filePath = $documentDirectory . DIRECTORY_SEPARATOR . $fileName;
      if (!is_file($filePath) || is_link($filePath)) {
        throw new RuntimeException('Dokumen tidak ditemukan.');
      }
      if (!unlink($filePath)) {
        throw new RuntimeException('Dokumen gagal dihapus.');
      }
      $message = 'Dokumen berhasil dihapus.';
    } else {
      $documents = $_FILES['documents'] ?? null;
      if (
        !is_array($documents)
        || !isset($documents['name'], $documents['tmp_name'], $documents['error'], $documents['size'])
        || !is_array($documents['name'])
        || !is_array($documents['tmp_name'])
        || !is_array($documents['error'])
        || !is_array($documents['size'])
      ) {
        throw new RuntimeException('Pilih setidaknya satu dokumen untuk diunggah.');
      }

      $uploadedCount = 0;
      $uploadErrors = [];
      if (count($documents['name']) > 10) {
        throw new RuntimeException('Maksimal 10 dokumen dapat diunggah sekaligus.');
      }
      foreach ($documents['name'] as $index => $originalName) {
        $uploadError = $documents['error'][$index] ?? UPLOAD_ERR_NO_FILE;
        if ($uploadError === UPLOAD_ERR_NO_FILE) {
          continue;
        }
        if ($uploadError !== UPLOAD_ERR_OK) {
          $uploadErrors[] = 'Ada file yang gagal diunggah (kode ' . (int) $uploadError . ').';
          continue;
        }

        $originalName = is_string($originalName) ? basename(str_replace('\\', '/', $originalName)) : '';
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        $temporaryPath = $documents['tmp_name'][$index] ?? '';
        $fileSizeValue = $documents['size'][$index] ?? null;
        if (!in_array($extension, $allowedDocumentExtensions, true)) {
          $uploadErrors[] = ($originalName ?: 'File tanpa nama') . ': format tidak didukung.';
          continue;
        }
        if (
          !is_string($temporaryPath)
          || !is_numeric($fileSizeValue)
          || (int) $fileSizeValue < 1
          || (int) $fileSizeValue > 20 * 1024 * 1024
          || !is_uploaded_file($temporaryPath)
        ) {
          $uploadErrors[] = $originalName . ': file tidak valid atau lebih dari 20 MB.';
          continue;
        }

        $baseName = pathinfo($originalName, PATHINFO_FILENAME);
        $safeBaseName = trim((string) preg_replace('/[^A-Za-z0-9_-]+/', '-', $baseName), '-_');
        $safeBaseName = substr($safeBaseName ?: 'dokumen', 0, 100);
        $destinationName = $safeBaseName . '-' . bin2hex(random_bytes(6)) . '.' . $extension;
        $destinationPath = $documentDirectory . DIRECTORY_SEPARATOR . $destinationName;
        if (!move_uploaded_file($temporaryPath, $destinationPath)) {
          $uploadErrors[] = $originalName . ': gagal disimpan.';
          continue;
        }
        $uploadedCount++;
      }

      if ($uploadedCount === 0 && !$uploadErrors) {
        throw new RuntimeException('Pilih setidaknya satu dokumen untuk diunggah.');
      }
      if ($uploadedCount > 0) {
        $message = $uploadedCount . ' dokumen berhasil diunggah.';
      }
      if ($uploadErrors) {
        $message = ($message ? $message . ' ' : '') . implode(' ', $uploadErrors);
        $messageType = $uploadedCount > 0 ? 'warning' : 'danger';
      }
    }
  } catch (Throwable $exception) {
    $messageType = 'danger';
    $message = $exception->getMessage();
  }

  $_SESSION['settings_flash'] = ['type' => $messageType, 'message' => $message];
  header('Location: dashboard.php?menu=pengaturan&tab=dokumen');
  exit;
}

// Permintaan POST divalidasi terhadap konfigurasi di atas sebelum perubahan database dilakukan.
if ($menu === 'pengaturan' && $_SERVER['REQUEST_METHOD'] === 'POST') {
  $table = $_POST['table'] ?? '';
  $redirectTab = isset($settingsTables[$table]) ? $table : 'users';
  $message = '';
  $messageType = 'success';

  try {
    if ($role !== 'admin') {
      throw new RuntimeException('Hanya administrator yang dapat mengelola data.');
    }
    if (!isset($settingsTables[$table])) {
      throw new RuntimeException('Tabel yang dipilih tidak valid.');
    }
    if (!hash_equals($_SESSION['settings_csrf'], $_POST['csrf_token'] ?? '')) {
      throw new RuntimeException('Sesi formulir tidak valid. Muat ulang halaman dan coba lagi.');
    }

    $connection = require __DIR__ . '/koneksi.php';
    $action = $_POST['action'] ?? '';
    $id = filter_var($_POST['id'] ?? 0, FILTER_VALIDATE_INT);

    // Cabang hapus menjaga akun yang sedang dipakai dan administrator terakhir tetap aman.
    if ($action === 'delete') {
      if (!$id || $id < 1) {
        throw new RuntimeException('ID data tidak valid.');
      }
      if ($table === 'users') {
        if ((int) $id === (int) $user_id) {
          throw new RuntimeException('Akun yang sedang digunakan tidak dapat dihapus.');
        }
        $userQuery = $connection->prepare('SELECT role FROM users WHERE id = ?');
        $userQuery->execute([$id]);
        $userToDelete = $userQuery->get_result()->fetch_assoc();
        if ($userToDelete && $userToDelete['role'] === 'admin') {
          $adminCount = (int) $connection->query("SELECT COUNT(*) AS total FROM users WHERE role = 'admin'")->fetch_assoc()['total'];
          if ($adminCount <= 1) {
            throw new RuntimeException('Admin terakhir tidak dapat dihapus.');
          }
        }
      }
      if ($table === 'kecamatan') {
        $districtQuery = $connection->prepare(
          'SELECT COUNT(*) AS total FROM desa WHERE kecamatan = (SELECT nama_kecamatan FROM kecamatan WHERE id = ?)'
        );
        $districtQuery->execute([$id]);
        if ((int) $districtQuery->get_result()->fetch_assoc()['total'] > 0) {
          throw new RuntimeException('Kecamatan tidak dapat dihapus selama masih memiliki data desa.');
        }
      }
      $statement = $connection->prepare("DELETE FROM `$table` WHERE id = ?");
      $statement->execute([$id]);
      $message = $statement->affected_rows ? 'Data berhasil dihapus.' : 'Data tidak ditemukan.';
    // Cabang simpan memvalidasi field menurut tipe lalu memilih INSERT atau UPDATE.
    } elseif ($action === 'save') {
      // Opsi relasi dibangun di halaman form, jadi muat ulang dari database untuk validasi POST.
      if ($table === 'desa') {
        $districtOptions = $connection->query('SELECT nama_kecamatan FROM kecamatan ORDER BY nama_kecamatan')->fetch_all(MYSQLI_ASSOC);
        foreach ($districtOptions as $districtOption) {
          $settingsTables['desa']['fields']['kecamatan']['options'][$districtOption['nama_kecamatan']] =
            $districtOption['nama_kecamatan'];
        }
      } elseif ($table === 'lkd') {
        $desaOptions = $connection->query('SELECT id, nama_desa, kecamatan FROM desa ORDER BY kecamatan, nama_desa')->fetch_all(MYSQLI_ASSOC);
        foreach ($desaOptions as $desaOption) {
          $settingsTables['lkd']['fields']['desa_id']['options'][(string) $desaOption['id']] =
            $desaOption['nama_desa'] . ' (' . $desaOption['kecamatan'] . ')';
        }
      } elseif ($table === 'pendanaan_lkd') {
        $programOptions = $connection->query('SELECT id, nama_program FROM program_lkd ORDER BY nama_program')->fetch_all(MYSQLI_ASSOC);
        foreach ($programOptions as $programOption) {
          $settingsTables['pendanaan_lkd']['fields']['program_id']['options'][(string) $programOption['id']] =
            $programOption['nama_program'];
        }
      }

      $fields = $settingsTables[$table]['fields'];
      $values = [];
      foreach ($fields as $name => $field) {
        $value = trim((string) ($_POST[$name] ?? ''));
        $isUpdate = is_int($id) && $id > 0;
        if (!empty($field['secret']) && $isUpdate && $value === '') {
          continue;
        }
        if ($value === '' && !empty($field['required']) && (!$isUpdate || empty($field['secret']))) {
          throw new RuntimeException($field['label'] . ' wajib diisi.');
        }
        if ($value === '' && empty($field['required'])) {
          $values[$name] = null;
          continue;
        }
        if ($field['type'] === 'email' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
          throw new RuntimeException('Format email tidak valid.');
        }
        if ($field['type'] === 'url' && $value !== '') {
          $urlParts = parse_url($value);
          if (!filter_var($value, FILTER_VALIDATE_URL) || !in_array(strtolower($urlParts['scheme'] ?? ''), ['http', 'https'], true)) {
            throw new RuntimeException('Tautan harus menggunakan URL http atau https yang valid.');
          }
        }
        if ($field['type'] === 'number') {
          if (
            !is_numeric($value)
            || (!empty($field['integer']) && filter_var($value, FILTER_VALIDATE_INT) === false)
            || (isset($field['min']) && (float) $value < $field['min'])
            || (isset($field['max']) && (float) $value > $field['max'])
          ) {
            throw new RuntimeException('Nilai ' . $field['label'] . ' tidak valid.');
          }
        }
        if ($field['type'] === 'select' && !array_key_exists($value, $field['options'])) {
          throw new RuntimeException('Pilihan ' . $field['label'] . ' tidak valid.');
        }
        if (!empty($field['secret'])) {
          if (strlen($value) < 6) {
            throw new RuntimeException('Password minimal 6 karakter.');
          }
          $value = password_hash($value, PASSWORD_DEFAULT);
        }
        $values[$name] = $value;
      }

      if ($table === 'users' && isset($values['role']) && (int) $id === (int) $user_id && $values['role'] !== 'admin') {
        throw new RuntimeException('Role akun admin yang sedang digunakan tidak dapat diturunkan.');
      }

      if (is_int($id) && $id > 0) {
        if (!$values) {
          throw new RuntimeException('Tidak ada perubahan yang dikirim.');
        }
        $assignments = implode(', ', array_map(static fn ($column) => "`$column` = ?", array_keys($values)));
        $statement = $connection->prepare("UPDATE `$table` SET $assignments WHERE id = ?");
        $statement->execute([...array_values($values), $id]);
        $message = 'Data berhasil diperbarui.';
      } else {
        if (!empty($settingsTables[$table]['update_only'])) {
          throw new RuntimeException('Data ini hanya dapat diperbarui, bukan ditambahkan dari halaman ini.');
        }
        $columns = array_keys($values);
        $quotedColumns = implode(', ', array_map(static fn ($column) => "`$column`", $columns));
        $placeholders = implode(', ', array_fill(0, count($columns), '?'));
        $statement = $connection->prepare("INSERT INTO `$table` ($quotedColumns) VALUES ($placeholders)");
        $statement->execute(array_values($values));
        $message = 'Data berhasil ditambahkan.';
      }
    } else {
      throw new RuntimeException('Aksi tidak valid.');
    }
  } catch (mysqli_sql_exception $exception) {
    error_log('Pengaturan CRUD: ' . $exception->getMessage());
    $messageType = 'danger';
    $message = match ($exception->getCode()) {
      1062 => 'Data duplikat. Periksa nama, username, email, atau kombinasi yang harus unik.',
      1451 => 'Data tidak dapat dihapus karena masih digunakan oleh data lain.',
      1452 => 'Relasi data tidak valid. Pastikan data induk yang dipilih tersedia.',
      default => 'Terjadi kesalahan database. Periksa data lalu coba lagi.'
    };
  } catch (Throwable $exception) {
    $messageType = 'danger';
    $message = $exception->getMessage();
  }

  $_SESSION['settings_flash'] = ['type' => $messageType, 'message' => $message];
  header('Location: dashboard.php?menu=pengaturan&tab=' . rawurlencode($redirectTab));
  exit;
}

// Pesan hasil aksi hanya ditampilkan sekali oleh pages/pengaturan.php setelah redirect.
$settingsFlash = $_SESSION['settings_flash'] ?? null;
unset($_SESSION['settings_flash']);