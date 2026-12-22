<?php
/**
 * Endpoint pendaftaran akun sekaligus halaman formulir yang dipanggil dari index.php.
 * POST divalidasi, dilindungi CSRF, dan disimpan melalui config/koneksi.php dengan password hash.
 */

require __DIR__ . '/session.php';
startAppSession();

if (!isset($_SESSION['registration_csrf'])) {
    $_SESSION['registration_csrf'] = bin2hex(random_bytes(32));
}

// Permintaan formulir ditangani sebagai JSON agar dapat ditampilkan tanpa memuat ulang halaman.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=utf-8');
    $response = ['success' => false, 'message' => 'Data pendaftaran tidak valid.'];
    $postString = static fn (string $key): string => is_string($_POST[$key] ?? null) ? $_POST[$key] : '';

    $csrfToken = $postString('csrf_token');
    if (!hash_equals($_SESSION['registration_csrf'], $csrfToken)) {
        http_response_code(400);
        $response['message'] = 'Sesi formulir tidak valid. Muat ulang halaman dan coba lagi.';
        echo json_encode($response);
        exit;
    }

    $username = trim($postString('username'));
    $email = trim($postString('email'));
    $namaLengkap = trim($postString('nama_lengkap'));
    $password = $postString('password');

    if ($username === '' || strlen($username) > 50) {
        http_response_code(422);
        $response['message'] = 'Username wajib diisi dan maksimal 50 karakter.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
        http_response_code(422);
        $response['message'] = 'Format email tidak valid atau terlalu panjang.';
    } elseif ($namaLengkap === '' || strlen($namaLengkap) > 100) {
        http_response_code(422);
        $response['message'] = 'Nama lengkap wajib diisi dan maksimal 100 karakter.';
    } elseif (strlen($password) < 6 || strlen($password) > 72) {
        http_response_code(422);
        $response['message'] = 'Password harus terdiri dari 6 sampai 72 karakter.';
    } else {
        try {
            $connection = require __DIR__ . '/koneksi.php';
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            if ($passwordHash === false) {
                throw new RuntimeException('Password hashing failed.');
            }

            $statement = $connection->prepare(
                'INSERT INTO users (username, email, password, nama_lengkap, role) VALUES (?, ?, ?, ?, ?)'
            );
            $role = 'user';
            $statement->bind_param('sssss', $username, $email, $passwordHash, $namaLengkap, $role);
            $statement->execute();
            $statement->close();
            $connection->close();

            http_response_code(201);
            $response = ['success' => true, 'message' => 'Akun berhasil dibuat. Silakan masuk menggunakan akun baru Anda.'];
        } catch (mysqli_sql_exception $exception) {
            error_log('Registrasi pengguna: ' . $exception->getMessage());
            http_response_code($exception->getCode() === 1062 ? 409 : 500);
            $response['message'] = $exception->getCode() === 1062
                ? 'Username atau email sudah terdaftar.'
                : 'Pendaftaran gagal karena kesalahan server. Silakan coba lagi.';
        } catch (RuntimeException $exception) {
            error_log('Registrasi pengguna: ' . $exception->getMessage());
            http_response_code(500);
            $response['message'] = 'Pendaftaran gagal karena kesalahan server. Silakan coba lagi.';
        }
    }

    echo json_encode($response);
    exit;
}
?>
<!-- Form ini menampilkan validasi dari endpoint di atas dan mengembalikan pengguna ke halaman login. -->
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>LKD-KU | Daftar Akun</title>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet" />
    <style>
      :root {
        --lkd-navy: #0b1e4f;
        --lkd-blue: #1d4ed8;
        --lkd-blue-soft: #eaf1ff;
        --lkd-bg: #f4f6f9;
        --lkd-text: #1f2a44;
        --lkd-muted: #6b7280;
        --lkd-border: #e6e9ef;
        --lkd-green: #16a34a;
      }

      * { box-sizing: border-box; }

      body {
        margin: 0;
        min-height: 100vh;
        font-family: "Inter", "Segoe UI", sans-serif;
        background: linear-gradient(135deg, #edf4ff 0%, #f8fafc 45%, #eef7f1 100%);
        color: var(--lkd-text);
      }

      .register-page {
        min-height: 100vh;
        display: grid;
        place-items: center;
        padding: 24px;
      }

      .register-shell {
        width: min(1100px, 100%);
        min-height: 680px;
        background: rgba(255, 255, 255, 0.9);
        border: 1px solid rgba(230, 233, 239, 0.8);
        border-radius: 28px;
        box-shadow: 0 24px 60px rgba(15, 23, 42, 0.12);
        overflow: hidden;
        display: grid;
        grid-template-columns: 1.08fr 0.92fr;
      }

      .register-visual {
        background: linear-gradient(180deg, #0d1f4d 0%, #112d68 35%, #0d2046 100%);
        padding: 38px 34px 28px;
        position: relative;
        color: #fff;
      }

      .visual-top {
        display: flex;
        align-items: center;
        gap: 14px;
        margin-bottom: 40px;
      }

      .brand-logo {
        width: 58px;
        height: 58px;
        border-radius: 18px;
        background: rgba(255, 255, 255, 0.12);
        display: grid;
        place-items: center;
        border: 1px solid rgba(255,255,255,0.18);
        flex-shrink: 0;
        overflow: hidden;
      }

      .brand-logo img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
      }

      .brand-name {
        font-size: 16px;
        font-weight: 700;
        letter-spacing: 0.05em;
      }

      .brand-sub {
        font-size: 12px;
        color: rgba(255,255,255,0.75);
      }

      .visual-copy {
        margin-top: 12px;
      }

      .visual-copy h1 {
        font-size: clamp(30px, 3vw, 52px);
        font-weight: 800;
        line-height: 1.08;
        letter-spacing: -0.04em;
        margin: 0 0 16px;
      }

      .visual-copy p {
        margin: 0;
        max-width: 420px;
        font-size: 15px;
        line-height: 1.7;
        color: rgba(255,255,255,0.82);
      }

      .feature-list {
        list-style: none;
        padding: 0;
        margin: 36px 0 0;
        display: grid;
        gap: 16px;
      }

      .feature-list li {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 12px 14px;
        border-radius: 14px;
        background: rgba(255,255,255,0.06);
        border: 1px solid rgba(255,255,255,0.08);
        backdrop-filter: blur(4px);
      }

      .feature-list i {
        font-size: 18px;
        flex-shrink: 0;
      }

      .register-form-panel {
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 36px 28px;
      }

      .register-box {
        width: min(420px, 100%);
      }

      .eyebrow {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 7px 12px;
        border-radius: 999px;
        background: var(--lkd-blue-soft);
        color: var(--lkd-blue);
        font-size: 12px;
        font-weight: 700;
        margin-bottom: 16px;
      }

      .register-title {
        font-size: clamp(28px, 2.3vw, 38px);
        font-weight: 800;
        letter-spacing: -0.04em;
        margin: 0;
      }

      .register-sub {
        color: var(--lkd-muted);
        margin: 12px 0 28px;
        line-height: 1.6;
      }

      .form-label {
        font-size: 13px;
        font-weight: 700;
        color: var(--lkd-text);
        margin-bottom: 8px;
      }

      .form-control {
        height: 52px;
        border-radius: 14px;
        border: 1px solid var(--lkd-border);
        background: #fff;
        padding: 0 16px;
        font-size: 14px;
      }

      .form-control:focus {
        border-color: rgba(29, 78, 216, 0.5);
        box-shadow: 0 0 0 0.2rem rgba(29, 78, 216, 0.12);
      }

      .form-select {
        height: 52px;
        border-radius: 14px;
        border: 1px solid var(--lkd-border);
        background: #fff;
        padding: 0 16px;
        font-size: 14px;
      }

      .form-select:focus {
        border-color: rgba(29, 78, 216, 0.5);
        box-shadow: 0 0 0 0.2rem rgba(29, 78, 216, 0.12);
      }

      .register-btn {
        width: 100%;
        height: 52px;
        border: none;
        border-radius: 14px;
        background: linear-gradient(135deg, var(--lkd-blue) 0%, #3b82f6 100%);
        color: #fff;
        font-weight: 700;
        font-size: 15px;
        margin-top: 18px;
        box-shadow: 0 14px 26px rgba(29, 78, 216, 0.24);
      }

      .register-btn:hover {
        filter: brightness(1.02);
      }

      .alt-actions {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        margin-top: 18px;
        font-size: 13px;
      }

      .alt-actions a {
        color: var(--lkd-blue);
        font-weight: 600;
        text-decoration: none;
      }

      .alert {
        margin-bottom: 20px;
      }

      .success-box {
        margin-top: 26px;
        padding: 12px 14px;
        border-radius: 12px;
        background: #d1fae5;
        border: 1px solid #a7f3d0;
        color: #065f46;
        font-size: 12.5px;
        line-height: 1.6;
      }

      @media (max-width: 920px) {
        .register-shell {
          grid-template-columns: 1fr;
          min-height: auto;
        }

        .register-visual {
          min-height: 430px;
        }
      }

      @media (max-width: 575px) {
        .register-page {
          padding: 16px;
        }

        .register-visual,
        .register-form-panel {
          padding-left: 20px;
          padding-right: 20px;
        }
      }
    </style>
</head>
<body>
    <div class="register-page">
      <div class="register-shell">
        <section class="register-visual">
          <div class="visual-top">
            <div class="brand-logo">
              <img src="../public/images/IMG_7084.PNG" alt="Logo LKD Kabupaten Kuningan" />
            </div>
            <div>
              <div class="brand-name">LKD-KU</div>
              <div class="brand-sub">Lembaga Kemasyarakatan Desa</div>
            </div>
          </div>

          <div class="visual-copy">
            <h1>Belum punya akun?<br />LKD-KU</h1>
            <p>
              Sistem pendataan, pemantauan, dan pemetaan kegiatan lembaga kemasyarakatan desa
              untuk mendukung pelayanan publik yang lebih terukur dan transparan.
            </p>
          </div>

          <ul class="feature-list">
            <li><i class="bi bi-graph-up-arrow"></i><span>Monitoring kegiatan desa secara real-time</span></li>
            <li><i class="bi bi-map-fill"></i><span>Pemetaan sebaran LKD per kecamatan</span></li>
            <li><i class="bi bi-shield-check"></i><span>Data terintegrasi dan akses terkontrol</span></li>
          </ul>
        </section>

        <section class="register-form-panel">
          <div class="register-box">
            <div class="eyebrow"><i class="bi bi-person-plus-fill"></i> Daftar Akun</div>
            <h2 class="register-title">Buat Akun Baru</h2>
            <p class="register-sub">
              Silakan isi form di bawah untuk membuat akun baru Anda.
            </p>

            <!-- Alert Messages -->
            <div id="alertBox" class="alert alert-dismissible fade" role="alert" style="display: none;">
              <span id="alertMessage"></span>
              <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>

            <form id="registerForm" method="POST">
              <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['registration_csrf'], ENT_QUOTES, 'UTF-8') ?>" />
              <div class="mb-3">
                <label class="form-label" for="username">Username</label>
                <input
                  id="username"
                  name="username"
                  type="text"
                  class="form-control"
                  placeholder="Pilih username Anda"
                  maxlength="50"
                  required
                />
                <small id="usernameError" class="text-danger" style="display: none;"></small>
              </div>

              <div class="mb-3">
                <label class="form-label" for="email">Email</label>
                <input
                  id="email"
                  name="email"
                  type="email"
                  class="form-control"
                  placeholder="nama@email.com"
                  maxlength="100"
                  required
                />
                <small id="emailError" class="text-danger" style="display: none;"></small>
              </div>

              <div class="mb-3">
                <label class="form-label" for="nama_lengkap">Nama Lengkap</label>
                <input
                  id="nama_lengkap"
                  name="nama_lengkap"
                  type="text"
                  class="form-control"
                  placeholder="Masukkan nama lengkap Anda"
                  maxlength="100"
                  required
                />
              </div>

              <div class="mb-3">
                <label class="form-label" for="password">Password</label>
                <input
                  id="password"
                  name="password"
                  type="password"
                  class="form-control"
                  placeholder="6 sampai 72 karakter"
                  maxlength="72"
                  required
                />
                <small id="passwordError" class="text-danger" style="display: none;"></small>
              </div>

              <button class="register-btn" type="submit" id="registerBtn">Daftar Akun</button>
            </form>

            <div class="alt-actions">
              <span>Sudah punya akun?</span>
              <a href="../index.php">Masuk di sini</a>
            </div>

            <div id="successBox" class="success-box" style="display: none;">
              <i class="bi bi-check-circle"></i>
              <strong>Akun berhasil dibuat!</strong> Silakan <a href="../index.php" style="color: inherit; font-weight: bold;">login di sini</a>.
            </div>
          </div>
        </section>
      </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Kirim formulir secara asynchronous ke endpoint yang sama dan tampilkan pesan validasinya. -->
    <script>
      document.getElementById('registerForm').addEventListener('submit', function(e) {
        e.preventDefault();

        const username = document.getElementById('username').value.trim();
        const email = document.getElementById('email').value.trim();
        const nama_lengkap = document.getElementById('nama_lengkap').value.trim();
        const password = document.getElementById('password').value;

        // Clear previous errors
        document.getElementById('usernameError').style.display = 'none';
        document.getElementById('emailError').style.display = 'none';
        document.getElementById('passwordError').style.display = 'none';
        document.getElementById('alertBox').style.display = 'none';
        document.getElementById('successBox').style.display = 'none';
        document.getElementById('username').classList.remove('is-invalid');
        document.getElementById('email').classList.remove('is-invalid');
        document.getElementById('password').classList.remove('is-invalid');

        // Validasi
        if (!username) {
          showError('usernameError', 'Username tidak boleh kosong');
          return;
        }
        if (!email) {
          showError('emailError', 'Email tidak boleh kosong');
          return;
        }
        if (!nama_lengkap) {
          showAlert('Nama lengkap tidak boleh kosong', 'danger');
          return;
        }
        if (!password || password.length < 6) {
          showError('passwordError', 'Password minimal 6 karakter');
          return;
        }

        // Disable button
        const registerBtn = document.getElementById('registerBtn');
        registerBtn.disabled = true;
        registerBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Mendaftar...';

        // Send to server
        fetch(window.location.href, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
          },
          body: new URLSearchParams({
            'username': username,
            'email': email,
            'nama_lengkap': nama_lengkap,
            'password': password,
            'csrf_token': document.querySelector('#registerForm [name="csrf_token"]').value
          })
        })
        .then(async response => {
          const data = await response.json();
          if (!response.ok || data.success !== true) {
            throw new Error(data.message || 'Pendaftaran gagal. Silakan coba lagi.');
          }
          document.getElementById('registerForm').reset();
          document.getElementById('successBox').style.display = 'block';
          document.getElementById('successBox').querySelector('strong').textContent = data.message;
        })
        .catch(error => {
          showAlert(error.message, 'danger');
          registerBtn.disabled = false;
          registerBtn.innerHTML = 'Daftar Akun';
        });
      });

      function showError(elementId, message) {
        document.getElementById(elementId).textContent = message;
        document.getElementById(elementId).style.display = 'block';
        document.getElementById(elementId).parentElement.querySelector('.form-control, .form-select').classList.add('is-invalid');
      }

      function showAlert(message, type) {
        const alertBox = document.getElementById('alertBox');
        alertBox.className = 'alert alert-' + type + ' alert-dismissible fade show';
        document.getElementById('alertMessage').textContent = message;
        alertBox.style.display = 'block';
      }

      // Clear error saat typing
      document.getElementById('username').addEventListener('input', function() {
        this.classList.remove('is-invalid');
        document.getElementById('usernameError').style.display = 'none';
      });

      document.getElementById('email').addEventListener('input', function() {
        this.classList.remove('is-invalid');
        document.getElementById('emailError').style.display = 'none';
      });

      document.getElementById('password').addEventListener('input', function() {
        this.classList.remove('is-invalid');
        document.getElementById('passwordError').style.display = 'none';
      });
    </script>
</body>
</html>
