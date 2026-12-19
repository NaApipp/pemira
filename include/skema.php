<?php
defined('BASEPATH') or die("No access direct allowed");

/**
 * Memastikan kolom multi-organisasi sudah terpasang di database aktif,
 * sehingga tidak error jika database masih memakai dump lama.
 */
function pastikan_skema_multi_org(mysqli $con): void {
   static $sudah = false;
   if ($sudah) {
      return;
   }
   $sudah = true;

   $ambilKolom = static function (mysqli $con, string $tabel): array {
      $hasil = [];
      try {
         $res = @$con->query("SHOW COLUMNS FROM `$tabel`");
         if ($res instanceof mysqli_result) {
            while ($r = $res->fetch_assoc()) {
               $hasil[$r['Field']] = strtolower((string)$r['Type']);
            }
            $res->free();
         }
      } catch (Throwable $e) {
         return [];
      }
      return $hasil;
   };

   $kolKandidat = $ambilKolom($con, 't_kandidat');
   if ($kolKandidat && !isset($kolKandidat['kandidat_for'])) {
      try {
         @$con->query("ALTER TABLE t_kandidat ADD kandidat_for ENUM('bem','himatek','himadef','himasif') NOT NULL DEFAULT 'bem'");
      } catch (Throwable $e) {}
      try {
         $idx = @$con->query("SHOW INDEX FROM t_kandidat WHERE Key_name = 'per_org'");
         if ($idx instanceof mysqli_result && $idx->num_rows === 0) {
            @$con->query("ALTER TABLE t_kandidat ADD KEY per_org (periode, kandidat_for)");
         }
      } catch (Throwable $e) {}
   }

   $kolUser = $ambilKolom($con, 't_user');
   if ($kolUser && !isset($kolUser['fakultas'])) {
      try {
         @$con->query("ALTER TABLE t_user ADD fakultas VARCHAR(200) NOT NULL DEFAULT '' AFTER fullname");
      } catch (Throwable $e) {}
   }

   $kolPemilih = $ambilKolom($con, 't_pemilih');
   if ($kolPemilih) {
      if (!isset($kolPemilih['pilihan_bem'])) {
         try {
            if (isset($kolPemilih['pilihan'])) {
               @$con->query("ALTER TABLE t_pemilih CHANGE pilihan pilihan_bem VARCHAR(255) CHARACTER SET ascii COLLATE ascii_general_ci NULL");
            } else {
               @$con->query("ALTER TABLE t_pemilih ADD pilihan_bem VARCHAR(255) CHARACTER SET ascii COLLATE ascii_general_ci NULL");
            }
         } catch (Throwable $e) {}
      }

      if (!isset($kolPemilih['pilihan_hima'])) {
         try {
            @$con->query("ALTER TABLE t_pemilih ADD pilihan_hima VARCHAR(255) CHARACTER SET ascii COLLATE ascii_general_ci NULL");
         } catch (Throwable $e) {}
      } elseif (strpos($kolPemilih['pilihan_hima'], 'int') !== false) {
         try {
            @$con->query("ALTER TABLE t_pemilih MODIFY pilihan_hima VARCHAR(255) CHARACTER SET ascii COLLATE ascii_general_ci NULL DEFAULT NULL");
            @$con->query("UPDATE t_pemilih SET pilihan_hima = NULL WHERE pilihan_hima = '0' OR pilihan_hima = ''");
         } catch (Throwable $e) {}
      }

      if (!isset($kolPemilih['waktu_bem'])) {
         try {
            @$con->query("ALTER TABLE t_pemilih ADD waktu_bem DATETIME NULL AFTER waktu");
            @$con->query("UPDATE t_pemilih SET waktu_bem = waktu WHERE pilihan_bem IS NOT NULL AND waktu_bem IS NULL");
         } catch (Throwable $e) {}
      }

      if (!isset($kolPemilih['waktu_hima'])) {
         try {
            @$con->query("ALTER TABLE t_pemilih ADD waktu_hima DATETIME NULL AFTER waktu_bem");
         } catch (Throwable $e) {}
      }

      if (!isset($kolPemilih['hima_org'])) {
         try {
            @$con->query("ALTER TABLE t_pemilih ADD hima_org ENUM('himasif','himatek','himadef') NULL AFTER pilihan_hima");
         } catch (Throwable $e) {}
      }
   }

   $kolReset = $ambilKolom($con, 't_reset');
   if ($kolReset && !isset($kolReset['kandidat_for'])) {
      try {
         @$con->query("ALTER TABLE t_reset ADD kandidat_for ENUM('bem','himatek','himadef','himasif') NOT NULL DEFAULT 'bem' AFTER periode");
      } catch (Throwable $e) {}
   }
}
