<?php
/**
 * Pasang login NIM + tanggal lahir dan pembatas percobaan login.
 * Jalankan setelah pasang-reset.php: php database/pasang-tanggal-lahir.php
 * Aman dijalankan berulang. Tabel kode akses yang tidak dipakai lagi dibuang.
 */
if (PHP_SAPI !== 'cli') {
   http_response_code(404);
   exit;
}
define('BASEPATH', __DIR__);
require __DIR__ . '/../include/connection.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

if ($con->query("SHOW COLUMNS FROM t_user LIKE 'tgl_lahir'")->num_rows === 0) {
   $con->query("ALTER TABLE t_user ADD tgl_lahir DATE NULL AFTER jk");
}
$con->query(
   "CREATE TABLE IF NOT EXISTS t_percobaan (
      id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
      kunci CHAR(64) CHARACTER SET ascii NOT NULL,
      waktu DATETIME NOT NULL,
      KEY cari (kunci, waktu),
      KEY lama (waktu)
   ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
);
$con->query("DROP TABLE IF EXISTS t_kode");
echo "Selesai. Isi tanggal lahir di menu Pemilih pada meja panitia.\n";
