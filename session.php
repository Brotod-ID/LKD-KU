<?php

/**
 * Pengaturan sesi bersama untuk halaman dan endpoint aplikasi.
 * Dipanggil sebelum membaca/menulis $_SESSION agar cookie dan kebijakan keamanan konsisten.
 */
function startAppSession(): void
{
  if (session_status() === PHP_SESSION_ACTIVE) {
    return;
  }

  $isHttps = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
  ini_set('session.use_strict_mode', '1');
  ini_set('session.use_only_cookies', '1');
  ini_set('session.use_trans_sid', '0');
  session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => $isHttps,
    'httponly' => true,
    'samesite' => 'Lax',
  ]);
  session_start();
}
