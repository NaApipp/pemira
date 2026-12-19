<?php
define('BASEPATH', __DIR__);
require __DIR__ . '/../include/sesi.php';
require __DIR__ . '/../include/organisasi.php';
mulai_sesi();

if (!isset($_SESSION['id_admin']) || !empty($_SESSION['sandi_lemah'])) {
   header('Location: ./');
   exit;
}

include('../include/connection.php');

$periode = !empty($_POST['periode']) ? (string)$_POST['periode'] : periode_aktif();
$org     = strtolower(trim((string)($_POST['org'] ?? '')));

if ($org !== '' && org_valid($org)) {
   $get = $con->prepare("SELECT id_kandidat, nama_calon, foto, visi, misi, suara, periode, kandidat_for FROM t_kandidat WHERE periode = ? AND kandidat_for = ? ORDER BY id_kandidat ASC");
   $get->bind_param('ss', $periode, $org);
} else {
   $get = $con->prepare("SELECT id_kandidat, nama_calon, foto, visi, misi, suara, periode, kandidat_for FROM t_kandidat WHERE periode = ? ORDER BY FIELD(kandidat_for, 'bem', 'himasif', 'himatek', 'himadef'), id_kandidat ASC");
   $get->bind_param('s', $periode);
}

$get->execute();
$get->store_result();
$htg = $get->num_rows();

if ($htg > 0) {
   $get->bind_result($id, $nama, $foto, $visi, $misi, $suara, $per, $kFor);
   ?>
   <div class="row">
      <?php
      while ($get->fetch()) {
         $imgPath = '../assets/img/kandidat/' . $foto;
         if ($foto === '' || !is_file(dirname(__DIR__) . '/assets/img/kandidat/' . $foto)) {
            $imgPath = '../assets/img/default.png';
         }
         $orgLabel = org_info($kFor)['nama'] ?? strtoupper($kFor);
      ?>
      <div class="col-md-3 col-sm-6">
         <div class="admin-candidate-card">
            <div class="admin-candidate-card__media">
               <img src="<?php echo htmlspecialchars($imgPath); ?>" alt="Foto <?php echo htmlspecialchars($nama); ?>">
               <span class="admin-candidate-card__votes"><?php echo (int)$suara; ?> Suara</span>
               <span class="badge-pill badge-pill--pending" style="position:absolute; top:8px; left:8px;"><?php echo htmlspecialchars($orgLabel); ?></span>
            </div>
            <div class="admin-candidate-card__body">
               <h4><?php echo htmlspecialchars($nama); ?></h4>
               <div class="btn-group btn-group-justified" role="group">
                  <a href="?page=kandidat&action=edit&id=<?php echo (int)$id; ?>" class="btn btn-warning btn-sm"><i class="fa fa-pencil"></i> Edit</a>
                  <a href="?page=kandidat&action=view&id=<?php echo (int)$id; ?>" class="btn btn-success btn-sm"><i class="fa fa-eye"></i> View</a>
                  <a href="?page=kandidat&action=hapus&id=<?php echo (int)$id; ?>" class="btn btn-danger btn-sm" data-yakin="Hapus kandidat ini?" data-yakin-teks="Foto dan jumlah suaranya ikut terhapus permanen." data-yakin-tombol="Hapus" aria-label="Hapus"><i class="fa fa-trash"></i></a>
               </div>
            </div>
         </div>
      </div>
      <?php
      }
      ?>
   </div>
   <?php
} else {
   $ketOrg = ($org !== '' && org_valid($org)) ? ' untuk ' . htmlspecialchars(org_info($org)['nama']) : '';
   echo '<div class="alert alert-warning" style="text-align:center; border-radius:12px; padding:28px;">
            <img class="kosong" src="../assets/img/maskot/avatar.webp" alt="">
            <h4 style="margin-top:8px;">Belum ada kandidat' . $ketOrg . ' pada periode ' . htmlspecialchars($periode) . '</h4>
         </div>';
}
$get->close();
