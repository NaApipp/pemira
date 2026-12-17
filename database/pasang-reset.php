<?php
/**
 * Pasang fitur waktu mencoblos dan reset per peserta.
 * Jalankan sekali dari terminal: php database/pasang-reset.php
 * Aman dijalankan berulang. Tidak menghapus data.
 */
if (PHP_SAPI !== 'cli') {
   http_response_code(404);
   exit;
}

define('BASEPATH', __DIR__);
require __DIR__ . '/../include/connection.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$ganda = $con->query("SELECT nis, periode, COUNT(*) n FROM t_pemilih GROUP BY nis, periode HAVING n > 1")->fetch_all(MYSQLI_ASSOC);
if ($ganda) {
   echo "Berhenti: ada NIM yang tercatat memilih lebih dari sekali. Periksa dulu data ini:\n";
   foreach ($ganda as $g) {
      echo "- {$g['nis']} periode {$g['periode']}: {$g['n']} kali\n";
   }
   exit(1);
}

$kolom = array_column($con->query("SHOW COLUMNS FROM t_pemilih")->fetch_all(MYSQLI_ASSOC), 'Field');
if (!in_array('waktu', $kolom, true)) {
   $con->query("ALTER TABLE t_pemilih ADD waktu DATETIME NULL");
}
if (!in_array('pilihan', $kolom, true)) {
   $con->query("ALTER TABLE t_pemilih ADD pilihan VARCHAR(255) CHARACTER SET ascii NULL");
}
if ($con->query("SHOW INDEX FROM t_pemilih WHERE Key_name = 'satu_suara'")->num_rows === 0) {
   $con->query("ALTER TABLE t_pemilih ADD UNIQUE KEY satu_suara (nis, periode)");
}

$con->query(
   "CREATE TABLE IF NOT EXISTS t_reset (
      id_reset INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
      nis VARCHAR(25) NOT NULL,
      periode VARCHAR(9) NOT NULL,
      waktu_memilih DATETIME NULL,
      waktu_reset DATETIME NOT NULL,
      alasan VARCHAR(255) NOT NULL,
      id_admin INT NOT NULL,
      nama_admin VARCHAR(50) NOT NULL,
      KEY per_periode (periode, waktu_reset)
   ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
);

$kunci = __DIR__ . '/../include/kunci-suara.php';
if (!is_file($kunci)) {
   file_put_contents($kunci, "<?php\n// Kunci enkripsi pilihan. Jangan dibagikan, dan jangan diganti selama pemilihan:\n// tanpa kunci ini suara yang sudah masuk tidak bisa di-reset.\ndefined('BASEPATH') or die('No access direct allowed');\nreturn '" . bin2hex(random_bytes(32)) . "';\n", LOCK_EX);
   echo "Kunci enkripsi dibuat di include/kunci-suara.php\n";
}

echo "Selesai. Waktu mencoblos dan reset per peserta siap dipakai.\n";
