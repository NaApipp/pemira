<?php
define('BASEPATH', dirname(__FILE__));
require('./include/sesi.php');
mulai_sesi();

if (!isset($_SESSION['siswa'])) {
   header('Location: ./index.php');
   exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
   header('Location: ./vote.php');
   exit;
}

$postedToken  = (string)($_POST['csrf_token'] ?? '');
$sessionToken = (string)($_SESSION['csrf_token'] ?? '');

if ($sessionToken === '' || !hash_equals($sessionToken, $postedToken)) {
   header('Location: ./vote.php');
   exit;
}

$candidateId = filter_input(INPUT_POST, 'id_kandidat', FILTER_VALIDATE_INT);
if (!$candidateId) {
   header('Location: ./vote.php');
   exit;
}

require('./include/connection.php');
require('./include/suara.php');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$thn     = date('Y');
$dpn     = date('Y') + 1;
$periode = $thn . '/' . $dpn;
$voterId = $_SESSION['siswa'];

$kini    = date('Y-m-d H:i:s');

// Daftar hadir dan total suara disimpan bersama: berhasil dua-duanya atau batal dua-duanya.
// Kunci unik (nis, periode) menolak kiriman kedua walau datang bersamaan.
try {
   $pilihan = kunci_pilihan($candidateId, $voterId, $periode);
   $con->begin_transaction();

   // Status dicek lagi di sini: pemilih bisa saja dinonaktifkan atau dihapus setelah ia masuk
   $cek = $con->prepare("SELECT 1 FROM t_user WHERE id_user = ? AND pemilih = 'Y' FOR UPDATE");
   $cek->bind_param('s', $voterId);
   $cek->execute();
   $boleh = $cek->fetch();
   $cek->close();
   if (!$boleh) {
      $con->rollback();
      unset($_SESSION['siswa'], $_SESSION['csrf_token']);
      header('Location: ./index.php?ulang=1');
      exit;
   }

   $save = $con->prepare("INSERT INTO t_pemilih (nis, periode, waktu, pilihan) VALUES (?, ?, ?, ?)");
   $save->bind_param('ssss', $voterId, $periode, $kini, $pilihan);
   $save->execute();
   $save->close();

   $update = $con->prepare("UPDATE t_kandidat SET suara = suara + 1 WHERE id_kandidat = ? AND periode = ?");
   $update->bind_param('is', $candidateId, $periode);
   $update->execute();
   if ($update->affected_rows !== 1) {
      throw new RuntimeException('Kandidat tidak ada di periode ini.');
   }
   $update->close();

   $con->commit();
} catch (Throwable $err) {
   $con->rollback();

   if ($err instanceof mysqli_sql_exception && $err->getCode() === 1062) {
      unset($_SESSION['siswa'], $_SESSION['csrf_token']);
      header('Location: ./index.php?ulang=1');
      exit;
   }

   error_log('Simpan suara gagal: ' . $err->getMessage());
   header('Location: ./vote.php?gagal=1');
   exit;
}

$_SESSION['vote_receipt'] = [
   'periode'   => $periode,
   'timestamp' => waktu_indonesia($kini) . ' WIB',
   'kode'      => strtoupper(bin2hex(random_bytes(4))),
];

unset($_SESSION['siswa'], $_SESSION['csrf_token']);
header('Location: ./index.php?page=thanks');
exit;
