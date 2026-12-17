<?php
if (!isset($_SESSION['id_admin']) || !isset($_GET['id'])) {
   header('Location: ../');
   exit;
}

$id  = strip_tags((string)$_GET['id']);
$sql = $con->prepare("SELECT id_kelas, nama_kelas FROM t_kelas WHERE id_kelas = ?");
$sql->bind_param('s', $id);
$sql->execute();
$sql->store_result();
$num = $sql->num_rows();
$sql->bind_result($idk, $kelas);
$sql->fetch();
$sql->close();

if ($num > 0) {
?>
<div class="page-header-bar">
   <h3>Update Kelas</h3>
   <a href="?page=kelas" class="btn btn-default btn-sm"><i class="fa fa-arrow-left"></i> Kembali</a>
</div>

<div class="row">
   <div class="col-md-5">
      <form action="./kelas/update.php" method="post">
         <?php echo input_csrf(); ?>
         <div class="form-group">
            <label>ID Kelas</label>
            <input class="form-control" type="text" name="id" readonly value="<?php echo htmlspecialchars($idk); ?>" />
         </div>

         <div class="form-group">
            <label>Nama Kelas</label>
            <input class="form-control" name="kelas" type="text" placeholder="Nama Kelas" value="<?php echo htmlspecialchars($kelas); ?>" required />
         </div>

         <div class="form-group" style="padding-top: 8px;">
            <button type="submit" name="update" value="Update" class="btn btn-success">
               <i class="fa fa-save"></i> Update Kelas
            </button>
            <button type="button" onclick="window.history.go(-1)" class="btn btn-default">
               Batal
            </button>
         </div>
      </form>
   </div>
</div>
<?php
} else {
   header('Location: ?page=kelas');
   exit;
}
?>
