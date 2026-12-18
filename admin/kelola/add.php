<?php
if (!defined('BASEPATH') || !isset($_SESSION['id_admin'])) {
   header('Location: ../');
   exit;
}

$isian = $_SESSION['isian_admin'] ?? [];
unset($_SESSION['isian_admin']);
?>
<div class="page-header-bar">
   <div>
      <h3>Tambah Admin Panitia</h3>
      <span style="color: var(--adm-text-muted); font-size: 13px;">Admin baru memiliki hak akses penuh yang sama di meja panitia</span>
   </div>
   <a href="?page=admin" class="btn btn-default btn-sm"><i class="fa fa-arrow-left"></i> Kembali</a>
</div>

<div class="row">
   <div class="col-md-8 col-sm-12">
      <form action="./kelola/simpan.php" method="post" class="form-horizontal">
         <?php echo input_csrf(); ?>

         <div class="form-group">
            <label class="col-sm-4 control-label" for="adm-baru-user">Username</label>
            <div class="col-md-6">
               <input id="adm-baru-user" class="form-control" type="text" name="username"
                  minlength="3" maxlength="35" pattern="[A-Za-z0-9._-]{3,35}"
                  placeholder="Contoh: panitia_teknik"
                  value="<?php echo htmlspecialchars($isian['username'] ?? ''); ?>"
                  autocomplete="off" required />
               <p class="help-block" style="font-size: 12px;">3–35 karakter: huruf, angka, titik (.), garis bawah (_), atau tanda hubung (-).</p>
            </div>
         </div>

         <div class="form-group">
            <label class="col-sm-4 control-label" for="adm-baru-nama">Nama Lengkap</label>
            <div class="col-md-7">
               <input id="adm-baru-nama" class="form-control" type="text" name="fullname"
                  maxlength="50" placeholder="Nama lengkap panitia"
                  value="<?php echo htmlspecialchars($isian['fullname'] ?? ''); ?>"
                  autocomplete="off" required />
            </div>
         </div>

         <div class="form-group">
            <label class="col-sm-4 control-label" for="adm-baru-pw">Password Admin Baru</label>
            <div class="col-md-6">
               <div class="pw-wrap">
                  <input id="adm-baru-pw" class="form-control" type="password" name="password"
                     minlength="8" maxlength="72" placeholder="Minimal 8 karakter"
                     autocomplete="new-password" required />
                  <button type="button" class="pw-toggle" data-pw-toggle aria-label="Lihat password">
                     <i class="fa fa-eye" aria-hidden="true"></i>
                  </button>
               </div>
            </div>
         </div>

         <div class="form-group">
            <label class="col-sm-4 control-label" for="adm-baru-pw2">Ulangi Password Baru</label>
            <div class="col-md-6">
               <div class="pw-wrap">
                  <input id="adm-baru-pw2" class="form-control" type="password" name="konfirmasi_password"
                     minlength="8" maxlength="72" placeholder="Ulangi password baru"
                     autocomplete="new-password" required />
                  <button type="button" class="pw-toggle" data-pw-toggle aria-label="Lihat password">
                     <i class="fa fa-eye" aria-hidden="true"></i>
                  </button>
               </div>
            </div>
         </div>

         <hr style="border-color: var(--adm-border);">

         <div class="form-group">
            <label class="col-sm-4 control-label" for="adm-konfirmasi-pw">Password Anda (Konfirmasi)</label>
            <div class="col-md-6">
               <div class="pw-wrap">
                  <input id="adm-konfirmasi-pw" class="form-control" type="password" name="password_admin"
                     placeholder="Password akun Anda saat ini"
                     autocomplete="current-password" required />
                  <button type="button" class="pw-toggle" data-pw-toggle aria-label="Lihat password">
                     <i class="fa fa-eye" aria-hidden="true"></i>
                  </button>
               </div>
               <p class="help-block" style="font-size: 12px;">Masukkan password akun Anda yang sedang login untuk menyimpan admin baru.</p>
            </div>
         </div>

         <div class="form-group" style="padding-top: 10px;">
            <div class="col-md-8 col-md-offset-4">
               <button type="submit" name="add_admin" value="1" class="btn btn-success">
                  <i class="fa fa-save"></i> Simpan Admin
               </button>
               <a href="?page=admin" class="btn btn-default">Batal</a>
            </div>
         </div>
      </form>
   </div>
</div>
