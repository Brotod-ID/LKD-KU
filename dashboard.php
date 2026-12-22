<?php
/**
 * Pengontrol dan kerangka utama dashboard yang dilindungi sesi.
 * Memilih pages/{menu}.php; tampilan tersebut mengambil data lewat config/koneksi.php.
 * config/session.php, endpoint autentikasi, dan menu sidebar berbagi sesi yang sama.
 */

require __DIR__ . '/config/session.php';
startAppSession();

date_default_timezone_set('Asia/Jakarta');

// Tolak sesi yang belum terautentikasi atau memiliki role di luar daftar aplikasi.
if (
  !isset($_SESSION['logged_in'], $_SESSION['user_id'], $_SESSION['username'], $_SESSION['nama_lengkap'], $_SESSION['role'])
  || $_SESSION['logged_in'] !== true
  || !in_array($_SESSION['role'], ['admin', 'user', 'guest'], true)
) {
  // Redirect ke login page jika belum login
  header('Location: index.php');
  exit;
}

// Data akun dan role yang dipakai oleh header, halaman, dan pemeriksaan akses.
$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];
$nama_lengkap = $_SESSION['nama_lengkap'];
$role = $_SESSION['role'];
$email = $_SESSION['email'];
$isGuest = $_SESSION['role'] === 'guest' || !empty($_SESSION['is_guest']);

// Daftar izin ini mengontrol file halaman yang dapat dimuat melalui parameter menu.
$menu = isset($_GET['menu']) ? $_GET['menu'] : 'beranda';
$allowedMenus = [
  'beranda',
  'profil',
  'pemetaan',
  'statistik',
  'program',
  'pendanaan',
  'dokumen',
  'berita',
  'monitoring',
  'pengaduan',
  'laporan',
  'pengaturan'
];
if (!in_array($menu, $allowedMenus)) {
  $menu = 'beranda';
}

if ($isGuest && !in_array($menu, ['beranda', 'profil', 'pemetaan'], true)) {
  header('Location: dashboard.php?menu=beranda&guest_notice=1');
  exit;
}

if (in_array($menu, ['pengaturan', 'laporan'], true) && $role !== 'admin') {
  header('Location: dashboard.php?menu=beranda');
  exit;
}

if ($menu === 'pengaturan') {
  require __DIR__ . '/config/pengaturan_crud.php';
}

// Metadata header tetap terpusat di router, sementara isi tiap menu berada di folder pages/.
$pageMeta = [
  'beranda' => ['Dashboard LKD-KU', 'Lembaga Kemasyarakatan Desa Kabupaten Kuningan'],
  'profil' => ['Profil LKD', 'Sejarah, visi, dan struktur organisasi'],
  'pemetaan' => ['Pemetaan LKD', 'Sebaran dan wilayah kerja LKD'],
  'statistik' => ['Statistik & Analitik', 'Data dan indikator kinerja'],
  'program' => ['Program & Kegiatan', 'Agenda dan kegiatan prioritas'],
  'pendanaan' => ['Pendanaan & Hibah', 'Sumber dana dan bantuan program'],
  'dokumen' => ['Dokumen & Regulasi', 'Peraturan dan arsip dokumen'],
  'berita' => ['Berita & Informasi', 'Update terkini dan informasi publik'],
  'monitoring' => ['Monitoring & Evaluasi', 'Tahapan evaluasi kegiatan'],
  'pengaduan' => ['Pengaduan & Aspirasi', 'Layanan aspirasi masyarakat'],
  'laporan' => ['Laporan LKD', 'Rekap data master berdasarkan kecamatan dan desa'],
  'pengaturan' => ['Pengaturan', 'Pengelolaan sistem dan akun']
];

[$pageTitle, $pageSubtitle] = $pageMeta[$menu];

$hariIndonesia = [
  'Sunday' => 'Minggu',
  'Monday' => 'Senin',
  'Tuesday' => 'Selasa',
  'Wednesday' => 'Rabu',
  'Thursday' => 'Kamis',
  'Friday' => 'Jumat',
  'Saturday' => 'Sabtu'
];
$bulanIndonesia = [
  1 => 'Januari',
  2 => 'Februari',
  3 => 'Maret',
  4 => 'April',
  5 => 'Mei',
  6 => 'Juni',
  7 => 'Juli',
  8 => 'Agustus',
  9 => 'September',
  10 => 'Oktober',
  11 => 'November',
  12 => 'Desember'
];
$tanggalHariIni = $hariIndonesia[date('l')] . ', ' . date('j') . ' ' . $bulanIndonesia[(int) date('n')] . ' ' . date('Y');
$profileRole = $isGuest ? 'Guest' : ($role === 'admin' ? 'Admin DPMD' : 'Masyarakat');
?>

