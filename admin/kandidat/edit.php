<?php
if (!isset($_SESSION['id_admin']) || !isset($_GET['id'])) {
   header('Location: ../');
   exit;
}
require_once __DIR__ . '/../../include/organisasi.php';

$id  = (int)$_GET['id'];
$sql = $con->prepare("SELECT id_kandidat, nama_calon, foto, visi, misi, suara, periode, kandidat_for FROM t_kandidat WHERE id_kandidat = ?");
$sql->bind_param('i', $id);
$sql->execute();
$sql->store_result();
$sql->bind_result($id, $nama, $foto, $visi, $misi, $suara, $periode, $kandidatFor);
$sql->fetch();
$sql->close();

$isian = $_SESSION['isian'] ?? [];
unset($_SESSION['isian']);
$nama        = $isian['nama'] ?? $nama;
$visi        = $isian['visi'] ?? $visi;
$misi        = $isian['misi'] ?? $misi;
$kandidatFor = $isian['kandidat_for'] ?? ($kandidatFor ?: 'bem');

$imgPath = '../assets/img/kandidat/' . $foto;
if ($foto === '' || !is_file(dirname(__DIR__, 2) . '/assets/img/kandidat/' . $foto)) {
   $imgPath = '../assets/img/default.png';
}
?>
<div class="page-header-bar">
   <h3>Edit Data Kandidat</h3>
   <a href="?page=kandidat" class="btn btn-default btn-sm"><i class="fa fa-arrow-left"></i> Kembali</a>
</div>

<div class="row">
   <div class="col-md-3" style="margin-bottom: 18px;">
      <div class="img-preview-box" style="width: 100%; height: 260px;">
         <img id="previewEdit" src="<?php echo htmlspecialchars($imgPath); ?>" alt="Foto kandidat" />
      </div>
   </div>
   <div class="col-md-8">
      <form action="./kandidat/update.php" method="post" enctype="multipart/form-data" class="form-horizontal">
         <?php echo input_csrf(); ?>
         <input type="hidden" name="id" value="<?php echo (int)$id; ?>" />

         <div class="form-group">
            <label class="col-sm-3 control-label" for="kandidat_for">Organisasi</label>
            <div class="col-md-8">
               <select id="kandidat_for" name="kandidat_for" class="form-control" required>
                  <?php foreach (org_semua() as $kode => $info): ?>
                     <option value="<?php echo htmlspecialchars($kode); ?>" <?php if ($kandidatFor === $kode) echo 'selected'; ?>>
                        <?php echo htmlspecialchars($info['nama'] . ' — ' . $info['panjang']); ?>
                     </option>
                  <?php endforeach; ?>
               </select>
            </div>
         </div>

         <div class="form-group">
            <label class="col-sm-3 control-label">No Urut / Nama</label>
            <div class="col-md-8">
               <input type="text" class="form-control" name="nama" maxlength="50" required value="<?php echo htmlspecialchars($nama); ?>"/>
            </div>
         </div>

         <div class="form-group">
            <label class="col-sm-3 control-label">Ganti Foto</label>
            <div class="col-md-7">
               <input type="file" class="form-control" name="foto" accept="image/jpeg,image/png,image/webp" data-preview-target="#previewEdit"/>
               <p class="help-block" style="font-size: 12px;">Kosongkan jika tidak ingin mengubah foto.</p>
            </div>
         </div>

         <div class="form-group">
            <label class="col-sm-3 control-label">Visi</label>
            <div class="col-md-8">
               <textarea name="visi" class="form-control" rows="3" maxlength="255" required><?php echo htmlspecialchars($visi); ?></textarea>
            </div>
         </div>

         <div class="form-group">
            <label class="col-sm-3 control-label">Misi</label>
            <div class="col-md-8">
               <textarea name="misi" class="form-control" rows="4" maxlength="255" required><?php echo htmlspecialchars($misi); ?></textarea>
            </div>
         </div>

         <div class="form-group" style="padding-top:12px;">
            <div class="col-md-8 col-md-offset-3">
               <button type="submit" name="update" value="Update Kandidat" class="btn btn-success">
                  <i class="fa fa-save"></i> Update Kandidat
               </button>
               <button type="button" onclick="window.history.back()" class="btn btn-default">
                  Batal
               </button>
            </div>
         </div>
      </form>
   </div>
</div>
