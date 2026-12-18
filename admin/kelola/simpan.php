<?php
define('BASEPATH', __DIR__);
require __DIR__ . '/../../include/sesi.php';
mulai_sesi();
jaga_aksi_admin('../dashboard.php?page=admin');

require __DIR__ . '/../../include/connection.php';

$username   = trim((string)($_POST['username'] ?? ''));
$fullname   = trim((string)($_POST['fullname'] ?? ''));
$passBaru   = (string)($_POST['password'] ?? '');
$passUlang  = (string)($_POST['konfirmasi_password'] ?? '');
$passSaya   = (string)($_POST['password_admin'] ?? '');

$gagal = static function (string $teks) use ($username, $fullname): void {
   $_SESSION['isian_admin'] = [
      'username' => $username,
      'fullname' => $fullname,
   ];
   pesan('gagal', $teks);
   pindah('../dashboard.php?page=admin&action=tambah');
};

if ($username === '' || $fullname === '' || $passBaru === '' || $passUlang === '' || $passSaya === '') {
   $gagal('Semua kolom wajib diisi.');
}

if (!preg_match('/^[A-Za-z0-9._-]{3,35}$/', $username)) {
   $gagal('Username harus 3–35 karakter dan hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung.');
}

if (mb_strlen($fullname) > 50) {
   $gagal('Nama lengkap paling panjang 50 karakter.');
}

if (strlen($passBaru) < 8 || strlen($passBaru) > 72) {
   $gagal('Password admin baru harus 8 sampai 72 karakter.');
}

if (!hash_equals($passBaru, $passUlang)) {
   $gagal('Konfirmasi password admin baru tidak cocok.');
}

// Verifikasi password admin yang sedang login
$cekAdmin = $con->prepare("SELECT password FROM t_admin WHERE id_admin = ? LIMIT 1");
$cekAdmin->bind_param('i', $_SESSION['id_admin']);
$cekAdmin->execute();
$cekAdmin->bind_result($hashSaya);
$adminAda = $cekAdmin->fetch();
$cekAdmin->close();

if (!$adminAda || !password_verify($passSaya, (string)$hashSaya)) {
   $gagal('Password konfirmasi akun Anda salah.');
}

// Pastikan username belum digunakan
$cekUser = $con->prepare("SELECT id_admin FROM t_admin WHERE LOWER(username) = LOWER(?) LIMIT 1");
$cekUser->bind_param('s', $username);
$cekUser->execute();
$cekUser->store_result();
$sudahAda = $cekUser->num_rows() > 0;
$cekUser->close();

if ($sudahAda) {
   $gagal("Username '$username' sudah digunakan oleh admin lain.");
}

$hashBaru = password_hash($passBaru, PASSWORD_BCRYPT);
try {
   $ins = $con->prepare("INSERT INTO t_admin (username, fullname, password) VALUES (?, ?, ?)");
   if (!$ins) {
      $gagal('Gagal menyiapkan penyimpanan admin baru.');
   }
   $ins->bind_param('sss', $username, $fullname, $hashBaru);
   if (!$ins->execute()) {
      $ins->close();
      $gagal('Gagal menambahkan admin baru.');
   }
   $ins->close();
} catch (Throwable $e) {
   error_log('Tambah admin gagal: ' . $e->getMessage());
   $gagal('Gagal menambahkan admin baru.');
}

pesan('sukses', "Admin $fullname ($username) berhasil ditambahkan.");
pindah('../dashboard.php?page=admin');
