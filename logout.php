<?php
/**
 * Menghapus sesi autentikasi dan cookie "ingat saya", lalu kembali ke index.php.
 */

require __DIR__ . '/session.php';
startAppSession();

// Hapus isi sesi dan cookie sesi sebelum membatalkan sesi di server.
$_SESSION = [];
$sessionCookie = session_get_cookie_params();
setcookie(session_name(), '', [
    'expires' => time() - 3600,
    'path' => $sessionCookie['path'],
    'domain' => $sessionCookie['domain'],
    'secure' => $sessionCookie['secure'],
    'httponly' => $sessionCookie['httponly'],
    'samesite' => $sessionCookie['samesite'] ?? 'Lax',
]);
session_destroy();

// Hapus cookie persisten yang dibuat oleh config/login.php jika tersedia.
if (isset($_COOKIE['user_email'])) {
    $isHttps = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    setcookie('user_email', '', [
        'expires' => time() - 3600,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

// Redirect ke login page
header('Location: ../index.php?logout=1');
exit;
?>
