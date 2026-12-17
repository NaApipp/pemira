<?php
define('BASEPATH', __DIR__);
require __DIR__ . '/../../include/sesi.php';
mulai_sesi();
jaga_aksi_admin('../dashboard.php?page=user');

require __DIR__ . '/../../include/connection.php';
require __DIR__ . '/../../include/masuk.php';

$nis  = trim((string)($_POST['nis'] ?? ''));
$nama = trim((string)($_POST['nama'] ?? ''));
$jk   = (string)($_POST['jk'] ?? '');
$kls  = (string)($_POST['kelas'] ?? '');
$pil  = (string)($_POST['pemilih'] ?? '');
$tgl  = baca_tanggal((string)($_POST['lahir'] ?? ''));

$salah = null;
if ($nis === '' || $nama === '' || $kls === '' || !in_array($jk, ['L', 'P'], true) || !in_array($pil, ['Y', 'N'], true)) {
   $salah = 'Semua isian wajib dilengkapi.';
} elseif (mb_strlen($nama) > 50 || !preg_match("/^[a-zA-Z '.]+$/", $nama)) {
   $salah = 'Nama hanya boleh berisi huruf, spasi, titik, dan petik tunggal, paling panjang 50 karakter.';
} elseif ($tgl === null) {
   $salah = 'Tanggal lahir belum diisi atau tidak masuk akal.';
}
if ($salah !== null) {
   pesan('gagal', $salah);
   pindah('../dashboard.php?page=user&action=edit&id=' . urlencode($nis));
}

$sql = $con->prepare("UPDATE t_user SET fullname = ?, id_kelas = ?, jk = ?, pemilih = ?, tgl_lahir = ? WHERE id_user = ?");
$sql->bind_param('ssssss', $nama, $kls, $jk, $pil, $tgl, $nis);
$sql->execute();

pesan('sukses', "Data $nama sudah diperbarui.");
pindah('../dashboard.php?page=user');
