<?php
if (!isset($_SESSION['id_admin'])) {
   header('Location: ../');
   exit;
}
require_once __DIR__ . '/../../include/organisasi.php';
require_once __DIR__ . '/../../include/suara.php';

$riwayat = $con->query(
   "SELECT r.*, u.fullname FROM t_reset r LEFT JOIN t_user u ON u.id_user = r.nis ORDER BY r.id_reset DESC LIMIT 200"
)->fetch_all(MYSQLI_ASSOC);
?>
<div class="page-header-bar">
   <div>
      <h3>Riwayat reset</h3>
      <span style="color: var(--adm-text-muted);">Setiap suara yang ditarik panitia tercatat di sini</span>
   </div>
   <a href="?page=user" class="btn btn-default">Kembali ke pemilih</a>
</div>

<?php if (count($riwayat) > 0): ?>
<div class="table-responsive">
   <table class="table">
      <thead><tr><th>Waktu reset</th><th>Organisasi</th><th>Pemilih</th><th>Tadinya mencoblos</th><th>Alasan</th><th>Direset oleh</th></tr></thead>
      <tbody>
         <?php foreach ($riwayat as $r):
            $orgKode = $r['kandidat_for'] ?? 'bem';
            $orgNama = org_info($orgKode)['nama'] ?? strtoupper($orgKode);
         ?>
         <tr>
            <td><?php echo waktu_indonesia($r['waktu_reset']); ?></td>
            <td><span class="badge-pill badge-pill--pending"><?php echo htmlspecialchars($orgNama); ?></span></td>
            <td><strong><?php echo htmlspecialchars($r['fullname'] ?? 'Sudah dihapus'); ?></strong><br><?php echo htmlspecialchars($r['nis']); ?></td>
            <td><?php echo waktu_indonesia($r['waktu_memilih']); ?></td>
            <td style="white-space: normal; min-width: 200px;"><?php echo htmlspecialchars($r['alasan']); ?></td>
            <td><?php echo htmlspecialchars($r['nama_admin']); ?></td>
         </tr>
         <?php endforeach; ?>
      </tbody>
   </table>
</div>
<?php else: ?>
<div class="alert alert-warning" style="text-align:center; padding:28px;">
   <img class="kosong" src="../assets/img/maskot/avatar.webp" alt="">
   Belum ada suara yang direset.
</div>
<?php endif; ?>
