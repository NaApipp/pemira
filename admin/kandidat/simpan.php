<?php
define('BASEPATH', __DIR__);
require __DIR__ . '/../../include/sesi.php';
mulai_sesi();
jaga_aksi_admin('../dashboard.php?page=kandidat');

require __DIR__ . '/../../include/connection.php';
require __DIR__ . '/_foto.php';

$foto = null;
try {
   $isi     = baca_isian_kandidat();
   $foto    = simpan_foto($_FILES['foto'] ?? []);
   $periode = date('Y') . '/' . (date('Y') + 1);

   $sql = $con->prepare("INSERT INTO t_kandidat (nama_calon, foto, visi, misi, periode) VALUES (?, ?, ?, ?, ?)");
   $sql->bind_param('sssss', $isi['nama'], $foto, $isi['visi'], $isi['misi'], $periode);
   $sql->execute();
} catch (Throwable $err) {
   hapus_foto($foto);
   error_log('Tambah kandidat gagal: ' . $err->getMessage());
   $_SESSION['isian'] = array_intersect_key($_POST, ['nama' => 1, 'visi' => 1, 'misi' => 1]);
   pesan('gagal', get_class($err) === 'RuntimeException' ? $err->getMessage() : 'Kandidat gagal disimpan.');
   pindah('../dashboard.php?page=kandidat&action=tambah');
}

pesan('sukses', 'Kandidat ' . $isi['nama'] . ' sudah ditambahkan.');
pindah('../dashboard.php?page=kandidat');
