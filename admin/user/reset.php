<?php
// Menarik satu suara (BEM atau HIMA) supaya peserta bisa memilih lagi di organisasi tersebut.
define('BASEPATH', __DIR__);
require __DIR__ . '/../../include/sesi.php';
require __DIR__ . '/../../include/organisasi.php';
mulai_sesi();
jaga_aksi_admin('../dashboard.php?page=user');

$kembali = function (string $jenis, string $pesan) {
   pesan($jenis, $pesan);
   $q = http_build_query(array_filter([
      'page' => 'user',
      'q'    => (string)($_POST['q'] ?? ''),
      'hima' => (string)($_POST['filter_hima'] ?? ''),
      'hlm'  => (int)($_POST['hlm'] ?? 1),
   ]));
   header('Location: ../dashboard.php?' . $q);
   exit;
};

$nis    = trim((string)($_POST['nis'] ?? ''));
$area   = strtolower(trim((string)($_POST['area'] ?? 'bem')));
$alasan = trim((string)($_POST['alasan'] ?? ''));

if (!in_array($area, ['bem', 'hima'], true)) {
   $kembali('gagal', 'Area reset tidak valid.');
}
if ($nis === '' || $alasan === '' || mb_strlen($alasan) > 255) {
   $kembali('gagal', 'Alasan reset wajib diisi, paling panjang 255 karakter.');
}

require __DIR__ . '/../../include/connection.php';
require __DIR__ . '/../../include/suara.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$periode = periode_aktif();

try {
   $con->begin_transaction();

   // Baris dikunci supaya dua admin tidak menarik suara yang sama dua kali
   $st = $con->prepare("SELECT waktu, waktu_bem, waktu_hima, pilihan_bem, pilihan_hima, hima_org FROM t_pemilih WHERE nis = ? AND periode = ? FOR UPDATE");
   $st->bind_param('ss', $nis, $periode);
   $st->execute();
   $st->bind_result($waktu, $waktuBem, $waktuHima, $pilihanBem, $pilihanHima, $himaOrg);
   $ada = $st->fetch();
   $st->close();

   if (!$ada) {
      $con->rollback();
      $kembali('gagal', "NIM $nis belum memilih di periode ini, jadi tidak ada yang direset.");
   }

   $pilihan    = $area === 'bem' ? $pilihanBem : $pilihanHima;
   $waktuPilih = $area === 'bem' ? ($waktuBem ?: $waktu) : ($waktuHima ?: $waktu);
   $orgTercatat = $area === 'bem' ? 'bem' : ($himaOrg ?: 'himatek');

   if ($pilihan === null || $pilihan === '') {
      $con->rollback();
      $labelArea = $area === 'bem' ? 'BEM' : 'HIMA';
      $kembali('gagal', "NIM $nis belum memiliki suara $labelArea pada periode ini.");
   }

   $idKandidat = buka_pilihan($pilihan, $nis, $periode, $area);

   $st = $con->prepare("SELECT suara, kandidat_for FROM t_kandidat WHERE id_kandidat = ? FOR UPDATE");
   $st->bind_param('i', $idKandidat);
   $st->execute();
   $st->bind_result($suara, $kandidatFor);
   $kandidatAda = $st->fetch();
   $st->close();

   if ($kandidatAda) {
      $orgTercatat = $kandidatFor ?: $orgTercatat;
      if ($suara < 1) {
         throw new RuntimeException('Total suara kandidat tidak cocok dengan daftar hadir.');
      }
      $st = $con->prepare("UPDATE t_kandidat SET suara = suara - 1 WHERE id_kandidat = ?");
      $st->bind_param('i', $idKandidat);
      $st->execute();
      $st->close();
   }

   if ($area === 'bem') {
      if ($pilihanHima === null) {
         $st = $con->prepare("DELETE FROM t_pemilih WHERE nis = ? AND periode = ?");
         $st->bind_param('ss', $nis, $periode);
         $st->execute();
         $st->close();
      } else {
         $st = $con->prepare("UPDATE t_pemilih SET pilihan_bem = NULL, waktu_bem = NULL WHERE nis = ? AND periode = ?");
         $st->bind_param('ss', $nis, $periode);
         $st->execute();
         $st->close();
      }
   } else {
      if ($pilihanBem === null) {
         $st = $con->prepare("DELETE FROM t_pemilih WHERE nis = ? AND periode = ?");
         $st->bind_param('ss', $nis, $periode);
         $st->execute();
         $st->close();
      } else {
         $st = $con->prepare("UPDATE t_pemilih SET pilihan_hima = NULL, waktu_hima = NULL, hima_org = NULL WHERE nis = ? AND periode = ?");
         $st->bind_param('ss', $nis, $periode);
         $st->execute();
         $st->close();
      }
   }

   $kini  = date('Y-m-d H:i:s');
   $admin = (string)($_SESSION['user'] ?? 'Admin');
   $st = $con->prepare("INSERT INTO t_reset (nis, periode, kandidat_for, waktu_memilih, waktu_reset, alasan, id_admin, nama_admin) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
   $st->bind_param('ssssssis', $nis, $periode, $orgTercatat, $waktuPilih, $kini, $alasan, $_SESSION['id_admin'], $admin);
   $st->execute();
   $st->close();

   $con->commit();
} catch (Throwable $err) {
   $con->rollback();
   error_log('Reset suara gagal: ' . $err->getMessage());
   $kembali('gagal', 'Reset gagal dan tidak ada data yang berubah. ' . ($err instanceof RuntimeException && !$err instanceof mysqli_sql_exception ? $err->getMessage() : ''));
}

$orgNama = org_info($orgTercatat)['nama'] ?? strtoupper($orgTercatat);
$kembali('sukses', "Suara $orgNama dari NIM $nis sudah ditarik. Peserta bisa masuk dan memilih lagi di $orgNama.");
