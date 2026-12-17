<?php
if (!isset($_SESSION['id_admin'])) {
   header('Location: ../');
   exit;
}
require_once __DIR__ . '/../../include/organisasi.php';

$id  = (int)($_GET['id'] ?? 0);
$sql = $con->prepare("SELECT id_kandidat, nama_calon, foto, visi, misi, suara, periode, kandidat_for FROM t_kandidat WHERE id_kandidat = ?");
$sql->bind_param('i', $id);
$sql->execute();
$sql->store_result();
$sql->bind_result($id, $nama, $foto, $visi, $misi, $suara, $periode, $kandidatFor);
$sql->fetch();
$sql->close();

$imgPath = '../assets/img/kandidat/' . $foto;
if ($foto === '' || !is_file(dirname(__DIR__, 2) . '/assets/img/kandidat/' . $foto)) {
   $imgPath = '../assets/img/default.png';
}
$orgNama = org_info((string)$kandidatFor)['nama'] ?? strtoupper((string)$kandidatFor);
?>
<div class="page-header-bar">
   <h3>Detail Kandidat</h3>
   <div>
      <a href="?page=kandidat&action=edit&id=<?php echo (int)$id; ?>" class="btn btn-warning btn-sm"><i class="fa fa-pencil"></i> Edit</a>
      <a href="?page=kandidat" class="btn btn-default btn-sm"><i class="fa fa-arrow-left"></i> Kembali</a>
   </div>
</div>

<div class="row">
   <div class="col-md-3" style="margin-bottom: 18px;">
      <div class="img-preview-box" style="width: 100%; height: 260px;">
         <img src="<?php echo htmlspecialchars($imgPath); ?>" alt="<?php echo htmlspecialchars($nama); ?>">
      </div>
   </div>
   <div class="col-md-9">
      <table class="table table-striped">
         <tbody>
            <tr>
               <td width="160"><strong>Organisasi</strong></td>
               <td><span class="badge-pill badge-pill--pending"><?php echo htmlspecialchars($orgNama); ?></span></td>
            </tr>
            <tr>
               <td><strong>No Urut / Nama</strong></td>
               <td><?php echo htmlspecialchars($nama); ?></td>
            </tr>
            <tr>
               <td><strong>Visi</strong></td>
               <td><?php echo nl2br(htmlspecialchars($visi)); ?></td>
            </tr>
            <tr>
               <td><strong>Misi</strong></td>
               <td><?php echo nl2br(htmlspecialchars($misi)); ?></td>
            </tr>
            <tr>
               <td><strong>Perolehan Suara</strong></td>
               <td><span class="badge-pill badge-pill--success"><?php echo (int)$suara; ?> Suara</span></td>
            </tr>
            <tr>
               <td><strong>Periode</strong></td>
               <td><?php echo htmlspecialchars($periode); ?></td>
            </tr>
         </tbody>
      </table>
   </div>
</div>
