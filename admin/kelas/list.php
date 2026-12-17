<?php
if (!isset($_SESSION['id_admin'])) {
   header('Location: ../');
   exit;
}
?>
<div class="page-header-bar">
   <div>
      <h3>Daftar Kelas</h3>
      <span style="color: var(--adm-text-muted); font-size: 13px;">Kelola daftar kelas atau program studi</span>
   </div>
   <a class="btn btn-primary" href="?page=kelas&action=tambah">
      <i class="fa fa-plus"></i> Tambah Kelas
   </a>
</div>

<div class="row">
   <div class="col-md-9">
      <div class="table-responsive">
         <table class="table table-striped table-hover">
            <thead>
               <tr>
                  <th width="100px" style="text-align:center;">ID Kelas</th>
                  <th>Nama Kelas</th>
                  <th width="160px" style="text-align:center;">Jumlah Mahasiswa</th>
                  <th width="180px" style="text-align:center;">Opsi</th>
               </tr>
            </thead>
            <tbody>
               <?php
               require('../include/connection.php');
               $sql = mysqli_query($con, "SELECT a.*, (SELECT COUNT(id_kelas) FROM t_user WHERE id_kelas = a.id_kelas) AS jumlah FROM t_kelas a ORDER BY a.id_kelas ASC");

               if ($sql && mysqli_num_rows($sql) > 0) {
                  while ($data = mysqli_fetch_array($sql)) {
                     ?>
                     <tr>
                        <td style="text-align:center;"><code><?php echo htmlspecialchars($data['id_kelas']); ?></code></td>
                        <td><strong><?php echo htmlspecialchars($data['nama_kelas']); ?></strong></td>
                        <td style="text-align:center;"><span class="badge-pill badge-pill--muted"><?php echo (int)$data['jumlah']; ?> Mahasiswa</span></td>
                        <td style="text-align:center;">
                           <a href="?page=kelas&action=edit&id=<?php echo urlencode($data['id_kelas']); ?>" class="btn btn-warning btn-sm">
                              <i class="fa fa-pencil"></i> Edit
                           </a>
                           <a href="?page=kelas&action=hapus&id=<?php echo urlencode($data['id_kelas']); ?>" data-yakin="Hapus kelas ini?" data-yakin-teks="Mahasiswa di kelas ini akan kehilangan data kelasnya." data-yakin-tombol="Hapus" aria-label="Hapus" class="btn btn-danger btn-sm">
                              <i class="fa fa-trash"></i>
                           </a>
                        </td>
                     </tr>
                     <?php
                  }
               } else {
                  echo "<tr><td colspan='4' style='text-align:center; padding: 24px;'><h4>Belum ada data kelas</h4></td></tr>";
               }
               ?>
            </tbody>
         </table>
      </div>
   </div>
</div>
