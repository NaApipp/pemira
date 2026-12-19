<?php
/**
 * Migrasi database untuk mendukung 4 organisasi sekaligus (BEM, HIMASIF, HIMATEK, himadef).
 * Jalankan sekali dari terminal: php database/pasang-multi-org.php
 * Aman dijalankan berulang (idempoten). Tidak menghapus data.
 */
if (PHP_SAPI !== 'cli') {
   http_response_code(404);
   exit;
}

define('BASEPATH', __DIR__);
require __DIR__ . '/../include/connection.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// 1. t_kandidat: pastikan kolom kandidat_for & index per_org ada
$kolKandidat = array_column($con->query("SHOW COLUMNS FROM t_kandidat")->fetch_all(MYSQLI_ASSOC), 'Field');
if (!in_array('kandidat_for', $kolKandidat, true)) {
   $con->query("ALTER TABLE t_kandidat ADD kandidat_for ENUM('bem','himatek','himadef','himasif') NOT NULL DEFAULT 'bem'");
}
if ($con->query("SHOW INDEX FROM t_kandidat WHERE Key_name = 'per_org'")->num_rows === 0) {
   $con->query("ALTER TABLE t_kandidat ADD KEY per_org (periode, kandidat_for)");
}

// 2. t_user: pastikan kolom fakultas ada
$kolUser = array_column($con->query("SHOW COLUMNS FROM t_user")->fetch_all(MYSQLI_ASSOC), 'Field');
if (!in_array('fakultas', $kolUser, true)) {
   $con->query("ALTER TABLE t_user ADD fakultas VARCHAR(200) NOT NULL DEFAULT '' AFTER fullname");
}

// 3. t_pemilih: dukung pilihan_bem & pilihan_hima terenkripsi (NULL = belum memilih) + waktu per area + hima_org
$kolPemilih = [];
foreach ($con->query("SHOW COLUMNS FROM t_pemilih")->fetch_all(MYSQLI_ASSOC) as $c) {
   $kolPemilih[$c['Field']] = $c;
}

if (!isset($kolPemilih['pilihan_bem'])) {
   if (isset($kolPemilih['pilihan'])) {
      $con->query("ALTER TABLE t_pemilih CHANGE pilihan pilihan_bem VARCHAR(255) CHARACTER SET ascii COLLATE ascii_general_ci NULL");
   } else {
      $con->query("ALTER TABLE t_pemilih ADD pilihan_bem VARCHAR(255) CHARACTER SET ascii COLLATE ascii_general_ci NULL");
   }
}

if (!isset($kolPemilih['pilihan_hima'])) {
   $con->query("ALTER TABLE t_pemilih ADD pilihan_hima VARCHAR(255) CHARACTER SET ascii COLLATE ascii_general_ci NULL");
} else {
   // Jika sebelumnya INT NOT NULL default 0 (dari dump lama), ubah jadi VARCHAR(255) NULL dan nolkan '0'/'' menjadi NULL
   if (stripos((string)$kolPemilih['pilihan_hima']['Type'], 'int') !== false) {
      $con->query("ALTER TABLE t_pemilih MODIFY pilihan_hima VARCHAR(255) CHARACTER SET ascii COLLATE ascii_general_ci NULL DEFAULT NULL");
      $con->query("UPDATE t_pemilih SET pilihan_hima = NULL WHERE pilihan_hima = '0' OR pilihan_hima = ''");
   }
}

if (!isset($kolPemilih['waktu_bem'])) {
   $con->query("ALTER TABLE t_pemilih ADD waktu_bem DATETIME NULL AFTER waktu");
   $con->query("UPDATE t_pemilih SET waktu_bem = waktu WHERE pilihan_bem IS NOT NULL AND waktu_bem IS NULL");
}
if (!isset($kolPemilih['waktu_hima'])) {
   $con->query("ALTER TABLE t_pemilih ADD waktu_hima DATETIME NULL AFTER waktu_bem");
}
if (!isset($kolPemilih['hima_org'])) {
   $con->query("ALTER TABLE t_pemilih ADD hima_org ENUM('himasif','himatek','himadef') NULL AFTER pilihan_hima");
}
if ($con->query("SHOW INDEX FROM t_pemilih WHERE Key_name = 'satu_suara'")->num_rows === 0) {
   $con->query("ALTER TABLE t_pemilih ADD UNIQUE KEY satu_suara (nis, periode)");
}

// 4. t_reset: tambahkan kolom kandidat_for
$kolReset = array_column($con->query("SHOW COLUMNS FROM t_reset")->fetch_all(MYSQLI_ASSOC), 'Field');
if (!in_array('kandidat_for', $kolReset, true)) {
   $con->query("ALTER TABLE t_reset ADD kandidat_for ENUM('bem','himatek','himadef','himasif') NOT NULL DEFAULT 'bem' AFTER periode");
}

echo "Selesai. Database siap untuk 4 organisasi (BEM, HIMASIF, HIMATEK, himadef).\n";
