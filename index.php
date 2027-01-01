<!-- <!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex">
  <title>Akses Pemira Ditutup</title>
  <style>
    :root { color-scheme: light dark; --bg: #fff; --text: #111827; --muted: #6b7280; --line: #e5e7eb; }
    @media (prefers-color-scheme: dark) {
      :root { --bg: #0f1115; --text: #f3f4f6; --muted: #9ca3af; --line: #272b33; }
    }
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      min-height: 100vh;
      min-height: 100dvh;
      display: flex;
      flex-direction: column;
      background: var(--bg);
      color: var(--text);
      font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
      line-height: 1.6;
      text-align: center;
    }
    header, footer { padding: 20px 24px; }
    header { border-bottom: 1px solid var(--line); font-weight: 600; }
    footer { border-top: 1px solid var(--line); color: var(--muted); font-size: .875rem; }
    main { flex: 1; display: flex; flex-direction: column; justify-content: center; align-items: center; padding: 48px 24px; }
    svg { width: 40px; height: 40px; margin-bottom: 20px; color: var(--muted); }
    h1 { font-size: 1.5rem; font-weight: 600; margin-bottom: 8px; }
    p { color: var(--muted); }
  </style>
</head>
<body>
  <header>Pemilihan Raya Mahasiswa</header>
  <main>
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
    <h1>Akses Pemira sedang ditutup</h1>
    <p>Silakan menunggu informasi resmi dari panitia mengenai jadwal pemilihan.</p>
  </main>
  <footer>BEM, HIMASIF, HIMADF, dan HIMATEK</footer>
</body>
</html> -->

<?php
define('BASEPATH', dirname(__FILE__));
require('./include/sesi.php');
require('./include/tampilan.php');
mulai_sesi();

$periode = periode_aktif();
$base    = app_base_path();
$org     = strtolower(trim((string)($_GET['org'] ?? '')));

if ($org === '') {
   tampil_kepala('Pemira Polifurneka, pemilihan raya mahasiswa');
   echo '<body>';
   tampil_header($base . '/', 'Periode ' . $periode, '<a href="' . e($base) . '/admin/" class="btn btn--garis btn--kecil">Masuk panitia</a>');
   include('./portal.php');
   tampil_kaki();
   exit;
}

if (!org_valid($org)) {
   http_response_code(404);
   header('Location: ' . $base . '/');
   exit;
}

$orgInfo = org_info($org);
$page    = $_GET['page'] ?? 'form';

if ($_SERVER['REQUEST_METHOD'] === 'GET' && $page !== 'thanks') {
   unset($_SESSION['pemilih'][$org]);
}

$alert   = null;
$lastNis = '';

if (isset($_GET['ulang'])) {
   $alert = [
      'title'   => 'Masuk sekali lagi',
      'message' => 'Suaramu yang barusan tidak terkirim. Masuk lagi untuk melihat statusmu.'
   ];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['nis'])) {
   require('./include/connection.php');
   require_once('./include/masuk.php');

   $nis     = trim((string)($_POST['nis'] ?? ''));
   $lastNis = mb_substr($nis, 0, 25);

   if ($nis === '') {
      $alert = [
         'title'   => 'Isi NIM terlebih dahulu',
         'message' => 'Masukkan NIM sesuai KTM untuk masuk ke bilik suara ' . $orgInfo['nama'] . '.'
      ];
   } else {
      $aturan = [
         'pemilih-ip|' . ($_SERVER['REMOTE_ADDR'] ?? '') => [30, 600],
      ];

      if (terlalu_sering($con, $aturan)) {
         $alert = [
            'title'   => 'Terlalu banyak percobaan',
            'message' => 'Tunggu beberapa menit lalu coba lagi, atau hubungi meja panitia DPM.'
         ];
      } else {
         $sql = $con->prepare(
            "SELECT u.id_user, u.fullname, u.fakultas, u.pemilih,
                    p.pilihan_bem IS NOT NULL, p.pilihan_hima IS NOT NULL, p.hima_org
             FROM t_user u
             LEFT JOIN t_pemilih p ON p.nis = u.id_user AND p.periode = ?
             WHERE u.id_user = ?
             LIMIT 1"
         );
         $sql->bind_param('ss', $periode, $nis);
         $sql->execute();
         $sql->bind_result($id, $fullname, $fakultas, $statusPemilih, $sudahBem, $sudahHima, $himaTercatat);
         $ada = $sql->fetch();
         $sql->close();

         if (!$ada || $statusPemilih !== 'Y') {
            catat_gagal($con, $aturan);
            $alert = [
               'title'   => 'NIM tidak terdaftar',
               'message' => 'NIM ini tidak terdaftar sebagai pemilih aktif pada periode ' . $periode . '. Datangi meja panitia DPM jika ada kendala.'
            ];
         } elseif (!user_boleh_org($fakultas, $org)) {
            catat_gagal($con, $aturan);
            $himaMilik = petakan_fakultas_ke_hima($fakultas);
            $catatan   = $himaMilik ? ' NIM ini terdaftar untuk memilih di BEM dan ' . org_info($himaMilik)['nama'] . '.' : '';
            $alert = [
               'title'   => 'Kamu tidak terdaftar sebagai pemilih di area ini',
               'message' => 'Area ini khusus untuk ' . $orgInfo['nama'] . '.' . $catatan
            ];
         } else {
            $sudahAreaIni = ($org === 'bem') ? ((int)$sudahBem > 0) : ((int)$sudahHima > 0);
            if ($sudahAreaIni) {
               $pesanTambahan = '';
               if ($org === 'bem' && (int)$sudahHima === 0) {
                  $himaMilik = petakan_fakultas_ke_hima($fakultas);
                  if ($himaMilik !== null) {
                     $pesanTambahan = ' Kamu masih memiliki hak pilih di ' . org_info($himaMilik)['nama'] . '.';
                  }
               } elseif ($org !== 'bem' && (int)$sudahBem === 0) {
                  $pesanTambahan = ' Kamu masih memiliki hak pilih di BEM.';
               }
               $alert = [
                  'title'   => 'Kamu sudah memilih di area ini',
                  'message' => 'Suaramu untuk ' . $orgInfo['nama'] . ' pada periode ' . $periode . ' sudah masuk.' . $pesanTambahan . ' Merasa belum memilih? Segera lapor ke panitia.'
               ];
            } else {
               session_regenerate_id(true);
               $_SESSION['pemilih'][$org] = [
                  'nim'      => $id,
                  'nama'     => $fullname,
                  'fakultas' => $fakultas,
                  'csrf'     => bin2hex(random_bytes(32)),
               ];

               header('Location: ' . org_url($org, 'vote'));
               exit;
            }
         }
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
      @include('./include/connection.php');
   }
   if (isset($con) && $con instanceof mysqli && !$con->connect_error) {
      $stmtK = $con->prepare("SELECT COUNT(*) FROM t_kandidat WHERE periode = ? AND kandidat_for = ?");
      if ($stmtK) {
         $stmtK->bind_param('ss', $periode, $org);
         $stmtK->execute();
         $stmtK->bind_result($cntK);
         $stmtK->fetch();
         $stats['kandidat'] = (int)$cntK;
         $stmtK->close();
      }

      require_once('./include/masuk.php');
      $stats['pemilih'] = jumlah_pemilih($con, $periode, $org);

      if ($org === 'bem') {
         $stmtP = $con->prepare("SELECT COUNT(*) FROM t_pemilih WHERE periode = ? AND pilihan_bem IS NOT NULL");
         if ($stmtP) {
            $stmtP->bind_param('s', $periode);
            $stmtP->execute();
            $stmtP->bind_result($cntP);
            $stmtP->fetch();
            $stats['suara_masuk'] = (int)$cntP;
            $stmtP->close();
         }
      } else {
         $stmtP = $con->prepare("SELECT COUNT(*) FROM t_pemilih WHERE periode = ? AND pilihan_hima IS NOT NULL AND hima_org = ?");
         if ($stmtP) {
            $stmtP->bind_param('ss', $periode, $org);
            $stmtP->execute();
            $stmtP->bind_result($cntP);
            $stmtP->fetch();
            $stats['suara_masuk'] = (int)$cntP;
            $stmtP->close();
         }
      }

      if ($stats['pemilih'] > 0) {
         $stats['partisipasi'] = min(100, round(($stats['suara_masuk'] / $stats['pemilih']) * 100));
      }
   }
} catch (Throwable $e) {
}

$adaBukti = $page === 'thanks';
tampil_kepala($adaBukti
   ? 'Suara ' . $orgInfo['nama'] . ' tercatat, Pemira Polifurneka'
   : 'Pemira ' . $orgInfo['nama'] . ', Polifurneka');
?>
<body>
   <?php
   $aksiHeader = '<a href="' . e($base) . '/admin/" class="btn btn--garis btn--kecil">Panitia</a>';
   tampil_header(
      org_url($org), $orgInfo['nama'] . ' — Periode ' . $periode, $aksiHeader);
   if ($adaBukti) {
      include('./thanks.php');
   } else {
      include('./form.php');
   }
   tampil_kaki();
