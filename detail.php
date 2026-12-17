<?php
define('BASEPATH', dirname(__FILE__));
require('./include/sesi.php');
mulai_sesi();

if (!isset($_SESSION['siswa'])) {
   header('Location: ./index.php');
   exit;
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
   header('Location: ./vote.php');
   exit;
}

if (empty($_SESSION['csrf_token'])) {
   $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

require('./include/connection.php');
require('./include/tampilan.php');

$idParam = (int)$_GET['id'];
$sql = $con->prepare("SELECT id_kandidat, nama_calon, foto, visi, misi, suara, periode FROM t_kandidat WHERE id_kandidat = ?");
$sql->bind_param('i', $idParam);
$sql->execute();
$sql->store_result();

if ($sql->num_rows() === 0) {
   $sql->close();
   header('Location: ./vote.php');
   exit;
}

$sql->bind_result($id, $nama, $foto, $visi, $misi, $suara, $periode);
$sql->fetch();
$sql->close();

$imgPath = './assets/img/kandidat/' . $foto;
if ($foto === '' || !is_file(__DIR__ . '/assets/img/kandidat/' . $foto)) {
   $imgPath = './assets/img/default.png';
}

// Nomor urut mengikuti urutan di surat suara
$nomor = 0;
$urut  = $con->prepare("SELECT COUNT(*) FROM t_kandidat WHERE periode = ? AND id_kandidat <= ?");
$urut->bind_param('si', $periode, $id);
$urut->execute();
$urut->bind_result($nomor);
$urut->fetch();
$urut->close();
$nomor = (int)$nomor;

tampil_kepala($nama . ', Pemira Polifurneka');
?>
<body>
   <?php tampil_header('./vote.php', 'Bilik suara ' . $periode, '<a href="./vote.php" class="btn btn--garis btn--kecil">Kembali</a>'); ?>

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
         <h1><?php echo e($nama); ?></h1>
         <p class="profil__visi"><?php echo nl2br(e($visi)); ?></p>
         <h2>Misi dan program kerja</h2>
         <?php echo daftar_misi($misi); ?>
      </article>
   </main>

   <?php
   tampil_dialog_pilih($periode, $_SESSION['csrf_token']);
   tampil_kaki();
