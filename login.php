<?php
/**
 * Endpoint autentikasi yang menerima formulir dari index.php dan mengirim JSON.
 * Memverifikasi hash password, memutakhirkan hash lama, lalu membentuk sesi dashboard.
 */

require __DIR__ . '/session.php';
startAppSession();

// Set header untuk JSON response
header('Content-Type: application/json');

// Initialize response
$response = [
    'success' => false,
    'message' => '',
    'error_type' => ''
];

try {
    // Check jika form di-submit via POST
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Method tidak diizinkan');
    }

    $csrfToken = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : '';
    if (
        !isset($_SESSION['login_csrf'])
        || !hash_equals($_SESSION['login_csrf'], $csrfToken)
    ) {
        http_response_code(400);
        throw new Exception('Sesi formulir tidak valid. Muat ulang halaman dan coba lagi.');
    }

    // Get input
    $username_email = is_string($_POST['username_email'] ?? null) ? trim($_POST['username_email']) : '';
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';

    // Validasi input kosong
    if (empty($username_email)) {
        $response['message'] = 'Email atau username tidak boleh kosong';
        $response['error_type'] = 'username_error';
        throw new Exception('username_error');
    }

    if (empty($password)) {
        $response['message'] = 'Password tidak boleh kosong';
        $response['error_type'] = 'password_error';
        throw new Exception('password_error');
    }

    // Koneksi database
    $conn = include __DIR__ . '/koneksi.php';

    if (!$conn) {
        throw new Exception('Gagal include koneksi.php');
    }

    // Cek koneksi
    if ($conn->connect_error) {
        throw new Exception('Database error: ' . $conn->connect_error);
    }

    // Query untuk cari user berdasarkan username atau email
    $query = "SELECT id, username, email, password, nama_lengkap, role FROM users WHERE username = ? OR email = ?";
    $stmt = $conn->prepare($query);

    if (!$stmt) {
        throw new Exception('Prepare statement gagal: ' . $conn->error);
    }

    // Bind parameter
    $stmt->bind_param('ss', $username_email, $username_email);

    // Execute
    if (!$stmt->execute()) {
        throw new Exception('Execute gagal: ' . $stmt->error);
    }

    // Get result
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        // User tidak ditemukan
        $response['message'] = 'Email atau username salah';
        $response['error_type'] = 'username_error';
        $stmt->close();
        $conn->close();
        echo json_encode($response);
        exit;
    }

    // User ditemukan
    $user = $result->fetch_assoc();

    // Hash modern diverifikasi langsung; hash MD5 lama ditingkatkan setelah autentikasi berhasil.
    $password_verified = password_verify($password, $user['password']);
    $legacy_md5_verified = strlen($user['password']) === 32
        && hash_equals($user['password'], md5($password));

    if (!$password_verified && !$legacy_md5_verified) {
        // Password salah
        $response['message'] = 'Password salah';
        $response['error_type'] = 'password_error';
        $stmt->close();
        $conn->close();
        echo json_encode($response);
        exit;
    }

    if ($legacy_md5_verified || password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
        $upgraded_hash = password_hash($password, PASSWORD_DEFAULT);

        if ($upgraded_hash === false) {
            throw new Exception('Gagal mengamankan password');
        }

        $upgrade_query = "UPDATE users SET password = ? WHERE id = ?";
        $upgrade_stmt = $conn->prepare($upgrade_query);
        $upgrade_stmt->bind_param('si', $upgraded_hash, $user['id']);
        $upgrade_stmt->execute();
        $upgrade_stmt->close();
    }

    // Login berhasil - set session
    session_regenerate_id(true);
    unset($_SESSION['is_guest']);
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
    $_SESSION['role'] = $user['role'];
    $_SESSION['logged_in'] = true;
    $_SESSION['login_time'] = time();

    // Set remember me jika dicentang
    $isHttps = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    if (isset($_POST['remember_me']) && $_POST['remember_me'] == 1) {
        setcookie('user_email', $user['email'], [
            'expires' => time() + (30 * 24 * 60 * 60),
            'path' => '/',
            'secure' => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    } else {
        setcookie('user_email', '', [
            'expires' => time() - 3600,
            'path' => '/',
            'secure' => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    // Response sukses
    $response['success'] = true;
    $response['message'] = 'Login berhasil! Redirecting...';
    $response['redirect'] = 'dashboard.php';

    // Cleanup
    $stmt->close();
    $conn->close();

} catch (Exception $e) {
    // Log error untuk debugging
    error_log("Login Error: " . $e->getMessage());

    if ($response['error_type'] === '') {
        $response['message'] = $e->getMessage() === 'Sesi formulir tidak valid. Muat ulang halaman dan coba lagi.'
            ? $e->getMessage()
            : 'Terjadi kesalahan pada server. Silakan coba lagi.';
        $response['error_type'] = 'server_error';
    }

    // Cleanup connection jika ada
    if (isset($stmt)) {
        $stmt->close();
    }
    if (isset($conn)) {
        $conn->close();
    }
}

// Return response sebagai JSON
echo json_encode($response);
exit;
?>
