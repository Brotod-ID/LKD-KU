<?php
/**
 * Bootstrap satu akun administrator melalui CLI setelah database disiapkan.
 * Menggunakan koneksi.php; kata sandi acak hanya ditampilkan sekali saat pembuatan berhasil.
 */

if (PHP_SAPI !== 'cli') {
  http_response_code(404);
  exit('Not Found');
}

try {
  $connection = require __DIR__ . '/koneksi.php';
  $username = 'dpmd_initial_admin';
  $existing = $connection->prepare('SELECT id FROM users WHERE username = ? LIMIT 1');
  $existing->execute([$username]);
  if ($existing->get_result()->fetch_assoc()) {
    fwrite(STDERR, "Akun bootstrap administrator sudah pernah dibuat.\n");
    exit(1);
  }

  $password = rtrim(strtr(base64_encode(random_bytes(24)), '+/', '-_'), '=');
  $email = $username . '@localhost.invalid';
  $fullName = 'Administrator DPMD';
  $role = 'admin';
  $passwordHash = password_hash($password, PASSWORD_DEFAULT);
  if ($passwordHash === false) {
    throw new RuntimeException('Gagal membuat password administrator.');
  }

  $statement = $connection->prepare(
    'INSERT INTO users (username, email, password, nama_lengkap, role) VALUES (?, ?, ?, ?, ?)'
  );
  $statement->bind_param('sssss', $username, $email, $passwordHash, $fullName, $role);
  $statement->execute();
  $statement->close();
  $connection->close();

  fwrite(STDOUT, "Akun administrator berhasil dibuat.\n");
  fwrite(STDOUT, "Username: {$username}\n");
  fwrite(STDOUT, "Password (simpan sekarang): {$password}\n");
} catch (mysqli_sql_exception $exception) {
  error_log('Bootstrap administrator: ' . $exception->getMessage());
  fwrite(STDERR, "Akun administrator gagal dibuat karena database atau akun tersebut bermasalah.\n");
  exit(1);
} catch (RuntimeException $exception) {
  error_log('Bootstrap administrator: ' . $exception->getMessage());
  fwrite(STDERR, $exception->getMessage() . "\n");
  exit(1);
}
