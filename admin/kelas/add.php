<?php
if (!isset($_SESSION['id_admin'])) {
   header('Location: ../');
   exit;
}

if (isset($_POST['add_kelas'])) {
   $id    = trim((string)$_POST['id']);
   $kelas = trim((string)$_POST['kelas']);

   if ($id === '' || $kelas === '') {
      echo '<script type="text/javascript">alert("Semua form harus terisi");window.history.go(-1);</script>';
      exit;
   } else {
      $sql = $con->prepare("INSERT INTO t_kelas(id_kelas, nama_kelas) VALUES (?, ?)");
      $sql->bind_param('ss', $id, $kelas);
      $sql->execute();
      $sql->close();

      header('Location: ?page=kelas');
      exit;
   }
}

$idRes = mysqli_query($con, "SELECT id_kelas FROM t_kelas ORDER BY id_kelas DESC LIMIT 1");
if ($idRes && mysqli_num_rows($idRes) > 0) {
   $key      = mysqli_fetch_array($idRes);
   $get      = (intval(substr($key['id_kelas'], 1))) + 1;
   $id_kelas = "K" . sprintf("%02d", $get);
} else {
   $id_kelas = 'K01';
}
?>
<div class="page-header-bar">
   <h3>Tambah Kelas</h3>
   <a href="?page=kelas" class="btn btn-default btn-sm"><i class="fa fa-arrow-left"></i> Kembali</a>
</div>

<div class="row">
   <div class="col-md-5">
      <form action="" method="post">
         <?php echo input_csrf(); ?>
         <div class="form-group">
            <label>ID Kelas</label>
            <input class="form-control" type="text" name="id" readonly value="<?php echo htmlspecialchars($id_kelas); ?>" />
         </div>

         <div class="form-group">
            <label>Nama Kelas</label>
            <input class="form-control" name="kelas" type="text" placeholder="Contoh: TI-1A" required />
         </div>

         <div class="form-group" style="padding-top: 8px;">
            <button type="submit" name="add_kelas" value="Tambah Kelas" class="btn btn-success">
               <i class="fa fa-save"></i> Tambah Kelas
            </button>
            <button type="button" onclick="window.history.go(-1)" class="btn btn-default">
               Batal
            </button>
         </div>
      </form>
   </div>
</div>
