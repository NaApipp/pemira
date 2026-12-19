<?php
defined('BASEPATH') or die("No access direct allowed");

require_once __DIR__ . '/../include/organisasi.php';
require_once __DIR__ . '/../include/masuk.php';

/** Ringkasan partisipasi periode berjalan, total (BEM) dan per organisasi. Tidak memuat perolehan kandidat. */
function ambil_partisipasi(mysqli $con, string $periode): array {
   $orgs = org_semua();
   $totalBem = jumlah_pemilih($con, $periode, 'bem');

   $sudahPerOrg = [
      'bem'     => 0,
      'himasif' => 0,
      'himatek' => 0,
      'himadef'  => 0,
   ];

   try {
      $st = @$con->prepare("SELECT COUNT(*) FROM t_pemilih WHERE periode = ? AND pilihan_bem IS NOT NULL");
      if ($st) {
         $st->bind_param('s', $periode);
         $st->execute();
         $st->bind_result($cntB);
         if ($st->fetch()) {
            $sudahPerOrg['bem'] = (int)$cntB;
         }
         $st->close();
      }
   } catch (Throwable $e) {
      // Abaikan jika kolom pilihan_bem belum tersedia
   }

   try {
      $stH = @$con->prepare("SELECT hima_org, COUNT(*) FROM t_pemilih WHERE periode = ? AND pilihan_hima IS NOT NULL AND hima_org IS NOT NULL GROUP BY hima_org");
      if ($stH) {
         $stH->bind_param('s', $periode);
         $stH->execute();
         $stH->bind_result($hOrg, $cntH);
         while ($stH->fetch()) {
            if (isset($sudahPerOrg[$hOrg])) {
               $sudahPerOrg[$hOrg] = (int)$cntH;
            }
         }
         $stH->close();
      }
   } catch (Throwable $e) {
      // Abaikan jika kolom hima_org belum tersedia
   }

   $daftar = [];
   foreach ($orgs as $kode => $info) {
      $jml   = $kode === 'bem' ? $totalBem : jumlah_pemilih($con, $periode, $kode);
      $hadir = $sudahPerOrg[$kode] ?? 0;
      $daftar[] = [
         'id'     => $kode,
         'nama'   => $info['nama'],
         'total'  => $jml,
         'sudah'  => $hadir,
         'persen' => $jml > 0 ? (int)min(100, round($hadir / $jml * 100)) : 0,
      ];
   }

   usort($daftar, function ($a, $b) {
      if ($a['persen'] === $b['persen']) {
         return strcmp($a['nama'], $b['nama']);
      }
      return $a['persen'] <=> $b['persen'];
   });

   $sudahBem = $sudahPerOrg['bem'];
   return [
      'total'  => $totalBem,
      'sudah'  => $sudahBem,
      'persen' => $totalBem > 0 ? min(100, round($sudahBem / $totalBem * 100, 1)) : 0,
      'orgs'   => $daftar,
   ];
}
