<?php
define('BASEPATH', __DIR__);
require __DIR__ . '/../../include/sesi.php';
require __DIR__ . '/../../include/organisasi.php';
mulai_sesi();
jaga_aksi_admin('../dashboard.php?page=kandidat');

require __DIR__ . '/../../include/connection.php';
require __DIR__ . '/_foto.php';

$foto = null;
$kandidatFor = strtolower(trim((string)($_POST['kandidat_for'] ?? '')));
try {
   if (!org_valid($kandidatFor)) {
      throw new RuntimeException('Organisasi kandidat tidak valid.');
   }
   $isi     = baca_isian_kandidat();
   $foto    = simpan_foto($_FILES['foto'] ?? []);
   $periode = periode_aktif();

   $sql = $con->prepare("INSERT INTO t_kandidat (nama_calon, foto, visi, misi, periode, kandidat_for) VALUES (?, ?, ?, ?, ?, ?)");
   $sql->bind_param('ssssss', $isi['nama'], $foto, $isi['visi'], $isi['misi'], $periode, $kandidatFor);
   $sql->execute();
} catch (Throwable $err) {
   hapus_foto($foto);
   error_log('Tambah kandidat gagal: ' . $err->getMessage());
   $_SESSION['isian'] = array_intersect_key($_POST, ['nama' => 1, 'visi' => 1, 'misi' => 1, 'kandidat_for' => 1]);
   pesan('gagal', get_class($err) === 'RuntimeException' ? $err->getMessage() : 'Kandidat gagal disimpan.');
   pindah('../dashboard.php?page=kandidat&action=tambah');
}

pesan('sukses', 'Kandidat ' . $isi['nama'] . ' (' . org_info($kandidatFor)['nama'] . ') sudah ditambahkan.');
pindah('../dashboard.php?page=kandidat&org=' . urlencode($kandidatFor));
