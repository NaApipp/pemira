<?php
define('BASEPATH', dirname(__FILE__));
require('./include/sesi.php');
require('./include/tampilan.php');
mulai_sesi();

if (isset($_SESSION['siswa'])) {
   header('Location: ./vote.php');
   exit;
}

$thn     = date('Y');
$dpn     = date('Y') + 1;
$periode = $thn . '/' . $dpn;
$alert   = null;
$lastNis = '';

if (isset($_GET['ulang'])) {
   $alert = [
      'title'   => 'Masuk sekali lagi',
      'message' => 'Suaramu yang barusan tidak terkirim. Masuk lagi untuk melihat statusmu.'
   ];
}

if (isset($_POST['submit'])) {
   require('include/connection.php');
   require_once('include/masuk.php');

   $nis     = trim((string)($_POST['nis'] ?? ''));
   $lahir   = trim((string)($_POST['lahir'] ?? ''));
   $tgl     = baca_tanggal($lahir);
   $lastNis = mb_substr($nis, 0, 25);

   if ($nis === '' || $lahir === '') {
      $alert = [
         'title'   => 'Isi NIM dan tanggal lahir',
         'message' => 'Dua-duanya dipakai untuk memastikan ini benar kamu.'
      ];
   } elseif ($tgl === null) {
      $alert = [
         'title'   => 'Tanggal lahir belum pas',
         'message' => 'Tulis hari, bulan, tahun. Contoh: 31-12-2003.'
      ];
   } else {
      $sql = $con->prepare(
         "SELECT u.id_user, u.tgl_lahir, p.nis IS NOT NULL
          FROM t_user u
          LEFT JOIN t_pemilih p ON p.nis = u.id_user AND p.periode = ?
          WHERE u.id_user = ? AND u.pemilih = 'Y'"
      );
      $sql->bind_param('ss', $periode, $nis);
      $sql->execute();
      $sql->bind_result($id, $tglBenar, $sudah);
      $ada = $sql->fetch();
      $sql->close();

      // Tanggal lahir mudah ditebak, jadi satu NIM hanya boleh salah beberapa kali sehari.
      // Batas per IP lebih longgar karena satu WiFi kampus bisa terbaca satu IP.
      $kunci  = kunci_pemilih($ada ? $id : mb_strtolower($nis));
      $aturan = [
         $kunci                                          => [BATAS_SALAH, 86400],
         'pemilih-ip|' . ($_SERVER['REMOTE_ADDR'] ?? '') => [60, 600],
      ];
      // Percobaan untuk NIM yang sama diantrekan, supaya batasnya tidak bisa dilewati dengan kiriman serentak
      $antre = $con->prepare("SELECT GET_LOCK(?, 5)");
      $nama  = substr(hash('sha256', $kunci), 0, 60);
      $antre->bind_param('s', $nama);
      $antre->execute();
      $antre->bind_result($giliran);
      $antre->fetch();
      $antre->close();

      if (!$giliran || terlalu_sering($con, $aturan)) {
         $alert = [
            'title'   => 'Terlalu banyak percobaan',
            'message' => 'Demi keamanan, NIM ini dikunci sementara. Datangi meja panitia DPM dengan KTM untuk membukanya.'
         ];
      } elseif (!$ada || $tglBenar === null || !hash_equals($tglBenar, $tgl)) {
         // Pesan sengaja sama, supaya orang lain tidak bisa mengecek NIM mana yang terdaftar
         catat_gagal($con, $aturan);
         $alert = [
            'title'   => 'NIM atau tanggal lahir tidak cocok',
            'message' => 'Cek lagi, karena NIM dikunci setelah ' . BATAS_SALAH . ' kali salah. Kalau sudah benar tapi tetap ditolak, datangi meja panitia DPM.'
         ];
      } elseif ($sudah) {
         $alert = [
            'title'   => 'Kamu sudah memilih',
            'message' => 'Suaramu sudah masuk untuk periode ' . $periode . '. Merasa belum memilih? Segera lapor ke panitia.'
         ];
      } else {
         lupakan_gagal($con, $kunci);
         session_regenerate_id(true);
         $_SESSION['siswa']      = $id;
         $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

         header('Location: ./vote.php');
         exit;
      }
   }
}

$stats = [
   'kandidat'    => 0,
   'pemilih'     => 0,
   'suara_masuk' => 0,
   'partisipasi' => 0,
];

try {
   if (!isset($con)) {
      @include('include/connection.php');
   }
   if (isset($con) && $con instanceof mysqli && !$con->connect_error) {
      $stmtK = $con->prepare("SELECT COUNT(*) FROM t_kandidat WHERE periode = ?");
      if ($stmtK) {
         $stmtK->bind_param('s', $periode);
         $stmtK->execute();
         $stmtK->bind_result($cntK);
         $stmtK->fetch();
         $stats['kandidat'] = (int)$cntK;
         $stmtK->close();
      }

      require_once('include/masuk.php');
      $stats['pemilih'] = jumlah_pemilih($con, $periode);

      $stmtP = $con->prepare("SELECT COUNT(*) FROM t_pemilih WHERE periode = ?");
      if ($stmtP) {
         $stmtP->bind_param('s', $periode);
         $stmtP->execute();
         $stmtP->bind_result($cntP);
         $stmtP->fetch();
         $stats['suara_masuk'] = (int)$cntP;
         $stmtP->close();
      }

      if ($stats['pemilih'] > 0) {
         $stats['partisipasi'] = min(100, round(($stats['suara_masuk'] / $stats['pemilih']) * 100));
      }
   }
} catch (Throwable $e) {
   // Graceful fallback to 0 stats if DB is unavailable
}

$page = $_GET['page'] ?? 'form';

$adaBukti = $page === 'thanks';
tampil_kepala($adaBukti ? 'Suara tercatat, Pemira Polifurneka' : 'Pemira Polifurneka, pemilihan raya mahasiswa');
?>
<body>
   <?php
   tampil_header('./', 'Periode ' . $periode, '<a href="./admin/" class="btn btn--garis btn--kecil">Masuk panitia</a>');
   if ($adaBukti) {
      include('./thanks.php');
   } else {
      include('./form.php');
   }
   tampil_kaki();
