<?php
define('BASEPATH', __DIR__);
require __DIR__ . '/../../include/sesi.php';
require __DIR__ . '/../../include/organisasi.php';
mulai_sesi();
jaga_aksi_admin('../dashboard.php?page=user');

require __DIR__ . '/../../include/connection.php';

$nis      = trim((string)($_POST['nis'] ?? ''));
$nama     = trim((string)($_POST['nama'] ?? ''));
$jk       = (string)($_POST['jk'] ?? '');
$fakultas = trim((string)($_POST['fakultas'] ?? ''));
$pil      = (string)($_POST['pemilih'] ?? '');

$salah = null;
if ($nis === '' || $nama === '' || $fakultas === '' || !in_array($jk, ['L', 'P'], true) || !in_array($pil, ['Y', 'N'], true)) {
   $salah = 'Semua isian wajib dilengkapi.';
} elseif (mb_strlen($nama) > 50 || !preg_match("/^[\p{L}\s.',-]+$/u", $nama)) {
   $salah = 'Nama hanya boleh berisi huruf, spasi, titik, koma, tanda hubung, dan petik tunggal, paling panjang 50 karakter.';
} elseif (petakan_fakultas_ke_hima($fakultas) === null) {
   $salah = 'Fakultas / HIMA tidak dapat dipetakan ke HIMASIF, HIMATEK, atau himadef.';
}

if ($salah !== null) {
   pesan('gagal', $salah);
   pindah('../dashboard.php?page=user&action=edit&id=' . urlencode($nis));
}

$sql = $con->prepare("UPDATE t_user SET fullname = ?, fakultas = ?, jk = ?, pemilih = ? WHERE id_user = ?");
$sql->bind_param('sssss', $nama, $fakultas, $jk, $pil, $nis);
$sql->execute();
$sql->close();

pesan('sukses', "Data $nama sudah diperbarui.");
pindah('../dashboard.php?page=user');
