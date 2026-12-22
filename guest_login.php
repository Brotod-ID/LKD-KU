<?php
/**
 * Membuat sesi tamu terbatas dan mengarahkannya ke beranda.
 * Pembatasan menu tamu selanjutnya ditegakkan oleh dashboard.php.
 */

require __DIR__ . '/session.php';
startAppSession();
session_regenerate_id(true);

$_SESSION = [];
$_SESSION['user_id'] = 0;
$_SESSION['username'] = 'guest';
$_SESSION['email'] = '';
$_SESSION['nama_lengkap'] = 'Tamu';
$_SESSION['role'] = 'guest';
$_SESSION['is_guest'] = true;
$_SESSION['logged_in'] = true;
$_SESSION['login_time'] = time();

header('Location: ../dashboard.php?menu=beranda');
exit;