<?php
if (!defined('BASEPATH') || !isset($_SESSION['id_admin'])) {
   header('Location: ../');
   exit;
}

$admins = [];
try {
   $res = @$con->query("SELECT id_admin, username, fullname FROM t_admin ORDER BY id_admin ASC");
   if ($res instanceof mysqli_result) {
      while ($r = $res->fetch_assoc()) {
         $admins[] = $r;
      }
      $res->free();
   }
} catch (Throwable $e) {
   $admins = [];
}
$idAktif = (int)$_SESSION['id_admin'];
?>
<div class="page-header-bar">
   <div>
      <h3>Daftar Admin Panitia</h3>
      <span style="color: var(--adm-text-muted); font-size: 13px;">Total <?php echo count($admins); ?> akun admin terdaftar (hak akses penuh yang sama)</span>
   </div>
   <a class="btn btn-primary" href="?page=admin&action=tambah">
      <i class="fa fa-plus"></i> Tambah Admin
   </a>
</div>

<div class="table-responsive">
   <table class="table table-striped table-hover">
      <thead>
         <tr>
            <th style="width: 60px; text-align: center;">#</th>
            <th>Username</th>
            <th>Nama Lengkap</th>
            <th>Status</th>
            <th style="text-align: right;">Opsi</th>
         </tr>
      </thead>
      <tbody>
         <?php if (count($admins) > 0): ?>
            <?php foreach ($admins as $i => $adm):
               $adalahSaya = ((int)$adm['id_admin'] === $idAktif);
            ?>
            <tr>
               <td style="text-align: center;"><?php echo $i + 1; ?></td>
               <td><code><?php echo htmlspecialchars($adm['username']); ?></code></td>
               <td><strong><?php echo htmlspecialchars($adm['fullname']); ?></strong></td>
               <td>
                  <?php if ($adalahSaya): ?>
                     <span class="badge-pill badge-pill--success"><i class="fa fa-user"></i> Sedang login</span>
                  <?php else: ?>
                     <span class="badge-pill badge-pill--pending">Aktif</span>
                  <?php endif; ?>
               </td>
               <td style="text-align: right; white-space: nowrap;">
                  <?php if ($adalahSaya): ?>
                     <a href="?page=edit_profil" class="btn btn-default btn-sm"><i class="fa fa-pencil"></i> Edit Profil</a>
                  <?php else: ?>
                     <button type="button" class="btn btn-danger btn-sm"
                        data-toggle="modal" data-target="#modalHapusAdmin"
                        data-hapus-admin-id="<?php echo (int)$adm['id_admin']; ?>"
                        data-hapus-admin-user="<?php echo htmlspecialchars($adm['username']); ?>"
                        data-hapus-admin-nama="<?php echo htmlspecialchars($adm['fullname']); ?>">
                        <i class="fa fa-trash"></i> Hapus
                     </button>
                  <?php endif; ?>
               </td>
            </tr>
            <?php endforeach; ?>
         <?php else: ?>
            <tr>
               <td colspan="5" style="text-align: center; padding: 30px;">
                  <h4 style="margin: 0; color: var(--adm-text-muted);">Belum ada data admin</h4>
               </td>
            </tr>
         <?php endif; ?>
      </tbody>
   </table>
</div>

<div class="modal fade" id="modalHapusAdmin" tabindex="-1" role="dialog" aria-labelledby="modalHapusAdminJudul" aria-hidden="true">
   <div class="modal-dialog modal-sm">
      <form action="./kelola/hapus.php" method="post" class="modal-content yakin">
         <img src="../assets/img/maskot/avatar.webp" alt="" width="96" height="96">
         <h4 id="modalHapusAdminJudul">Hapus admin <span data-hapus-admin-isi="nama"></span>?</h4>
         <p>Akun <code data-hapus-admin-isi="user"></code> tidak akan bisa lagi masuk ke meja panitia.</p>
         <?php echo input_csrf(); ?>
         <input type="hidden" name="id_admin" value="" data-hapus-admin-input>
         <div class="form-group" style="text-align: left;">
            <label for="hapus-admin-pw">Password Anda (konfirmasi)</label>
            <div class="pw-wrap">
               <input id="hapus-admin-pw" type="password" name="password_admin" class="form-control" placeholder="Password saat ini" autocomplete="current-password" required>
               <button type="button" class="pw-toggle" data-pw-toggle aria-label="Lihat password">
                  <i class="fa fa-eye" aria-hidden="true"></i>
               </button>
            </div>
         </div>
         <button type="submit" class="btn btn-danger btn-block">Hapus Admin</button>
         <button type="button" class="btn btn-default btn-block" data-dismiss="modal">Batal</button>
      </form>
   </div>
</div>
