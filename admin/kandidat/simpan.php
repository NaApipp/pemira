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
   if (!$sql) {
      throw new RuntimeException('Database kandidat belum siap untuk menyimpan organisasi kandidat.');
   }
   $sql->bind_param('ssssss', $isi['nama'], $foto, $isi['visi'], $isi['misi'], $periode, $kandidatFor);
   if (!$sql->execute()) {
      throw new RuntimeException('Database kandidat menolak penyimpanan.');
   }
   $sql->close();
} catch (Throwable $err) {
   hapus_foto($foto);
   error_log('Tambah kandidat gagal: ' . $err->getMessage());
   $_SESSION['isian'] = array_intersect_key($_POST, ['nama' => 1, 'visi' => 1, 'misi' => 1, 'kandidat_for' => 1]);
   $pesan = get_class($err) === 'RuntimeException' ? $err->getMessage() : 'Kandidat gagal disimpan.';
   $detail = strtolower($err->getMessage());
   if (strpos($detail, 'kandidat_for') !== false || strpos($detail, 'unknown column') !== false) {
      $pesan = 'Skema database production belum mendukung organisasi kandidat. Jalankan migrasi multi-organisasi lalu coba lagi.';
   }
   pesan('gagal', $pesan);
   pindah('../dashboard.php?page=kandidat&action=tambah');
}

pesan('sukses', 'Kandidat ' . $isi['nama'] . ' (' . org_info($kandidatFor)['nama'] . ') sudah ditambahkan.');
pindah('../dashboard.php?page=kandidat&org=' . urlencode($kandidatFor));
