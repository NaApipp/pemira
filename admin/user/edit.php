<?php
if (!isset($_SESSION['id_admin'])) {
   header('Location: ../');
   exit;
}

require_once __DIR__ . '/../../include/organisasi.php';

$id  = trim((string)($_GET['id'] ?? ''));
$sql = $con->prepare("SELECT id_user, fullname, fakultas, jk, pemilih FROM t_user WHERE id_user = ?");
$sql->bind_param('s', $id);
$sql->execute();
$sql->store_result();
$sql->bind_result($id_user, $fullname, $fakultas, $jk, $pemilih);
$ada = $sql->fetch();
$sql->close();

if (!$ada) {
   pesan('gagal', 'Mahasiswa tidak ditemukan.');
   pindah('?page=user');
}

$himaTerpetakan = petakan_fakultas_ke_hima($fakultas);
?>
<div class="page-header-bar">
   <h3>Update Data Mahasiswa</h3>
   <a href="?page=user" class="btn btn-default btn-sm"><i class="fa fa-arrow-left"></i> Kembali</a>
</div>

<div class="row">
   <div class="col-md-8 col-sm-12">
      <form action="./user/update.php" method="post" class="form-horizontal">
         <?php echo input_csrf(); ?>
         <div class="form-group">
            <label class="col-sm-3 control-label">NIM</label>
            <div class="col-md-5">
               <input class="form-control" type="text" name="nis" readonly value="<?php echo htmlspecialchars($id_user); ?>"/>
            </div>
         </div>

         <div class="form-group">
            <label class="col-sm-3 control-label">Nama Mahasiswa</label>
            <div class="col-md-7">
               <input class="form-control" name="nama" type="text" maxlength="50" placeholder="Nama Mahasiswa" value="<?php echo htmlspecialchars($fullname); ?>" required/>
            </div>
         </div>

         <div class="form-group">
            <label class="col-sm-3 control-label">Jenis Kelamin</label>
            <div class="col-md-8" style="padding-top: 6px;">
               <label class="radio-inline">
                  <input type="radio" name="jk" value="L" id="L" <?php if ($jk === 'L') { echo 'checked'; } ?>> Laki-laki
               </label>
               <label class="radio-inline">
                  <input type="radio" name="jk" value="P" id="P" <?php if ($jk === 'P') { echo 'checked'; } ?>> Perempuan
               </label>
            </div>
         </div>

         <div class="form-group">
            <label class="col-sm-3 control-label" for="fakultas-select">Fakultas / HIMA</label>
            <div class="col-md-7">
               <select id="fakultas-select" name="fakultas" required class="form-control">
                  <option value="">-- Pilih HIMA / Fakultas --</option>
                  <?php if ($fakultas !== '' && !in_array(mb_strtolower($fakultas), org_hima_list(), true)): ?>
                     <option value="<?php echo htmlspecialchars($fakultas); ?>" selected>
                        <?php echo htmlspecialchars(label_fakultas($fakultas)); ?>
                     </option>
                  <?php endif; ?>
                  <?php foreach (org_hima_list() as $kodeHima): $infoH = org_info($kodeHima); ?>
                     <option value="<?php echo htmlspecialchars($kodeHima); ?>" <?php if (mb_strtolower((string)$fakultas) === $kodeHima) echo 'selected'; ?>>
                        <?php echo htmlspecialchars($infoH['nama'] . ' — ' . $infoH['panjang']); ?>
                     </option>
                  <?php endforeach; ?>
               </select>
               <?php if ($himaTerpetakan): ?>
                  <p class="help-block">Saat ini dipetakan ke <strong><?php echo htmlspecialchars(org_info($himaTerpetakan)['nama']); ?></strong>.</p>
               <?php endif; ?>
            </div>
         </div>

         <div class="form-group">
            <label class="col-sm-3 control-label">Status Pemilih</label>
            <div class="col-md-6">
               <select name="pemilih" required class="form-control">
                  <option value="Y" <?php if ($pemilih === 'Y') { echo 'selected'; } ?>>Aktif (Berhak Memilih)</option>
                  <option value="N" <?php if ($pemilih === 'N') { echo 'selected'; } ?>>Non-Aktif</option>
               </select>
            </div>
         </div>

         <div class="form-group" style="padding-top: 10px;">
            <div class="col-md-8 col-md-offset-3">
               <button type="submit" name="update" value="Update User" class="btn btn-success">
                  <i class="fa fa-save"></i> Update Mahasiswa
               </button>
               <button type="button" onclick="window.history.go(-1)" class="btn btn-default">Batal</button>
            </div>
         </div>
      </form>
   </div>
</div>
