<?php
define('BASEPATH', __DIR__);
require __DIR__ . '/../../include/sesi.php';
mulai_sesi();
jaga_aksi_admin('../dashboard.php?page=kelas');

require __DIR__ . '/../../include/connection.php';

$id    = trim((string)($_POST['id'] ?? ''));
$kelas = trim((string)($_POST['kelas'] ?? ''));

if ($id === '' || $kelas === '' || mb_strlen($kelas) > 10) {
   pesan('gagal', 'Nama kelas wajib diisi, paling panjang 10 karakter.');
   pindah('../dashboard.php?page=kelas&action=edit&id=' . urlencode($id));
}

$sql = $con->prepare("UPDATE t_kelas SET nama_kelas = ? WHERE id_kelas = ?");
$sql->bind_param('ss', $kelas, $id);
$sql->execute();

pesan('sukses', "Kelas $kelas sudah diperbarui.");
pindah('../dashboard.php?page=kelas');
