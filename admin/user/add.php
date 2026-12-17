<?php
if (!isset($_SESSION['id_admin'])) {
   header('Location: ../');
   exit;
}

require_once __DIR__ . '/../../include/masuk.php';
$formError = '';

if (isset($_POST['add_user'])) {
   $nis  = trim((string)$_POST['nis']);
   $nama = trim((string)$_POST['nama']);
   $jk   = trim((string)($_POST['jk'] ?? ''));
   $kls  = trim((string)($_POST['kelas'] ?? ''));
   $tgl  = baca_tanggal((string)($_POST['lahir'] ?? ''));

   $get_id = $con->prepare("SELECT id_user FROM t_user WHERE id_user = ?");
   $get_id->bind_param('s', $nis);
   $get_id->execute();
   $get_id->store_result();
   $numb = $get_id->num_rows();
   $get_id->close();

   if ($nis === '' || $nama === '' || $jk === '' || $kls === '' || $kls === '#') {
      $formError = 'Semua form wajib diisi dengan lengkap.';
   } else if (!preg_match("/^[a-zA-Z \'.]*$/", $nama)) {
      $formError = 'Nama hanya boleh mengandung huruf, spasi, titik (.), dan petik tunggal.';
   } else if ($tgl === null) {
      $formError = 'Tanggal lahir belum diisi atau tidak masuk akal.';
   } else if ($numb > 0) {
      $formError = 'NIM tersebut sudah terdaftar.';
   } else {
      $sql = $con->prepare("INSERT INTO t_user(id_user, fullname, id_kelas, jk, tgl_lahir) VALUES(?, ?, ?, ?, ?)");
      $sql->bind_param('sssss', $nis, $nama, $kls, $jk, $tgl);
      $sql->execute();
      $sql->close();

      header('Location: ?page=user');
      exit;
   }
}
?>
<div class="page-header-bar">
   <h3>Tambah Data Mahasiswa</h3>
   <a href="?page=user" class="btn btn-default btn-sm"><i class="fa fa-arrow-left"></i> Kembali</a>
</div>

<?php if ($formError !== ''): ?>
   <div class="alert alert-danger" role="alert" style="border-radius: 10px;">
      <i class="fa fa-exclamation-circle"></i> <?php echo htmlspecialchars($formError); ?>
   </div>
<?php endif; ?>

<div class="row">
   <div class="col-md-8 col-sm-12">
      <form action="" method="post" class="form-horizontal">
         <?php echo input_csrf(); ?>
         <div class="form-group">
            <label class="col-sm-3 control-label">NIM</label>
            <div class="col-md-5">
               <input class="form-control" type="text" name="nis" placeholder="Contoh: 21010045" required />
            </div>
         </div>

         <div class="form-group">
            <label class="col-sm-3 control-label">Nama Mahasiswa</label>
            <div class="col-md-7">
               <input class="form-control" name="nama" type="text" placeholder="Nama Lengkap Mahasiswa" required />
            </div>
         </div>

         <div class="form-group">
            <label class="col-sm-3 control-label" for="tgl-lahir">Tanggal lahir</label>
            <div class="col-md-5">
               <input class="form-control" type="date" id="tgl-lahir" name="lahir" value="<?php echo htmlspecialchars((string)($_POST['lahir'] ?? '')); ?>" required />
               <p class="help-block">Dipakai peserta untuk masuk, bersama NIM.</p>
            </div>
         </div>

         <div class="form-group">
            <label class="col-sm-3 control-label">Jenis Kelamin</label>
            <div class="col-md-8" style="padding-top: 6px;">
               <label class="radio-inline">
                  <input type="radio" name="jk" value="L" id="L" required> Laki-laki
               </label>
               <label class="radio-inline">
                  <input type="radio" name="jk" value="P" id="P"> Perempuan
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
                     <option value="<?php echo htmlspecialchars($key['id_kelas']); ?>">
                        <?php echo htmlspecialchars($key['nama_kelas']); ?>
                     </option>
                     <?php
                  }
                  ?>
               </select>
            </div>
         </div>

         <div class="form-group" style="padding-top: 10px;">
            <div class="col-md-8 col-md-offset-3">
               <button type="submit" name="add_user" value="Tambah User" class="btn btn-success">
                  <i class="fa fa-save"></i> Tambah Mahasiswa
               </button>
               <button type="button" onclick="window.history.back()" class="btn btn-default">Batal</button>
            </div>
         </div>
      </form>
   </div>
</div>