<!DOCTYPE html>
<html lang="id" class="bg-body-tertiary">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta
      name="description"
      content="LKD-KU - Sistem informasi Lembaga Kemasyarakatan Desa Kabupaten Kuningan."
    />
    <meta name="theme-color" content="#0b1e4f" />
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?> | LKD-KU</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
      href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"
      rel="stylesheet"
    />

    <!-- Bootstrap 5 -->
    <link
      href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
      rel="stylesheet"
    />
    <!-- Bootstrap Icons -->
    <link
      href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
      rel="stylesheet"
    />
    <!-- Custom styles -->
    <link rel="stylesheet" href="css/style.css" />
  </head>

  <body>
    <div class="app-shell">
      <!-- ================= SIDEBAR ================= -->
      <aside class="sidebar" id="sidebar">
        <div class="sidebar-brand">
        <div class="brand-logo">
          <img src="public/images/IMG_7084.PNG" alt="Logo LKD Kabupaten Kuningan">
        </div>
          <div class="brand-text">
            <div class="brand-title">LKD-KU</div>
            <div class="brand-sub">Kabupaten Kuningan</div>
            <div class="brand-mini">Lembaga Kemasyarakatan Desa</div>
          </div>
        </div>

        <nav class="nav nav-lkd">
          <a class="nav-link <?= $menu === 'beranda' ? 'active' : '' ?>" href="dashboard.php?menu=beranda"><i class="bi bi-house-door-fill"></i> Beranda</a>
          <a class="nav-link <?= $menu === 'profil' ? 'active' : '' ?>" href="dashboard.php?menu=profil"><i class="bi bi-person-badge"></i> Profil LKD</a>
          <a class="nav-link <?= $menu === 'pemetaan' ? 'active' : '' ?>" href="dashboard.php?menu=pemetaan"><i class="bi bi-geo-alt"></i> Pemetaan LKD</a>
          <?php if (!$isGuest): ?>
            <a class="nav-link <?= $menu === 'statistik' ? 'active' : '' ?>" href="dashboard.php?menu=statistik"><i class="bi bi-bar-chart-line"></i> Statistik &amp; Analitik</a>
            <a class="nav-link <?= $menu === 'program' ? 'active' : '' ?>" href="dashboard.php?menu=program"><i class="bi bi-easel2"></i> Program &amp; Kegiatan</a>
            <a class="nav-link <?= $menu === 'pendanaan' ? 'active' : '' ?>" href="dashboard.php?menu=pendanaan"><i class="bi bi-cash-coin"></i> Pendanaan &amp; Hibah</a>
            <a class="nav-link <?= $menu === 'dokumen' ? 'active' : '' ?>" href="dashboard.php?menu=dokumen"><i class="bi bi-file-earmark-text"></i> Dokumen &amp; Regulasi</a>
            <a class="nav-link <?= $menu === 'berita' ? 'active' : '' ?>" href="dashboard.php?menu=berita"><i class="bi bi-newspaper"></i> Berita &amp; Informasi</a>
            <a class="nav-link <?= $menu === 'monitoring' ? 'active' : '' ?>" href="dashboard.php?menu=monitoring"><i class="bi bi-check2-circle"></i> Monitoring &amp; Evaluasi</a>
            <a class="nav-link <?= $menu === 'pengaduan' ? 'active' : '' ?>" href="dashboard.php?menu=pengaduan"><i class="bi bi-chat-dots"></i> Pengaduan &amp; Aspirasi</a>
          <?php endif; ?>
          <?php if ($role === 'admin'): ?>
            <a class="nav-link <?= $menu === 'laporan' ? 'active' : '' ?>" href="dashboard.php?menu=laporan"><i class="bi bi-file-earmark-bar-graph"></i> Laporan</a>
            <a class="nav-link <?= $menu === 'pengaturan' ? 'active' : '' ?>" href="dashboard.php?menu=pengaturan"><i class="bi bi-gear"></i> Pengaturan</a>
          <?php endif; ?>
        </nav>


        
        <div class="sidebar-banner">
          <div class="banner-copy">
            <h6>Bersama LKD Membangun Desa, Menguatkan Kuningan</h6>
          </div>
          <img src="public/images/kuningan-7e38d49374775c99b8457dcde24beb94.webp" alt="Ilustrasi monumen dan lanskap Kabupaten Kuningan" />
        </div>
      </aside>

      <div class="sidebar-backdrop" id="backdrop"></div>

      <!-- ================= MAIN ================= -->
      <div class="main-area">
        <!-- Topbar -->
        <header class="topbar">
          <div class="d-flex align-items-start gap-3">
            <button class="mobile-menu-btn" id="menuBtn" aria-label="Buka menu">
              <i class="bi bi-list"></i>
            </button>
            <div>
              <h1 class="page-title"><?= htmlspecialchars($pageTitle) ?></h1>
              <p class="page-sub"><?= htmlspecialchars($pageSubtitle) ?></p>
            </div>
          </div>

          <div class="topbar-actions">
            <div class="date-picker">
            <button class="date-pill" id="datePickerButton" type="button" aria-expanded="false" aria-controls="calendarPopover">
              <i class="bi bi-calendar3"></i>
              <span class="d-text"><?= htmlspecialchars($tanggalHariIni) ?></span>
              <i class="bi bi-chevron-down text-muted"></i>
            </button>
            <div class="calendar-popover" id="calendarPopover" role="dialog" aria-label="Kalender" hidden>
              <div class="calendar-header">
                <strong id="calendarMonth" class="calendar-month"></strong>
                <div class="calendar-nav">
                  <button type="button" class="calendar-nav-btn" id="previousMonth" aria-label="Bulan sebelumnya">
                    <i class="bi bi-chevron-left"></i>
                  </button>
                  <button type="button" class="calendar-nav-btn" id="nextMonth" aria-label="Bulan berikutnya">
                    <i class="bi bi-chevron-right"></i>
                  </button>
                </div>
              </div>
              <div class="calendar-grid calendar-weekdays" aria-hidden="true"></div>
              <div class="calendar-grid" id="calendarDays"></div>
            </div>
            </div>

            <div class="notification-picker">
              <button class="bell-btn" id="notificationButton" type="button" aria-label="Notifikasi" aria-expanded="false" aria-controls="notificationPopover">
                <i class="bi bi-bell"></i>
                <span class="dot"></span>
              </button>
              <div class="notification-popover" id="notificationPopover" role="status" aria-label="Notifikasi selamat datang" hidden>
                <div class="notification-icon"><i class="bi bi-hand-thumbs-up-fill"></i></div>
                <div>
                  <strong>Selamat datang!</strong>
                  <p><?= htmlspecialchars($nama_lengkap) ?>, selamat datang kembali di Dashboard LKD-KU.</p>
                </div>
              </div>
            </div>
            
            <!-- User Menu Dropdown -->
            <div class="dropdown">
              <button class="user-badge dropdown-toggle" id="userDropdown" data-bs-toggle="dropdown">
                <img src="public/images/avatar.png" alt="Foto profil <?= htmlspecialchars($nama_lengkap) ?>" />
                <span class="u-meta text-start">
                  <span class="u-name d-block"><?= htmlspecialchars($nama_lengkap) ?></span>
                  <span class="u-role"><?= htmlspecialchars($profileRole, ENT_QUOTES, 'UTF-8') ?></span>
                </span>
                <i class="bi bi-chevron-down text-muted ms-1"></i>
              </button>
              <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userDropdown">
                <li><a class="dropdown-item" href="dashboard.php?menu=profil"><i class="bi bi-person-circle"></i> Profil LKD</a></li>
                <?php if ($role === 'admin'): ?>
                  <li><a class="dropdown-item" href="dashboard.php?menu=pengaturan"><i class="bi bi-gear"></i> Pengaturan</a></li>
                <?php endif; ?>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item text-danger" href="config/logout.php"><i class="bi bi-box-arrow-right"></i> Keluar</a></li>
              </ul>
            </div>
          </div>
        </header>

        <!-- Content -->
        <!-- Isi halaman dimuat dari pages/ sesuai menu yang sudah divalidasi di atas. -->
        <main class="content">
          <?php if ($isGuest && isset($_GET['guest_notice'])): ?>
            <div class="alert alert-warning alert-dismissible fade show" role="alert">
              Akun guest hanya dapat membuka Beranda, Profil LKD, dan Pemetaan LKD. Login dengan akun terdaftar untuk menu lainnya.
              <a class="alert-link" href="config/logout.php">Keluar dan login</a>.
              <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
          <?php endif; ?>
          <?php
          $pageFile = __DIR__ . '/pages/' . $menu . '.php';
          if (file_exists($pageFile)) {
            include $pageFile;
          } else {
            include __DIR__ . '/pages/beranda.php';
          }
          ?>
        </main>

        <?php include __DIR__ . '/partials/footer.php'; ?>
      </div>
    </div>

    <!-- Bootstrap menangani komponen interaktif; main.js mengelola kalender, peta, dan grafik. -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script type="module" src="js/main.js?v=master-report-v4"></script>
  </body>
</html>
