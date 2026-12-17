<?php
define('BASEPATH', dirname(__FILE__));
require('./include/sesi.php');
require('./include/organisasi.php');
mulai_sesi();

$org = strtolower(trim((string)($_GET['org'] ?? '')));
if (!org_valid($org)) {
   header('Location: ' . app_base_path() . '/');
   exit;
}

if (!isset($_SESSION['pemilih'][$org]['nim'])) {
   header('Location: ' . org_url($org));
   exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
   header('Location: ' . org_url($org, 'vote'));
   exit;
}

$postedToken  = (string)($_POST['csrf_token'] ?? '');
$sessionToken = (string)($_SESSION['pemilih'][$org]['csrf'] ?? '');

if ($sessionToken === '' || !hash_equals($sessionToken, $postedToken)) {
   header('Location: ' . org_url($org, 'vote'));
   exit;
}

$candidateId = filter_input(INPUT_POST, 'id_kandidat', FILTER_VALIDATE_INT);
if (!$candidateId) {
   header('Location: ' . org_url($org, 'vote'));
   exit;
}

require('./include/connection.php');
require('./include/suara.php');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$orgInfo = org_info($org);
$periode = periode_aktif();
$voterId = $_SESSION['pemilih'][$org]['nim'];
$kini    = date('Y-m-d H:i:s');
$slot    = $org === 'bem' ? 'bem' : 'hima';
$otherOrg = null;

// Daftar hadir (per slot BEM/HIMA) dan total suara disimpan dalam satu transaksi atomik.
try {
   $pilihan = kunci_pilihan($candidateId, $voterId, $periode, $slot);
   $con->begin_transaction();

   // Kunci baris pemilih dan cek ulang status aktif serta hak pilih organisasi
   $cek = $con->prepare("SELECT fakultas, pemilih FROM t_user WHERE id_user = ? FOR UPDATE");
   $cek->bind_param('s', $voterId);
   $cek->execute();
   $cek->bind_result($fakultasDb, $statusPemilih);
   $userAda = $cek->fetch();
   $cek->close();

   if (!$userAda || $statusPemilih !== 'Y' || !user_boleh_org($fakultasDb, $org)) {
      $con->rollback();
      unset($_SESSION['pemilih'][$org]);
      header('Location: ' . org_url($org) . '?ulang=1');
      exit;
   }

   $cekP = $con->prepare("SELECT pilihan_bem, pilihan_hima FROM t_pemilih WHERE nis = ? AND periode = ? FOR UPDATE");
   $cekP->bind_param('ss', $voterId, $periode);
   $cekP->execute();
   $cekP->bind_result($pilBem, $pilHima);
   $adaBaris = $cekP->fetch();
   $cekP->close();

   if ($adaBaris) {
      if ($org === 'bem') {
         if ($pilBem !== null) {
            $con->rollback();
            unset($_SESSION['pemilih'][$org]);
            header('Location: ' . org_url($org) . '?ulang=1');
            exit;
         }
         $updP = $con->prepare("UPDATE t_pemilih SET waktu = ?, waktu_bem = ?, pilihan_bem = ? WHERE nis = ? AND periode = ? AND pilihan_bem IS NULL");
         $updP->bind_param('sssss', $kini, $kini, $pilihan, $voterId, $periode);
         $updP->execute();
         if ($updP->affected_rows !== 1) {
            throw new RuntimeException('Gagal memperbarui status pilih BEM.');
         }
         $updP->close();

         if ($pilHima === null) {
            $otherOrg = petakan_fakultas_ke_hima($fakultasDb);
         }
      } else {
         if ($pilHima !== null) {
            $con->rollback();
            unset($_SESSION['pemilih'][$org]);
            header('Location: ' . org_url($org) . '?ulang=1');
            exit;
         }
         $updP = $con->prepare("UPDATE t_pemilih SET waktu = ?, waktu_hima = ?, pilihan_hima = ?, hima_org = ? WHERE nis = ? AND periode = ? AND pilihan_hima IS NULL");
         $updP->bind_param('ssssss', $kini, $kini, $pilihan, $org, $voterId, $periode);
         $updP->execute();
         if ($updP->affected_rows !== 1) {
            throw new RuntimeException('Gagal memperbarui status pilih HIMA.');
         }
         $updP->close();

         if ($pilBem === null) {
            $otherOrg = 'bem';
         }
      }
   } else {
      if ($org === 'bem') {
         $insP = $con->prepare("INSERT INTO t_pemilih (nis, periode, waktu, waktu_bem, pilihan_bem) VALUES (?, ?, ?, ?, ?)");
         $insP->bind_param('sssss', $voterId, $periode, $kini, $kini, $pilihan);
         $insP->execute();
         $insP->close();
         $otherOrg = petakan_fakultas_ke_hima($fakultasDb);
      } else {
         $insP = $con->prepare("INSERT INTO t_pemilih (nis, periode, waktu, waktu_hima, pilihan_hima, hima_org) VALUES (?, ?, ?, ?, ?, ?)");
         $insP->bind_param('ssssss', $voterId, $periode, $kini, $kini, $pilihan, $org);
         $insP->execute();
         $insP->close();
         $otherOrg = 'bem';
      }
   }

   // Pastikan kandidat benar-benar milik organisasi dan periode ini
   $update = $con->prepare("UPDATE t_kandidat SET suara = suara + 1 WHERE id_kandidat = ? AND periode = ? AND kandidat_for = ?");
   $update->bind_param('iss', $candidateId, $periode, $org);
   $update->execute();
   if ($update->affected_rows !== 1) {
      throw new RuntimeException('Kandidat tidak sesuai dengan organisasi atau periode ini.');
   }
   $update->close();

   $con->commit();
} catch (Throwable $err) {
   $con->rollback();

   if ($err instanceof mysqli_sql_exception && $err->getCode() === 1062) {
      unset($_SESSION['pemilih'][$org]);
      header('Location: ' . org_url($org) . '?ulang=1');
      exit;
   }

   error_log('Simpan suara gagal: ' . $err->getMessage());
   header('Location: ' . org_url($org, 'vote?gagal=1'));
   exit;
}

$_SESSION['vote_receipt'][$org] = [
   'org'       => $org,
   'org_nama'  => $orgInfo['nama'],
   'periode'   => $periode,
   'timestamp' => waktu_indonesia($kini) . ' WIB',
   'kode'      => strtoupper(bin2hex(random_bytes(4))),
   'other_org' => $otherOrg,
];

unset($_SESSION['pemilih'][$org]);
header('Location: ' . org_url($org, 'thanks'));
exit;
