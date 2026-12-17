<?php
define('BASEPATH', dirname(__FILE__));
require('./include/sesi.php');
require('./include/tampilan.php');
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

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
   header('Location: ' . org_url($org, 'vote'));
   exit;
}

if (empty($_SESSION['pemilih'][$org]['csrf'])) {
   $_SESSION['pemilih'][$org]['csrf'] = bin2hex(random_bytes(32));
}

require('./include/connection.php');

$orgInfo = org_info($org);
$base    = app_base_path();
$idParam = (int)$_GET['id'];

$sql = $con->prepare("SELECT id_kandidat, nama_calon, foto, visi, misi, suara, periode FROM t_kandidat WHERE id_kandidat = ? AND kandidat_for = ?");
$sql->bind_param('is', $idParam, $org);
$sql->execute();
$sql->store_result();

if ($sql->num_rows() === 0) {
   $sql->close();
   header('Location: ' . org_url($org, 'vote'));
   exit;
}

$sql->bind_result($id, $nama, $foto, $visi, $misi, $suara, $periode);
$sql->fetch();
$sql->close();

$imgPath = $base . '/assets/img/kandidat/' . $foto;
if ($foto === '' || !is_file(__DIR__ . '/assets/img/kandidat/' . $foto)) {
   $imgPath = $base . '/assets/img/default.png';
}

// Nomor urut mengikuti urutan di surat suara organisasi tersebut
$nomor = 0;
$urut  = $con->prepare("SELECT COUNT(*) FROM t_kandidat WHERE periode = ? AND kandidat_for = ? AND id_kandidat <= ?");
$urut->bind_param('ssi', $periode, $org, $id);
$urut->execute();
$urut->bind_result($nomor);
$urut->fetch();
$urut->close();
$nomor = (int)$nomor;

tampil_kepala($nama . ', ' . $orgInfo['nama'] . ' — Pemira Polifurneka');
?>
<body>
   <?php tampil_header(org_url($org, 'vote'), 'Bilik suara ' . $orgInfo['nama'] . ' ' . $periode, '<a href="' . e(org_url($org, 'vote')) . '" class="btn btn--garis btn--kecil">Kembali</a>'); ?>

   <main class="lebar profil">
      <aside class="profil__sisi">
         <div class="paslon__foto">
            <span class="paslon__no"><span class="sr-only">Nomor </span><?php echo $nomor; ?></span>
            <img src="<?php echo e($imgPath); ?>" alt="Foto <?php echo e($nama); ?>">
         </div>
         <button type="button" class="btn btn--tinta btn--besar" data-vote-trigger
            data-id="<?php echo (int)$id; ?>"
            data-nomor="Nomor <?php echo $nomor; ?>"
            data-nama="<?php echo e($nama); ?>"
            data-foto="<?php echo e($imgPath); ?>">Pilih nomor <?php echo $nomor; ?></button>
      </aside>
      <article class="profil__isi">
         <span class="org-lencana"><?php echo e($orgInfo['nama']); ?></span>
         <h1><?php echo e($nama); ?></h1>
         <p class="profil__visi"><?php echo nl2br(e($visi)); ?></p>
         <h2>Misi dan program kerja</h2>
         <?php echo daftar_misi($misi); ?>
      </article>
   </main>

   <?php
   tampil_dialog_pilih($periode, $_SESSION['pemilih'][$org]['csrf'], $orgInfo);
   tampil_kaki();
