<?php

/**
 * Seeder CLI yang dapat dijalankan ulang untuk mengisi database dengan data sintetis.
 * Gunakan hanya untuk pengujian: transaksi dibatalkan bila gagal, data diberi penanda UJI DATA,
 * dan akun uji dibuat dengan password hash (password awal hanya dicetak saat akun dibuat).
 */
if (PHP_SAPI !== 'cli') {
  http_response_code(404);
  exit('Not Found');
}

require __DIR__ . '/session.php';

try {
  // Seluruh perubahan seeder berada dalam satu transaksi agar kegagalan tidak meninggalkan data parsial.
  $connection = require __DIR__ . '/koneksi.php';
  $connection->begin_transaction();
  mt_srand(20261102);

  $testUsername = 'uji_data_2026';
  $testEmail = 'uji.data.2026@localhost.invalid';
  $testUserQuery = $connection->prepare('SELECT id FROM users WHERE username = ?');
  $testUserQuery->execute([$testUsername]);
  $testUser = $testUserQuery->get_result()->fetch_assoc();
  $testPassword = null;

  if ($testUser) {
    $testUserId = (int) $testUser['id'];
  } else {
    $testPassword = rtrim(strtr(base64_encode(random_bytes(24)), '+/', '-_'), '=');
    $testPasswordHash = password_hash($testPassword, PASSWORD_DEFAULT);
    if ($testPasswordHash === false) {
      throw new RuntimeException('Gagal membuat password akun uji.');
    }

    $testFullName = 'Pengguna Data Uji 2026';
    $testRole = 'user';
    $insertTestUser = $connection->prepare(
      'INSERT INTO users (username, email, password, nama_lengkap, role) VALUES (?, ?, ?, ?, ?)'
    );
    $insertTestUser->bind_param('sssss', $testUsername, $testEmail, $testPasswordHash, $testFullName, $testRole);
    $insertTestUser->execute();
    $testUserId = (int) $connection->insert_id;
    $insertTestUser->close();
  }
  $testUserQuery->close();

  // Buat desa dan kombinasi jenis LKD uji di setiap kecamatan pada peta Kuningan.
  $districts = [
    'Pancalang', 'Pasawahan', 'Cilimus', 'Mandirancan', 'Cigandamekar',
    'Japara', 'Jalaksana', 'Cipicung', 'Kalimanggis', 'Sindangagung',
    'Cigugur', 'Cidahu', 'Ciawigebang', 'Kuningan', 'Kramatmulya',
    'Lebakwangi', 'Garawangi', 'Nusaherang', 'Kadugede', 'Cimahi',
    'Luragung', 'Ciwaru', 'Darma', 'Hantara', 'Ciniru', 'Maleber',
    'Cibingbin', 'Selajambe', 'Cibeureum', 'Karangkencana', 'Cilebak', 'Subang',
  ];
  $districtInsert = $connection->prepare('INSERT IGNORE INTO kecamatan (nama_kecamatan) VALUES (?)');
  foreach ($districts as $district) {
    $districtInsert->execute([$district]);
  }
  $districtInsert->close();

  $types = ['RT', 'RW', 'PKK', 'Posyandu', 'LPM', 'Karang Taruna'];
  $villageInsert = $connection->prepare(
    'INSERT IGNORE INTO desa (nama_desa, kecamatan, lengkap) VALUES (?, ?, ?)'
  );
  $villageLookup = $connection->prepare(
    'SELECT id FROM desa WHERE nama_desa = ? AND LOWER(kecamatan) = LOWER(?)'
  );
  $lkdInsert = $connection->prepare(
    'INSERT IGNORE INTO lkd (desa_id, jenis, status) VALUES (?, ?, ?)'
  );

  foreach ($districts as $district) {
    for ($villageNumber = 1; $villageNumber <= 3; $villageNumber++) {
      $villageName = sprintf('Desa Uji 2026 %02d', $villageNumber);
      $isComplete = mt_rand(0, 1);
      $villageInsert->bind_param('ssi', $villageName, $district, $isComplete);
      $villageInsert->execute();
      $villageLookup->bind_param('ss', $villageName, $district);
      $villageLookup->execute();
      $village = $villageLookup->get_result()->fetch_assoc();
      if (!$village) {
        throw new RuntimeException('Gagal menemukan desa uji setelah disimpan.');
      }

      $selectedTypes = $types;
      shuffle($selectedTypes);
      $typeCount = mt_rand(3, count($types));
      foreach (array_slice($selectedTypes, 0, $typeCount) as $type) {
        $status = mt_rand(1, 100) <= 86 ? 'aktif' : 'tidak_aktif';
        $villageId = (int) $village['id'];
        $lkdInsert->bind_param('iss', $villageId, $type, $status);
        $lkdInsert->execute();
      }
    }
  }
  $villageInsert->close();
  $villageLookup->close();
  $lkdInsert->close();

  // Isi data program, kegiatan, dan indikator yang digunakan dashboard/statistik.
  $programs = [
    ['Pemberdayaan Keluarga', 'bi-people'],
    ['Gotong Royong dan Lingkungan', 'bi-tree'],
    ['Kesehatan Masyarakat', 'bi-heart-pulse'],
    ['Penguatan Kepemudaan', 'bi-trophy'],
    ['Pelatihan Ekonomi Desa', 'bi-shop'],
    ['Literasi Digital Desa', 'bi-laptop'],
    ['Ketahanan Pangan Lokal', 'bi-flower1'],
    ['Peningkatan Kapasitas RT/RW', 'bi-diagram-3'],
    ['Pembinaan Posyandu', 'bi-hospital'],
    ['Kolaborasi Karang Taruna', 'bi-people-fill'],
    ['Kebersihan Lingkungan', 'bi-recycle'],
    ['Musyawarah Pembangunan Desa', 'bi-chat-square-text'],
  ];
  $programInsert = $connection->prepare(
    'INSERT IGNORE INTO program_lkd (nama_program, jumlah_desa, status, ikon) VALUES (?, ?, ?, ?)'
  );
  foreach ($programs as $index => [$programName, $icon]) {
    $programName = sprintf('UJI DATA - %s %02d - 2026', $programName, $index + 1);
    $villageCount = mt_rand(10, 96);
    $programStatus = ['Berjalan', 'Perencanaan', 'Selesai'][mt_rand(0, 2)];
    $programInsert->bind_param('siss', $programName, $villageCount, $programStatus, $icon);
    $programInsert->execute();
  }
  $programInsert->close();

  $activityInsert = $connection->prepare(
    'INSERT IGNORE INTO kegiatan_lkd (jenis, bulan, tahun, jumlah) VALUES (?, ?, ?, ?)'
  );
  foreach ([2024, 2025, 2026] as $year) {
    foreach ($types as $type) {
      for ($month = 1; $month <= 12; $month++) {
        $activityCount = mt_rand(18, 620);
        $activityInsert->bind_param('siii', $type, $month, $year, $activityCount);
        $activityInsert->execute();
      }
    }
  }
  $activityInsert->close();

  $indicators = [
    ['Partisipasi Warga Uji', 'blue'],
    ['Kelengkapan Laporan Uji', 'green'],
    ['Cakupan Pembinaan Uji', 'teal'],
    ['Ketepatan Program Uji', 'amber'],
    ['Keterlibatan Pemuda Uji', 'blue'],
    ['Kegiatan Posyandu Uji', 'green'],
    ['Kolaborasi LKD Uji', 'teal'],
    ['Pengelolaan Aspirasi Uji', 'amber'],
  ];
  $indicatorInsert = $connection->prepare(
    'INSERT IGNORE INTO indikator_kinerja (nama, nilai, status, ikon, warna) VALUES (?, ?, ?, ?, ?)'
  );
  $indicatorIcons = ['bi-people-fill', 'bi-clipboard-check', 'bi-heart-pulse', 'bi-award'];
  foreach ($indicators as $index => [$indicatorName, $color]) {
    $indicatorName = 'UJI DATA - ' . $indicatorName;
    $indicatorValue = mt_rand(5200, 9900) / 100;
    $indicatorStatus = $indicatorValue >= 80 ? 'Baik' : 'Perlu pemantauan';
    $indicatorIcon = $indicatorIcons[$index % count($indicatorIcons)];
    $indicatorInsert->bind_param('sdsss', $indicatorName, $indicatorValue, $indicatorStatus, $indicatorIcon, $color);
    $indicatorInsert->execute();
  }
  $indicatorInsert->close();

  // Isi modul tambahan; nama unik dan INSERT bersyarat menjaga seeder tetap idempoten.
  $fundingNames = [
    'Pembinaan lembaga kemasyarakatan',
    'Penguatan layanan masyarakat',
    'Kegiatan kesehatan keluarga',
    'Pelatihan kewirausahaan warga',
    'Pengembangan kapasitas pemuda',
    'Program lingkungan bersih',
    'Dukungan administrasi desa',
    'Pemberdayaan kelompok perempuan',
    'Peningkatan kapasitas kader',
    'Kegiatan kolaborasi LKD',
    'Pelatihan pelaporan kegiatan',
    'Kegiatan ketahanan pangan',
    'Pembinaan organisasi masyarakat',
    'Program literasi masyarakat',
    'Pengembangan kegiatan olahraga',
    'Pemeliharaan fasilitas kegiatan',
    'Penyuluhan kesehatan masyarakat',
    'Penguatan forum komunikasi',
    'Kegiatan sosial kemasyarakatan',
    'Pendampingan administrasi program',
    'Pengembangan usaha lokal',
    'Peningkatan partisipasi warga',
    'Kegiatan edukasi lingkungan',
    'Program pembinaan terpadu',
  ];
  $fundingProgramInsert = $connection->prepare(
    'INSERT IGNORE INTO program_lkd (nama_program, jumlah_desa, status, ikon) VALUES (?, ?, ?, ?)'
  );
  $fundingProgramLookup = $connection->prepare('SELECT id FROM program_lkd WHERE nama_program = ?');
  $fundingProgramIds = [];
  foreach ($fundingNames as $index => $fundingName) {
    $fundingName = sprintf('UJI DATA - %s %02d', $fundingName, $index + 1);
    $villageCount = 0;
    $programStatus = 'Berjalan';
    $programIcon = 'bi-cash-stack';
    $fundingProgramInsert->bind_param('siss', $fundingName, $villageCount, $programStatus, $programIcon);
    $fundingProgramInsert->execute();
    $fundingProgramLookup->bind_param('s', $fundingName);
    $fundingProgramLookup->execute();
    $fundingProgram = $fundingProgramLookup->get_result()->fetch_assoc();
    if (!$fundingProgram) {
      throw new RuntimeException('Gagal menemukan program pendanaan uji setelah disimpan.');
    }
    $fundingProgramIds[$index] = (int) $fundingProgram['id'];
  }
  $fundingProgramInsert->close();
  $fundingProgramLookup->close();

  $fundingInsert = $connection->prepare(
    'INSERT INTO pendanaan_lkd (program_id, nama_program, sumber_dana, jumlah_anggaran, tahun, status, keterangan)
     SELECT ?, ?, ?, ?, ?, ?, ? WHERE NOT EXISTS (SELECT 1 FROM pendanaan_lkd WHERE nama_program = ?)'
  );
  $fundingLinkExisting = $connection->prepare(
    'UPDATE pendanaan_lkd SET program_id = ? WHERE nama_program = ? AND program_id IS NULL'
  );
  $fundingSources = ['APBD Kabupaten (data uji)', 'Dana Desa (data uji)', 'Hibah (data uji)', 'Swadaya Masyarakat (data uji)'];
  foreach ($fundingNames as $index => $fundingName) {
    $fundingName = sprintf('UJI DATA - %s %02d', $fundingName, $index + 1);
    $fundingProgramId = $fundingProgramIds[$index];
    $fundingSource = $fundingSources[$index % count($fundingSources)];
    $amount = mt_rand(500, 25000) * 10000;
    $year = mt_rand(2024, 2026);
    $fundingStatus = ['direncanakan', 'aktif', 'selesai'][mt_rand(0, 2)];
    $note = 'Data sintetis untuk pengujian. Bukan alokasi anggaran resmi.';
    $fundingInsert->bind_param('issdisss', $fundingProgramId, $fundingName, $fundingSource, $amount, $year, $fundingStatus, $note, $fundingName);
    $fundingInsert->execute();
    $fundingLinkExisting->bind_param('is', $fundingProgramId, $fundingName);
    $fundingLinkExisting->execute();
  }
  $fundingInsert->close();
  $fundingLinkExisting->close();

  // Pengaduan ditautkan ke akun uji agar riwayat pengguna dapat dicoba.
  $complaintTitles = [
    'Mohon informasi jadwal pembinaan',
    'Saran perbaikan pendataan LKD',
    'Pertanyaan tentang pelaporan kegiatan',
    'Usulan kegiatan kebersihan lingkungan',
    'Mohon panduan pengelolaan dokumen',
    'Saran untuk kegiatan pemberdayaan warga',
    'Pertanyaan status program desa',
    'Usulan pembinaan kader masyarakat',
    'Permintaan informasi kegiatan Posyandu',
    'Saran koordinasi antar lembaga',
    'Pertanyaan penggunaan dashboard',
    'Usulan pelatihan pengurus LKD',
    'Mohon tindak lanjut aspirasi warga',
    'Saran penyampaian berita kegiatan',
    'Pertanyaan data kecamatan',
    'Usulan peningkatan partisipasi pemuda',
    'Saran untuk layanan masyarakat',
    'Pertanyaan rekap kegiatan tahunan',
  ];
  $complaintInsert = $connection->prepare(
    'INSERT INTO pengaduan (user_id, judul, kategori, isi, status, respon_admin)
     SELECT ?, ?, ?, ?, ?, ? WHERE NOT EXISTS (SELECT 1 FROM pengaduan WHERE judul = ?)'
  );
  $complaintCategories = ['Data LKD', 'Program', 'Pelayanan', 'Lainnya'];
  $complaintStatuses = ['baru', 'diproses', 'selesai'];
  foreach ($complaintTitles as $index => $complaintTitle) {
    $title = sprintf('UJI DATA - %s %02d', $complaintTitle, $index + 1);
    $category = $complaintCategories[$index % count($complaintCategories)];
    $body = 'Pesan sintetis untuk menguji formulir, riwayat, dan status pengaduan. Tidak mewakili laporan warga sebenarnya.';
    $status = $complaintStatuses[$index % count($complaintStatuses)];
    $response = $status === 'baru' ? null : 'Tanggapan contoh untuk pengujian alur tindak lanjut.';
    $complaintInsert->bind_param('issssss', $testUserId, $title, $category, $body, $status, $response, $title);
    $complaintInsert->execute();
  }
  $complaintInsert->close();

  // Tampilkan jumlah akhir dan kredensial satu kali, lalu tutup koneksi setelah commit.
  $connection->commit();

  $tables = [
    'users', 'kecamatan', 'desa', 'lkd', 'program_lkd', 'berita', 'kegiatan_lkd',
    'indikator_kinerja', 'pendanaan_lkd', 'pengaduan',
  ];
  foreach ($tables as $table) {
    $count = (int) $connection->query('SELECT COUNT(*) AS total FROM ' . $table)->fetch_assoc()['total'];
    echo $table . ': ' . $count . PHP_EOL;
  }
  if ($testPassword !== null) {
    echo PHP_EOL . "Akun uji pengguna dibuat untuk melihat riwayat pengaduan:" . PHP_EOL;
    echo 'Username: ' . $testUsername . PHP_EOL;
    echo 'Password: ' . $testPassword . PHP_EOL;
    echo 'Simpan password ini; aplikasi hanya menyimpan hash-nya.' . PHP_EOL;
  } else {
    echo PHP_EOL . 'Akun uji pengguna sudah ada; kata sandinya tidak diubah.' . PHP_EOL;
  }
  echo PHP_EOL . 'Semua data sintetis menggunakan penanda UJI DATA / Desa Uji 2026.' . PHP_EOL;
  $connection->close();
} catch (Throwable $exception) {
  if (isset($connection) && $connection instanceof mysqli) {
    $connection->rollback();
    $connection->close();
  }
  error_log('Seed data uji: ' . $exception->getMessage());
  fwrite(STDERR, 'Pengisian data uji gagal dan transaksi dibatalkan: ' . $exception->getMessage() . PHP_EOL);
  exit(1);
}
