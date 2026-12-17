<?php
if (!isset($_SESSION['id_admin'])) {
   header('Location: ../');
   exit;
}

$id  = strip_tags((string)($_GET['id'] ?? ''));
$sql = $con->prepare("SELECT id_user, fullname, id_kelas, jk, pemilih, tgl_lahir FROM t_user WHERE id_user = ?");
$sql->bind_param('s', $id);
$sql->execute();
$sql->store_result();
$sql->bind_result($id_user, $fullname, $kls, $jk, $pemilih, $lahir);
$sql->fetch();
$sql->close();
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
               <input class="form-control" name="nama" type="text" placeholder="Nama Mahasiswa" value="<?php echo htmlspecialchars($fullname); ?>" required/>
            </div>
         </div>

         <div class="form-group">
            <label class="col-sm-3 control-label" for="tgl-lahir">Tanggal lahir</label>
            <div class="col-md-5">
               <input class="form-control" type="date" id="tgl-lahir" name="lahir" value="<?php echo htmlspecialchars((string)$lahir); ?>" required />
               <p class="help-block">Dipakai peserta untuk masuk, bersama NIM.</p>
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
            <label class="col-sm-3 control-label">Kelas</label>
            <div class="col-md-6">
               <select name="kelas" required class="form-control">
                  <option value="">-- Pilih Kelas --</option>
                  <?php
                  $kelasRes = mysqli_query($con, "SELECT id_kelas, nama_kelas FROM t_kelas ORDER BY nama_kelas ASC");
                  while ($key = mysqli_fetch_array($kelasRes)) {
                     ?>
                     <option value="<?php echo htmlspecialchars($key['id_kelas']); ?>" <?php if ($kls === $key['id_kelas']) { echo 'selected'; } ?>>
                        <?php echo htmlspecialchars($key['nama_kelas']); ?>
                     </option>
                     <?php
                  }
                  ?>
               </select>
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
