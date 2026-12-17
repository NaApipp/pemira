<?php
define('BASEPATH', __DIR__);
require __DIR__ . '/../../include/sesi.php';
require __DIR__ . '/../../include/organisasi.php';
mulai_sesi();
jaga_aksi_admin('../dashboard.php?page=kandidat');

require __DIR__ . '/../../include/connection.php';
require __DIR__ . '/_foto.php';

$id          = (int)($_POST['id'] ?? 0);
$kandidatFor = strtolower(trim((string)($_POST['kandidat_for'] ?? '')));
$baru        = null;
try {
   if (!org_valid($kandidatFor)) {
      throw new RuntimeException('Organisasi kandidat tidak valid.');
   }
   $isi = baca_isian_kandidat();

   // Nama foto lama diambil dari database, bukan dari formulir
   $st = $con->prepare("SELECT foto FROM t_kandidat WHERE id_kandidat = ?");
   $st->bind_param('i', $id);
   $st->execute();
   $st->bind_result($lama);
   if (!$st->fetch()) {
      throw new RuntimeException('Kandidat tidak ditemukan.');
   }
   $st->close();

   if (($_FILES['foto']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
      $baru = simpan_foto($_FILES['foto']);
   }
   $foto = $baru ?? $lama;

   $sql = $con->prepare("UPDATE t_kandidat SET nama_calon = ?, foto = ?, visi = ?, misi = ?, kandidat_for = ? WHERE id_kandidat = ?");
   $sql->bind_param('sssssi', $isi['nama'], $foto, $isi['visi'], $isi['misi'], $kandidatFor, $id);
   $sql->execute();
   if ($baru !== null) {
      hapus_foto($lama);
   }
} catch (Throwable $err) {
   hapus_foto($baru);
   error_log('Ubah kandidat gagal: ' . $err->getMessage());
   $_SESSION['isian'] = array_intersect_key($_POST, ['nama' => 1, 'visi' => 1, 'misi' => 1, 'kandidat_for' => 1]);
   pesan('gagal', get_class($err) === 'RuntimeException' ? $err->getMessage() : 'Perubahan gagal disimpan.');
   pindah('../dashboard.php?page=kandidat&action=edit&id=' . $id);
}

pesan('sukses', 'Data ' . $isi['nama'] . ' (' . org_info($kandidatFor)['nama'] . ') sudah diperbarui.');
pindah('../dashboard.php?page=kandidat&org=' . urlencode($kandidatFor));
