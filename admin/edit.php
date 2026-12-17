<?php
if (!isset($_SESSION['id_admin'])) {
   header('Location: ./');
   exit;
}

$profilErr = '';

if (isset($_POST['update_profil'])) {
   $nama     = trim((string)$_POST['username']);
   $fullname = trim((string)$_POST['fullname']);
   $pass     = (string)$_POST['pass'];

   if ($nama === '' || $fullname === '' || $pass === '') {
      $profilErr = 'Semua form harus diisi.';
   } else {
      $get = $con->prepare("SELECT id_admin, username, fullname, password FROM t_admin WHERE id_admin = ?");
      $get->bind_param('i', $_SESSION['id_admin']);
      $get->execute();
      $get->store_result();

      if ($get->num_rows() > 0) {
         $get->bind_result($id, $nama1, $full, $password);
         $get->fetch();
         $get->close();

         if (password_verify($pass, $password)) {
            $sql = $con->prepare("UPDATE t_admin SET username = ?, fullname = ? WHERE id_admin = ?");
            $sql->bind_param('ssi', $nama, $fullname, $id);
            $sql->execute();
            $sql->close();

            $_SESSION['user'] = $fullname;
            header('Location: ./dashboard.php');
            exit;
         } else {
            $profilErr = 'Password konfirmasi salah.';
         }
      } else {
         $get->close();
      }
   }
}

$sql = $con->prepare("SELECT id_admin, username, fullname FROM t_admin WHERE id_admin = ?");
$sql->bind_param('i', $_SESSION['id_admin']);
$sql->execute();
$sql->store_result();
$sql->bind_result($id, $username, $fullname);
$sql->fetch();
$sql->close();
?>
<div class="page-header-bar">
   <h3>Edit Profil Administrator</h3>
   <a href="./dashboard.php" class="btn btn-default btn-sm"><i class="fa fa-arrow-left"></i> Dashboard</a>
</div>

<?php if ($profilErr !== ''): ?>
   <div class="alert alert-danger" role="alert" style="border-radius: 10px;">
      <i class="fa fa-exclamation-circle"></i> <?php echo htmlspecialchars($profilErr); ?>
   </div>
<?php endif; ?>

<div class="row">
   <div class="col-md-8">
      <form action="" method="post" class="form-horizontal">
         <?php echo input_csrf(); ?>
         <div class="form-group">
            <label class="col-sm-3 control-label">Username</label>
            <div class="col-md-5">
               <input type="text" name="username" value="<?php echo htmlspecialchars($username); ?>" required placeholder="Username" class="form-control">
            </div>
         </div>

         <div class="form-group">
            <label class="col-sm-3 control-label">Nama Lengkap</label>
            <div class="col-md-7">
               <input type="text" name="fullname" value="<?php echo htmlspecialchars($fullname); ?>" required placeholder="Nama Lengkap" class="form-control">
            </div>
         </div>

         <div class="form-group">
            <label class="col-sm-3 control-label">Password Konfirmasi</label>
            <div class="col-md-5">
               <div class="pw-wrap">
                  <input type="password" class="form-control" name="pass" required placeholder="Password saat ini">
                  <button type="button" class="pw-toggle" data-pw-toggle aria-label="Lihat password">
                     <i class="fa fa-eye" aria-hidden="true"></i>
                  </button>
               </div>
               <p class="help-block" style="font-size: 12px;">Masukkan password Anda untuk menyimpan perubahan.</p>
            </div>
         </div>

         <div class="form-group" style="padding-top: 8px;">
            <div class="col-md-8 col-md-offset-3">
               <button type="submit" name="update_profil" class="btn btn-success" value="Update Profil">
                  <i class="fa fa-save"></i> Update Profil
               </button>
               <button type="button" onclick="window.history.go(-1)" class="btn btn-default">Batal</button>
            </div>
         </div>
      </form>
   </div>
</div>
