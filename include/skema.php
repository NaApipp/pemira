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

   $kolom = [];
   $res = @$con->query(
      "SELECT TABLE_NAME, COLUMN_NAME, DATA_TYPE
       FROM INFORMATION_SCHEMA.COLUMNS
       WHERE TABLE_SCHEMA = DATABASE()
         AND TABLE_NAME IN ('t_user', 't_kandidat', 't_pemilih', 't_reset')"
   );
   if (!$res) {
      return;
   }
   while ($r = $res->fetch_assoc()) {
      $kolom[$r['TABLE_NAME']][$r['COLUMN_NAME']] = strtolower((string)$r['DATA_TYPE']);
   }
   $res->free();

   $semuaSiap = isset(
      $kolom['t_user']['fakultas'],
      $kolom['t_kandidat']['kandidat_for'],
      $kolom['t_pemilih']['pilihan_bem'],
      $kolom['t_pemilih']['pilihan_hima'],
      $kolom['t_pemilih']['waktu_bem'],
      $kolom['t_pemilih']['waktu_hima'],
      $kolom['t_pemilih']['hima_org'],
      $kolom['t_reset']['kandidat_for']
   ) && $kolom['t_pemilih']['pilihan_hima'] !== 'int';

   if ($semuaSiap) {
      return;
   }

   if (isset($kolom['t_kandidat']) && !isset($kolom['t_kandidat']['kandidat_for'])) {
      @$con->query("ALTER TABLE t_kandidat ADD kandidat_for ENUM('bem','himatek','himadf','himasif') NOT NULL DEFAULT 'bem'");
      @$con->query("ALTER TABLE t_kandidat ADD KEY per_org (periode, kandidat_for)");
   }

   if (isset($kolom['t_user']) && !isset($kolom['t_user']['fakultas'])) {
      @$con->query("ALTER TABLE t_user ADD fakultas VARCHAR(200) NOT NULL DEFAULT '' AFTER fullname");
   }

   if (isset($kolom['t_pemilih'])) {
      if (!isset($kolom['t_pemilih']['pilihan_bem'])) {
         if (isset($kolom['t_pemilih']['pilihan'])) {
            @$con->query("ALTER TABLE t_pemilih CHANGE pilihan pilihan_bem VARCHAR(255) CHARACTER SET ascii COLLATE ascii_general_ci NULL");
         } else {
            @$con->query("ALTER TABLE t_pemilih ADD pilihan_bem VARCHAR(255) CHARACTER SET ascii COLLATE ascii_general_ci NULL");
         }
      }
      if (!isset($kolom['t_pemilih']['pilihan_hima'])) {
         @$con->query("ALTER TABLE t_pemilih ADD pilihan_hima VARCHAR(255) CHARACTER SET ascii COLLATE ascii_general_ci NULL");
      } elseif ($kolom['t_pemilih']['pilihan_hima'] === 'int') {
         @$con->query("ALTER TABLE t_pemilih MODIFY pilihan_hima VARCHAR(255) CHARACTER SET ascii COLLATE ascii_general_ci NULL DEFAULT NULL");
         @$con->query("UPDATE t_pemilih SET pilihan_hima = NULL WHERE pilihan_hima = '0' OR pilihan_hima = ''");
      }
      if (!isset($kolom['t_pemilih']['waktu_bem'])) {
         @$con->query("ALTER TABLE t_pemilih ADD waktu_bem DATETIME NULL AFTER waktu");
         @$con->query("UPDATE t_pemilih SET waktu_bem = waktu WHERE pilihan_bem IS NOT NULL AND waktu_bem IS NULL");
      }
      if (!isset($kolom['t_pemilih']['waktu_hima'])) {
         @$con->query("ALTER TABLE t_pemilih ADD waktu_hima DATETIME NULL AFTER waktu_bem");
      }
      if (!isset($kolom['t_pemilih']['hima_org'])) {
         @$con->query("ALTER TABLE t_pemilih ADD hima_org ENUM('himasif','himatek','himadf') NULL AFTER pilihan_hima");
      }
   }

   if (isset($kolom['t_reset']) && !isset($kolom['t_reset']['kandidat_for'])) {
      @$con->query("ALTER TABLE t_reset ADD kandidat_for ENUM('bem','himatek','himadf','himasif') NOT NULL DEFAULT 'bem' AFTER periode");
   }
}
