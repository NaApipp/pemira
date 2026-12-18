<?php
define('BASEPATH', __DIR__);
require __DIR__ . '/../../include/sesi.php';
mulai_sesi();
jaga_aksi_admin('../dashboard.php?page=admin');

require __DIR__ . '/../../include/connection.php';

$targetId = filter_input(INPUT_POST, 'id_admin', FILTER_VALIDATE_INT);
$passSaya = (string)($_POST['password_admin'] ?? '');
$idAktif  = (int)$_SESSION['id_admin'];

if (!$targetId || $targetId < 1) {
   pesan('gagal', 'Akun admin yang dipilih tidak valid.');
   pindah('../dashboard.php?page=admin');
}

if ($targetId === $idAktif) {
   pesan('gagal', 'Tidak bisa menghapus akun admin yang sedang Anda pakai login.');
   pindah('../dashboard.php?page=admin');
}

if ($passSaya === '') {
   pesan('gagal', 'Password konfirmasi wajib diisi.');
   pindah('../dashboard.php?page=admin');
}

// Verifikasi password admin yang sedang login
$cekAdmin = $con->prepare("SELECT password FROM t_admin WHERE id_admin = ? LIMIT 1");
$cekAdmin->bind_param('i', $idAktif);
$cekAdmin->execute();
$cekAdmin->bind_result($hashSaya);
$adminAda = $cekAdmin->fetch();
$cekAdmin->close();

if (!$adminAda || !password_verify($passSaya, (string)$hashSaya)) {
   pesan('gagal', 'Password konfirmasi akun Anda salah. Penghapusan dibatalkan.');
   pindah('../dashboard.php?page=admin');
}

$cekTarget = $con->prepare("SELECT username, fullname FROM t_admin WHERE id_admin = ? LIMIT 1");
$cekTarget->bind_param('i', $targetId);
$cekTarget->execute();
$cekTarget->bind_result($targetUser, $targetNama);
$targetAda = $cekTarget->fetch();
$cekTarget->close();

if (!$targetAda) {
   pesan('gagal', 'Akun admin tidak ditemukan.');
   pindah('../dashboard.php?page=admin');
}

try {
   $del = $con->prepare("DELETE FROM t_admin WHERE id_admin = ?");
   $del->bind_param('i', $targetId);
   $del->execute();
   $del->close();
} catch (Throwable $e) {
   error_log('Hapus admin gagal: ' . $e->getMessage());
   pesan('gagal', 'Gagal menghapus akun admin.');
   pindah('../dashboard.php?page=admin');
}

pesan('sukses', "Admin $targetNama ($targetUser) sudah dihapus.");
pindah('../dashboard.php?page=admin');
