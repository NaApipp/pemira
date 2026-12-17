<?php
if (!isset($_SESSION['id_admin'])) {
   header('Location: ../');
   exit;
}
require_once __DIR__ . '/../../include/organisasi.php';
$isian = $_SESSION['isian'] ?? [];
unset($_SESSION['isian']);
$defaultOrg = strtolower(trim((string)($isian['kandidat_for'] ?? ($_GET['org'] ?? 'bem'))));
if (!org_valid($defaultOrg)) {
   $defaultOrg = 'bem';
}
?>
<div class="page-header-bar">
   <h3>Tambah Kandidat Baru</h3>
   <a href="?page=kandidat" class="btn btn-default btn-sm"><i class="fa fa-arrow-left"></i> Kembali</a>
</div>

<div class="row">
   <div class="col-md-8">
      <form action="./kandidat/simpan.php" method="post" enctype="multipart/form-data" class="form-horizontal">
         <?php echo input_csrf(); ?>
         <div class="form-group">
            <label class="col-sm-3 control-label" for="kandidat_for">Organisasi</label>
            <div class="col-md-7">
               <select id="kandidat_for" name="kandidat_for" class="form-control" required>
                  <?php foreach (org_semua() as $kode => $info): ?>
                     <option value="<?php echo htmlspecialchars($kode); ?>" <?php if ($defaultOrg === $kode) echo 'selected'; ?>>
                        <?php echo htmlspecialchars($info['nama'] . ' — ' . $info['panjang']); ?>
                     </option>
                  <?php endforeach; ?>
               </select>
            </div>
         </div>

         <div class="form-group">
            <label class="col-sm-3 control-label">No Urut / Nama</label>
            <div class="col-md-7">
               <input type="text" name="nama" class="form-control" placeholder="Contoh: 01 - Nama Paslon" maxlength="50" value="<?php echo htmlspecialchars($isian['nama'] ?? ''); ?>" required />
            </div>
         </div>

         <div class="form-group">
            <label class="col-sm-3 control-label">Foto Kandidat</label>
            <div class="col-md-7">
               <input type="file" name="foto" class="form-control" accept="image/jpeg,image/png,image/webp" data-preview-target="#previewAdd" required />
               <div class="img-preview-box">
                  <img id="previewAdd" src="../assets/img/default.png" alt="Preview foto kandidat">
               </div>
            </div>
         </div>

         <div class="form-group">
            <label class="col-sm-3 control-label">Visi</label>
            <div class="col-md-8">
               <textarea name="visi" rows="3" class="form-control" placeholder="Tuliskan visi kandidat..." maxlength="255" required><?php echo htmlspecialchars($isian['visi'] ?? ''); ?></textarea>
            </div>
         </div>

         <div class="form-group">
            <label class="col-sm-3 control-label">Misi</label>
            <div class="col-md-8">
               <textarea name="misi" rows="4" class="form-control" placeholder="Tuliskan misi kandidat (pisahkan tiap poin dengan baris baru)..." maxlength="255" required><?php echo htmlspecialchars($isian['misi'] ?? ''); ?></textarea>
            </div>
         </div>

         <div class="form-group" style="padding-top:12px;">
            <div class="col-md-offset-3 col-md-8">
               <button type="submit" name="add_kandidat" value="Tambah Kandidat" class="btn btn-success">
                  <i class="fa fa-save"></i> Simpan Kandidat
               </button>
               <button type="button" onclick="window.history.back()" class="btn btn-default">
                  Batal
               </button>
            </div>
         </div>
      </form>
   </div>
</div>
