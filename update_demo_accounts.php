<?php
/**
 * Atur ulang akun demo lewat CLI. Password hanya dimasukkan saat dijalankan,
 * lalu disimpan menggunakan password_hash() dan tidak ditulis ke source code.
 */
if (PHP_SAPI !== 'cli') {
  http_response_code(404);
  exit('Not Found');
}

$demoAccounts = [
  ['email' => 'akhdan@email', 'username' => 'akhdan', 'name' => 'Akhdan Demo', 'role' => 'admin'],
  ['email' => 'brotod@email', 'username' => 'brotod', 'name' => 'Brotod Demo', 'role' => 'user'],
  ['email' => 'dpmdkuningan@gmail.com', 'username' => 'dpmdkuningan', 'name' => 'Admin DPMD Kuningan', 'role' => 'admin'],
];

try {
  $connection = require __DIR__ . '/koneksi.php';
  $connection->begin_transaction();
  $credentials = [];

  foreach ($demoAccounts as $account) {
    fwrite(STDOUT, 'Password baru untuk ' . $account['email'] . ': ');
    $password = trim((string) fgets(STDIN));
    if (strlen($password) < 6) {
      throw new RuntimeException('Password akun demo minimal 6 karakter.');
    }

    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
    if ($passwordHash === false) {
      throw new RuntimeException('Gagal membuat hash password akun demo.');
    }
    $lookup = $connection->prepare('SELECT id FROM users WHERE email = ? OR username = ?');
    $lookup->execute([$account['email'], $account['username']]);
    $matches = $lookup->get_result()->fetch_all(MYSQLI_ASSOC);
    $lookup->close();
    if (count($matches) > 1) {
      throw new RuntimeException('Email dan username akun demo menunjuk ke akun berbeda: ' . $account['email']);
    }

    if ($matches) {
      $statement = $connection->prepare(
        'UPDATE users SET username = ?, email = ?, password = ?, nama_lengkap = ?, role = ? WHERE id = ?'
      );
      $statement->execute([
        $account['username'],
        $account['email'],
        $passwordHash,
        $account['name'],
        $account['role'],
        (int) $matches[0]['id'],
      ]);
    } else {
      $statement = $connection->prepare(
        'INSERT INTO users (username, email, password, nama_lengkap, role) VALUES (?, ?, ?, ?, ?)'
      );
      $statement->execute([
        $account['username'],
        $account['email'],
        $passwordHash,
        $account['name'],
        $account['role'],
      ]);
    }
    $statement->close();
    $credentials[] = [$account['email'], $account['username'], $password];
  }

  $connection->commit();
  $connection->close();
  fwrite(STDOUT, PHP_EOL . "Akun demo berhasil diperbarui:" . PHP_EOL);
  foreach ($credentials as [$email, $username, $password]) {
    fwrite(STDOUT, "Email: {$email} | Username: {$username} | Password: {$password}" . PHP_EOL);
  }
} catch (Throwable $exception) {
  if (isset($connection) && $connection instanceof mysqli) {
    $connection->rollback();
    $connection->close();
  }
  error_log('Atur ulang akun demo: ' . $exception->getMessage());
  fwrite(STDERR, 'Pembaruan akun demo gagal: ' . $exception->getMessage() . PHP_EOL);
  exit(1);
}
