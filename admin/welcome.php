<?php
if (!isset($_SESSION['id_admin'])) {
   header('Location: ./');
   exit;
}

require_once __DIR__ . '/partisipasi.php';

$periode = date('Y') . '/' . (date('Y') + 1);
$data    = ambil_partisipasi($con, $periode);

$stmtK = $con->prepare("SELECT COUNT(*) FROM t_kandidat WHERE periode = ?");
$stmtK->bind_param('s', $periode);
$stmtK->execute();
$stmtK->bind_result($totalKandidat);
$stmtK->fetch();
$stmtK->close();

$siap = $totalKandidat >= 1 && $data['total'] > 0;
?>
<div class="pantau" data-pantau data-awal="<?php echo htmlspecialchars(json_encode($data), ENT_QUOTES); ?>">
   <div class="takar">
      <p class="takar__balon" data-pantau-balon role="status">
         <?php echo $siap ? 'Aku berwarna penuh kalau semua sudah memilih.' : 'Isi kandidat dan pemilih dulu, baru aku bisa bekerja.'; ?>
      </p>
      <button type="button" class="takar__maskot" data-pantau-maskot aria-label="Maskot. Tekan untuk ringkasan partisipasi.">
         <img class="takar__pudar" src="../assets/img/maskot/penuh.webp" alt="">
         <img class="takar__warna" src="../assets/img/maskot/penuh.webp" alt="" data-pantau-warna>
         <span class="takar__garis" data-pantau-garis><b data-pantau-persen><?php echo $data['persen']; ?>%</b></span>
      </button>
   </div>

   <div class="pantau__isi">
      <h2><span data-pantau-sudah><?php echo $data['sudah']; ?></span> dari <span data-pantau-total><?php echo $data['total']; ?></span> pemilih sudah mencoblos</h2>
      <p class="pantau__sub">Periode <?php echo htmlspecialchars($periode); ?>, <?php echo (int)$totalKandidat; ?> kandidat di surat suara. <span data-pantau-waktu></span></p>

      <h3>Partisipasi per kelas</h3>
      <?php if (count($data['kelas']) > 0): ?>
         <p class="pantau__sub">Yang paling rendah ada di atas. Tekan kelas untuk melihat siapa yang belum memilih.</p>
         <ul class="kelas-bar" data-pantau-kelas>
            <?php foreach ($data['kelas'] as $k): ?>
               <li>
                  <a href="?page=user&amp;kelas=<?php echo urlencode($k['id']); ?>" data-kelas="<?php echo htmlspecialchars($k['id']); ?>">
                     <span class="kelas-bar__nama"><?php echo htmlspecialchars($k['nama']); ?></span>
                     <span class="kelas-bar__jalur"><span style="width: <?php echo $k['persen']; ?>%"></span></span>
                     <span class="kelas-bar__angka"><?php echo $k['sudah'] . ' / ' . $k['total']; ?></span>
                  </a>
               </li>
            <?php endforeach; ?>
         </ul>
      <?php else: ?>
         <p class="pantau__sub">Belum ada pemilih aktif yang terhubung ke kelas.</p>
      <?php endif; ?>

      <div class="pantau__aksi">
         <a href="?page=perolehan" class="btn btn-primary">Lihat perolehan suara</a>
         <a href="?page=user&amp;action=tambah" class="btn btn-default">Tambah pemilih</a>
         <a href="?page=kandidat&amp;action=tambah" class="btn btn-default">Tambah kandidat</a>
      </div>
   </div>
</div>
