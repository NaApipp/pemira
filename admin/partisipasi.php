<?php
defined('BASEPATH') or die("No access direct allowed");

require_once __DIR__ . '/../include/masuk.php';

/** Ringkasan partisipasi periode berjalan, total dan per kelas. Tidak memuat perolehan kandidat. */
function ambil_partisipasi(mysqli $con, string $periode): array {
   $total = jumlah_pemilih($con, $periode);

   $st = $con->prepare("SELECT COUNT(*) FROM t_pemilih WHERE periode = ?");
   $st->bind_param('s', $periode);
   $st->execute();
   $st->bind_result($sudah);
   $st->fetch();
   $st->close();

   $kelas = [];
   $st = $con->prepare(
      "SELECT k.id_kelas, k.nama_kelas, COUNT(DISTINCT u.id_user), COUNT(DISTINCT p.nis)
       FROM t_kelas k
       JOIN t_user u ON u.id_kelas = k.id_kelas AND u.pemilih = 'Y'
       LEFT JOIN t_pemilih p ON p.nis = u.id_user AND p.periode = ?
       GROUP BY k.id_kelas, k.nama_kelas
       ORDER BY COUNT(DISTINCT p.nis) / COUNT(DISTINCT u.id_user), k.nama_kelas"
   );
   $st->bind_param('s', $periode);
   $st->execute();
   $st->bind_result($id, $nama, $jml, $hadir);
   while ($st->fetch()) {
      $kelas[] = [
         'id'     => $id,
         'nama'   => $nama,
         'total'  => (int)$jml,
         'sudah'  => (int)$hadir,
         'persen' => (int)round($hadir / $jml * 100),
      ];
   }
   $st->close();

   return [
      'total'  => $total,
      'sudah'  => (int)$sudah,
      'persen' => $total > 0 ? min(100, round($sudah / $total * 100, 1)) : 0,
      'kelas'  => $kelas,
   ];
}
