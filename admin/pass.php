<?php
if (!isset($_SESSION['id_admin'])) {
   header('Location: ./');
   exit;
}

$passErr = '';

if (isset($_POST['update_pass'])) {
   $get = $con->prepare("SELECT password FROM t_admin WHERE id_admin = ?");
   $get->bind_param('i', $_SESSION['id_admin']);
   $get->execute();
   $get->store_result();

   if ($get->num_rows() > 0) {
      $get->bind_result($password);
      $get->fetch();
      $get->close();

      $pass1 = (string)$_POST['lama'];
      $baru  = (string)$_POST['baru'];

      if (!password_verify($pass1, $password)) {
         $passErr = 'Password lama tidak sesuai.';
      } elseif (strlen($baru) < 8 || strlen($baru) > 72) {
         $passErr = 'Password baru harus 8 sampai 72 karakter.';
      } elseif ($baru === $pass1) {
         $passErr = 'Password baru harus berbeda dari yang lama.';
      } else {
         $pass2 = password_hash($baru, PASSWORD_BCRYPT);
         $upd = $con->prepare("UPDATE t_admin SET password = ? WHERE id_admin = ?");
         $upd->bind_param('si', $pass2, $_SESSION['id_admin']);
         $upd->execute();
         $upd->close();

         unset($_SESSION['id_admin'], $_SESSION['user'], $_SESSION['sandi_lemah']);
         session_regenerate_id(true);
         header('Location: ./');
         exit;
      }
   } else {
      $get->close();
      $passErr = 'Akun administrator tidak ditemukan.';
   }
}
?>
<div class="page-header-bar">
   <h3>Ganti Password</h3>
   <a href="./dashboard.php" class="btn btn-default btn-sm"><i class="fa fa-arrow-left"></i> Dashboard</a>
</div>

<?php if ($passErr !== ''): ?>
   <div class="alert alert-danger" role="alert" style="border-radius: 10px;">
      <i class="fa fa-exclamation-circle"></i> <?php echo htmlspecialchars($passErr); ?>
   </div>
<?php endif; ?>

<div class="row">
   <div class="col-md-7">
      <form action="" method="post" class="form-horizontal">
         <?php echo input_csrf(); ?>
         <div class="form-group">
            <label class="col-sm-4 control-label">Password Lama</label>
            <div class="col-md-6">
               <div class="pw-wrap">
                  <input type="password" class="form-control" name="lama" placeholder="Password Lama" required />
                  <button type="button" class="pw-toggle" data-pw-toggle aria-label="Lihat password">
                     <i class="fa fa-eye" aria-hidden="true"></i>
                  </button>
               </div>
            </div>
         </div>

         <div class="form-group">
            <label class="col-sm-4 control-label">Password Baru</label>
            <div class="col-md-6">
               <div class="pw-wrap">
                  <input type="password" class="form-control" name="baru" placeholder="Minimal 8 karakter" minlength="8" maxlength="72" autocomplete="new-password" required />
                  <button type="button" class="pw-toggle" data-pw-toggle aria-label="Lihat password">
                     <i class="fa fa-eye" aria-hidden="true"></i>
                  </button>
               </div>
            </div>
         </div>

         <div class="form-group" style="padding-top: 8px;">
            <div class="col-md-8 col-md-offset-4">
               <p class="help-block" style="font-size: 12px;">
                  Anda akan diminta login ulang setelah password berhasil diperbarui.
               </p>
               <button type="submit" name="update_pass" class="btn btn-success" value="Update Password">
                  <i class="fa fa-key"></i> Update Password
               </button>
               <button type="button" onclick="window.history.go(-1)" class="btn btn-default">Batal</button>
            </div>
         </div>
      </form>
   </div>
</div>
