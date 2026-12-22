<?php
/**
 * Halaman masuk aplikasi dan antarmuka pendaftaran akun.
 * Form login dikirim lewat JavaScript ke config/login.php; sesi/CSRF dikelola config/session.php.
 */
require __DIR__ . '/config/session.php';
startAppSession();

if (!isset($_SESSION['login_csrf'])) {
  $_SESSION['login_csrf'] = bin2hex(random_bytes(32));
}

$rememberedEmail = is_string($_COOKIE['user_email'] ?? null) ? $_COOKIE['user_email'] : '';
?>
<!DOCTYPE html>
<html lang="id">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>LKD-KU | Login</title>
    <meta
      name="description"
      content="Masuk ke LKD-KU, sistem informasi Lembaga Kemasyarakatan Desa Kabupaten Kuningan."
    />

    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
      href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"
      rel="stylesheet"
    />
    <link
      href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
      rel="stylesheet"
    />
    <link
      href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
      rel="stylesheet"
    />
    <link href="css/login.css" rel="stylesheet" />
  </head>
  <body>
    <div class="login-page">
      <div class="login-shell">
        <section class="login-visual">
          <div class="visual-top">
            <div class="brand-logo">
              <img src="public/images/IMG_7084.PNG" alt="Logo LKD Kabupaten Kuningan" />
            </div>
            <div>
              <div class="brand-name">LKD-KU</div>
              <div class="brand-sub">Lembaga Kemasyarakatan Desa</div>
            </div>
          </div>

          <div class="visual-copy">
            <h1>Selamat datang di<br />LKD-KU</h1>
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

        <section class="login-form-panel">
          <div class="login-box">
            <div class="eyebrow"><i class="bi bi-lock-fill"></i> Area Login di sini !</div>
            <h2 class="login-title">Masuk</h2>
            <p class="login-sub">
              Silakan masuk untuk mengakses menu utama dan seluruh informasi LKD Kabupaten Kuningan.
            </p>

            <!-- Endpoint config/login.php memeriksa CSRF dan mengembalikan hasil JSON. -->
            <form id="loginForm" method="POST">
              <!-- Alert Messages -->
              <div id="alertBox" class="alert alert-dismissible fade" role="alert">
                <span id="alertMessage"></span>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
              </div>

              <div class="mb-3">
                <label class="form-label" for="username_email">Email atau Username</label>
                <input
                  id="username_email"
                  name="username_email"
                  type="text"
                  class="form-control"
                  placeholder="masukkan email atau username"
                  maxlength="100"
                  value="<?= htmlspecialchars($rememberedEmail, ENT_QUOTES, 'UTF-8') ?>"
                  required
                />
                <small id="usernameErrorMsg" class="text-danger"></small>
              </div>

              <div class="mb-3">
                <label class="form-label" for="password">Password</label>
                <input
                  id="password"
                  name="password"
                  type="password"
                  class="form-control"
                  placeholder="Masukkan password"
                  maxlength="72"
                  required
                />
                <small id="passwordErrorMsg" class="text-danger"></small>
              </div>

              <div class="form-check d-flex align-items-center justify-content-between">
                <div>
                  <input class="form-check-input" type="checkbox" id="remember_me" name="remember_me" <?= $rememberedEmail !== '' ? 'checked' : '' ?> />
                  <label class="form-check-label ms-2" for="remember_me">Ingat saya</label>
                </div>
                <span class="text-muted small">Password lupa? Hubungi administrator.</span>
              </div>

              <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['login_csrf'], ENT_QUOTES, 'UTF-8') ?>" />
              <button class="login-btn" type="submit" id="loginBtn">Masuk ke Dashboard</button>
            </form>

            <a class="guest-btn" href="config/guest_login.php">Masuk dengan akun guest</a>

            <div class="alt-actions">
              <span>Belum punya akun?</span>
              <a href="config/add_user.php">Daftar di sini</a>
            </div>
          </div>
        </section>
      </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Validasi ringan dan permintaan login; pembuatan akun ditangani config/add_user.php. -->
    <script>
      // Handle Login Form Submission
      document.getElementById('loginForm').addEventListener('submit', function(e) {
        e.preventDefault();

        // Get form values
        const usernameEmail = document.getElementById('username_email').value.trim();
        const password = document.getElementById('password').value;
        const rememberMe = document.getElementById('remember_me').checked;

        // Clear previous errors
        document.getElementById('usernameErrorMsg').style.display = 'none';
        document.getElementById('passwordErrorMsg').style.display = 'none';
        document.getElementById('alertBox').style.display = 'none';

        // Remove invalid classes
        document.getElementById('username_email').classList.remove('is-invalid');
        document.getElementById('password').classList.remove('is-invalid');

        // Validasi input client-side
        if (!usernameEmail) {
          showAlert('Email atau username tidak boleh kosong', 'danger');
          return;
        }
        if (!password) {
          showAlert('Password tidak boleh kosong', 'danger');
          return;
        }

        // Disable button
        const loginBtn = document.getElementById('loginBtn');
        loginBtn.disabled = true;
        loginBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Loading...';

        // Send to login processor
        fetch('config/login.php', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
          },
          body: new URLSearchParams({
            'username_email': usernameEmail,
            'password': password,
            'remember_me': rememberMe ? 1 : 0,
            'csrf_token': document.querySelector('#loginForm [name="csrf_token"]').value
          })
        })
        .then(response => {
          return response.json();
        })
        .then(data => {
          if (data.success === true) {
            // Show success message
            showAlert(data.message, 'success');

            // Redirect ke dashboard setelah 1 detik
            setTimeout(() => {
              window.location.href = data.redirect;
            }, 1000);
          } else {
            // Show error message
            showAlert(data.message, 'danger');

            // Highlight specific field yang error
            if (data.error_type === 'username_error') {
              document.getElementById('usernameErrorMsg').textContent = data.message;
              document.getElementById('usernameErrorMsg').style.display = 'block';
              document.getElementById('username_email').classList.add('is-invalid');
              document.getElementById('username_email').focus();
            } else if (data.error_type === 'password_error') {
              document.getElementById('passwordErrorMsg').textContent = data.message;
              document.getElementById('passwordErrorMsg').style.display = 'block';
              document.getElementById('password').classList.add('is-invalid');
              document.getElementById('password').focus();
            }

            // Re-enable button
            loginBtn.disabled = false;
            loginBtn.innerHTML = 'Masuk ke Dashboard';
          }
        })
        .catch(error => {
          showAlert(error.message || 'Terjadi kesalahan saat login. Silakan coba lagi.', 'danger');

          // Re-enable button
          loginBtn.disabled = false;
          loginBtn.innerHTML = 'Masuk ke Dashboard';
        });
      });

      // Helper function untuk show alert
      function showAlert(message, type) {
        const alertBox = document.getElementById('alertBox');
        alertBox.className = 'alert alert-' + type + ' alert-dismissible fade show';
        document.getElementById('alertMessage').textContent = message;
        alertBox.style.display = 'block';
      }

      // Clear error saat user mulai typing
      document.getElementById('username_email').addEventListener('input', function() {
        this.classList.remove('is-invalid');
        document.getElementById('usernameErrorMsg').style.display = 'none';
      });

      document.getElementById('password').addEventListener('input', function() {
        this.classList.remove('is-invalid');
        document.getElementById('passwordErrorMsg').style.display = 'none';
      });
    </script>
  </body>
</html>
