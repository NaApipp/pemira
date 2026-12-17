<?php
// Menarik satu suara supaya peserta bisa memilih lagi.
define('BASEPATH', __DIR__);
require __DIR__ . '/../../include/sesi.php';
mulai_sesi();
jaga_aksi_admin('../dashboard.php?page=user');

$kembali = function (string $jenis, string $pesan) {
   pesan($jenis, $pesan);
   $q = http_build_query(array_filter([
      'page'  => 'user',
      'q'     => (string)($_POST['q'] ?? ''),
      'kelas' => (string)($_POST['filter_kelas'] ?? ''),
      'hlm'   => (int)($_POST['hlm'] ?? 1),
   ]));
   header('Location: ../dashboard.php?' . $q);
   exit;
};

$nis    = trim((string)($_POST['nis'] ?? ''));
$alasan = trim((string)($_POST['alasan'] ?? ''));
if ($nis === '' || $alasan === '' || mb_strlen($alasan) > 255) {
   $kembali('gagal', 'Alasan reset wajib diisi, paling panjang 255 karakter.');
}

require __DIR__ . '/../../include/connection.php';
require __DIR__ . '/../../include/suara.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$periode = date('Y') . '/' . (date('Y') + 1);

try {
   $con->begin_transaction();

   // Baris dikunci supaya dua admin tidak menarik suara yang sama dua kali
   $st = $con->prepare("SELECT waktu, pilihan FROM t_pemilih WHERE nis = ? AND periode = ? FOR UPDATE");
   $st->bind_param('ss', $nis, $periode);
   $st->execute();
   $st->bind_result($waktu, $pilihan);
   $ada = $st->fetch();
   $st->close();

   if (!$ada) {
      $con->rollback();
      $kembali('gagal', "NIM $nis belum memilih di periode ini, jadi tidak ada yang direset.");
   }
   if ($pilihan === null) {
      $con->rollback();
      $kembali('gagal', "Suara NIM $nis masuk sebelum fitur reset dipasang, jadi tidak bisa ditarik.");
   }

   $idKandidat = buka_pilihan($pilihan, $nis, $periode);

   $st = $con->prepare("SELECT suara FROM t_kandidat WHERE id_kandidat = ? FOR UPDATE");
   $st->bind_param('i', $idKandidat);
   $st->execute();
   $st->bind_result($suara);
   $kandidatAda = $st->fetch();
   $st->close();

   // Kalau kandidatnya sudah dihapus, suaranya ikut hilang dan tidak perlu dikurangi
   if ($kandidatAda) {
      if ($suara < 1) {
         throw new RuntimeException('Total suara kandidat tidak cocok dengan daftar hadir.');
      }
      $st = $con->prepare("UPDATE t_kandidat SET suara = suara - 1 WHERE id_kandidat = ?");
      $st->bind_param('i', $idKandidat);
      $st->execute();
      $st->close();
   }

   $st = $con->prepare("DELETE FROM t_pemilih WHERE nis = ? AND periode = ?");
   $st->bind_param('ss', $nis, $periode);
   $st->execute();
   $st->close();

   $kini  = date('Y-m-d H:i:s');
   $admin = (string)($_SESSION['user'] ?? 'Admin');
   $st = $con->prepare("INSERT INTO t_reset (nis, periode, waktu_memilih, waktu_reset, alasan, id_admin, nama_admin) VALUES (?, ?, ?, ?, ?, ?, ?)");
   $st->bind_param('sssssis', $nis, $periode, $waktu, $kini, $alasan, $_SESSION['id_admin'], $admin);
   $st->execute();
   $st->close();

   $con->commit();
} catch (Throwable $err) {
   $con->rollback();
   error_log('Reset suara gagal: ' . $err->getMessage());
   $kembali('gagal', 'Reset gagal dan tidak ada data yang berubah. ' . ($err instanceof RuntimeException && !$err instanceof mysqli_sql_exception ? $err->getMessage() : ''));
}

$kembali('sukses', "Suara NIM $nis sudah ditarik. Peserta bisa masuk dan memilih lagi.");
