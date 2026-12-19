<?php
if (!isset($_SESSION['id_admin'])) {
   header('Location: ./');
   exit;
}

require_once __DIR__ . '/partisipasi.php';

$periode = periode_aktif();
$data = [
   'total' => 0,
   'sudah' => 0,
   'persen' => 0,
   'orgs' => [],
];
try {
   $data = ambil_partisipasi($con, $periode);
} catch (Throwable $e) {
   error_log('Dashboard monitoring error: ' . $e->getMessage());
}

$totalKandidat = 0;
try {
   $stmtK = @$con->prepare("SELECT COUNT(*) FROM t_kandidat WHERE periode = ?");
   if ($stmtK) {
      $stmtK->bind_param('s', $periode);
      $stmtK->execute();
      $stmtK->bind_result($cntK);
      if ($stmtK->fetch()) {
         $totalKandidat = (int)$cntK;
      }
      $stmtK->close();
   }
} catch (Throwable $e) {
   $totalKandidat = 0;
}

$siap = $totalKandidat >= 1 && $data['total'] > 0;
?>
<div class="pantau" data-pantau data-awal="<?php echo htmlspecialchars(json_encode($data), ENT_QUOTES); ?>">
   <div class="takar">
      <p class="takar__balon" data-pantau-balon role="status">
         <?php echo $siap ? 'Aku berwarna penuh kalau semua pemilih BEM sudah mencoblos.' : 'Isi kandidat dan pemilih dulu, baru aku bisa bekerja.'; ?>
      </p>
      <button type="button" class="takar__maskot" data-pantau-maskot aria-label="Maskot. Tekan untuk ringkasan partisipasi.">
         <img class="takar__pudar" src="../assets/img/maskot/penuh.webp" alt="">
         <img class="takar__warna" src="../assets/img/maskot/penuh.webp" alt="" data-pantau-warna>
         <span class="takar__garis" data-pantau-garis><b data-pantau-persen><?php echo $data['persen']; ?>%</b></span>
      </button>
   </div>

   <div class="pantau__isi">
      <h2><span data-pantau-sudah><?php echo $data['sudah']; ?></span> dari <span data-pantau-total><?php echo $data['total']; ?></span> pemilih sudah mencoblos BEM</h2>
      <p class="pantau__sub">Periode <?php echo htmlspecialchars($periode); ?>, <?php echo (int)$totalKandidat; ?> total kandidat di 4 organisasi. <span data-pantau-waktu></span></p>

      <h3>Partisipasi per organisasi</h3>
      <p class="pantau__sub">Yang paling rendah ada di atas. Klik organisasi untuk melihat perolehan suaranya.</p>
      <ul class="kelas-bar" data-pantau-orgs>
         <?php foreach ($data['orgs'] as $o): ?>
            <li>
               <a href="?page=perolehan&amp;org=<?php echo urlencode($o['id']); ?>" data-org="<?php echo htmlspecialchars($o['id']); ?>">
                  <span class="kelas-bar__nama"><?php echo htmlspecialchars($o['nama']); ?></span>
                  <span class="kelas-bar__jalur"><span style="width: <?php echo $o['persen']; ?>%"></span></span>
                  <span class="kelas-bar__angka"><?php echo $o['sudah'] . ' / ' . $o['total']; ?></span>
               </a>
            </li>
         <?php endforeach; ?>
      </ul>

      <div class="pantau__aksi">
         <a href="?page=perolehan" class="btn btn-primary">Lihat perolehan suara</a>
         <a href="?page=user&amp;action=tambah" class="btn btn-default">Tambah pemilih</a>
         <a href="?page=kandidat&amp;action=tambah" class="btn btn-default">Tambah kandidat</a>
      </div>
   </div>
</div>
