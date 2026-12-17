<?php
// Membuka kunci peserta yang terlalu sering salah tanggal lahir.
define('BASEPATH', __DIR__);
require __DIR__ . '/../../include/sesi.php';
mulai_sesi();
jaga_aksi_admin('../dashboard.php?page=user');

require __DIR__ . '/../../include/connection.php';
require __DIR__ . '/../../include/masuk.php';

$nis = (string)($_GET['nis'] ?? '');
lupakan_gagal($con, kunci_pemilih($nis));
pesan('sukses', "Kunci NIM $nis sudah dibuka. Peserta bisa mencoba masuk lagi.");
pindah('../dashboard.php?page=user&q=' . urlencode($nis));
