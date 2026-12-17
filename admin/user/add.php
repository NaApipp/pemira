<?php
if (!isset($_SESSION['id_admin'])) {
   header('Location: ../');
   exit;
}

require_once __DIR__ . '/../../include/organisasi.php';
$formError = '';

if (isset($_POST['add_user'])) {
   $nis      = trim((string)($_POST['nis'] ?? ''));
   $nama     = trim((string)($_POST['nama'] ?? ''));
   $jk       = trim((string)($_POST['jk'] ?? ''));
   $fakultas = trim((string)($_POST['fakultas'] ?? ''));

   $get_id = $con->prepare("SELECT id_user FROM t_user WHERE id_user = ?");
   $get_id->bind_param('s', $nis);
   $get_id->execute();
   $get_id->store_result();
   $numb = $get_id->num_rows();
   $get_id->close();

   if ($nis === '' || $nama === '' || $jk === '' || $fakultas === '') {
      $formError = 'Semua form wajib diisi dengan lengkap.';
   } elseif (mb_strlen($nis) > 15) {
      $formError = 'NIM paling panjang 15 karakter.';
   } elseif (mb_strlen($nama) > 50 || !preg_match("/^[\p{L}\s.',-]+$/u", $nama)) {
      $formError = 'Nama hanya boleh mengandung huruf, spasi, titik, koma, tanda hubung, dan petik tunggal (maks 50 karakter).';
   } elseif (!in_array($jk, ['L', 'P'], true)) {
      $formError = 'Jenis kelamin tidak valid.';
   } elseif (petakan_fakultas_ke_hima($fakultas) === null) {
      $formError = 'Fakultas / HIMA tidak valid.';
   } elseif ($numb > 0) {
      $formError = 'NIM tersebut sudah terdaftar.';
   } else {
      $sql = $con->prepare("INSERT INTO t_user (id_user, fullname, fakultas, jk) VALUES (?, ?, ?, ?)");
      $sql->bind_param('ssss', $nis, $nama, $fakultas, $jk);
      $sql->execute();
      $sql->close();

      pesan('sukses', "Mahasiswa $nama berhasil ditambahkan.");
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
               <input class="form-control" type="text" name="nis" maxlength="15" placeholder="Contoh: 21010045" value="<?php echo htmlspecialchars((string)($_POST['nis'] ?? '')); ?>" required />
            </div>
         </div>

         <div class="form-group">
            <label class="col-sm-3 control-label">Nama Mahasiswa</label>
            <div class="col-md-7">
               <input class="form-control" name="nama" type="text" maxlength="50" placeholder="Nama Lengkap Mahasiswa" value="<?php echo htmlspecialchars((string)($_POST['nama'] ?? '')); ?>" required />
            </div>
         </div>

         <div class="form-group">
            <label class="col-sm-3 control-label">Jenis Kelamin</label>
            <div class="col-md-8" style="padding-top: 6px;">
               <label class="radio-inline">
                  <input type="radio" name="jk" value="L" id="L" <?php if (($_POST['jk'] ?? '') === 'L') echo 'checked'; ?> required> Laki-laki
               </label>
               <label class="radio-inline">
                  <input type="radio" name="jk" value="P" id="P" <?php if (($_POST['jk'] ?? '') === 'P') echo 'checked'; ?>> Perempuan
               </label>
            </div>
         </div>

         <div class="form-group">
            <label class="col-sm-3 control-label" for="fakultas-select">Fakultas / HIMA</label>
            <div class="col-md-7">
               <select id="fakultas-select" name="fakultas" required class="form-control">
                  <option value="">-- Pilih HIMA / Fakultas --</option>
                  <?php foreach (org_hima_list() as $kodeHima): $infoH = org_info($kodeHima); ?>
                     <option value="<?php echo htmlspecialchars($kodeHima); ?>" <?php if (($_POST['fakultas'] ?? '') === $kodeHima) echo 'selected'; ?>>
                        <?php echo htmlspecialchars($infoH['nama'] . ' — ' . $infoH['panjang']); ?>
                     </option>
                  <?php endforeach; ?>
               </select>
               <p class="help-block">Menentukan link HIMA mana yang dapat dipilih oleh NIM ini (selain BEM).</p>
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
