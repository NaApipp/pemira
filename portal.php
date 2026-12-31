<?php
defined('BASEPATH') or die("No Access Allowed");

$base = app_base_path();
$orgs = org_semua();
$orgStats = [];
foreach ($orgs as $kode => $info) {
   $orgStats[$kode] = ['kandidat' => 0, 'suara' => 0, 'pemilih' => 0];
}

try {
   if (!isset($con)) {
      @include(__DIR__ . '/include/connection.php');
   }
   if (isset($con) && $con instanceof mysqli && !$con->connect_error) {
      require_once __DIR__ . '/include/masuk.php';

      $stK = $con->prepare("SELECT kandidat_for, COUNT(*) FROM t_kandidat WHERE periode = ? GROUP BY kandidat_for");
      if ($stK) {
         $stK->bind_param('s', $periode);
         $stK->execute();
         $stK->bind_result($kf, $cnt);
         while ($stK->fetch()) {
            if (isset($orgStats[$kf])) {
               $orgStats[$kf]['kandidat'] = (int)$cnt;
            }
         }
         $stK->close();
      }

      $stB = $con->prepare("SELECT COUNT(*) FROM t_pemilih WHERE periode = ? AND pilihan_bem IS NOT NULL");
      if ($stB) {
         $stB->bind_param('s', $periode);
         $stB->execute();
         $stB->bind_result($cntB);
         if ($stB->fetch()) {
            $orgStats['bem']['suara'] = (int)$cntB;
         }
         $stB->close();
      }

      $stH = $con->prepare("SELECT hima_org, COUNT(*) FROM t_pemilih WHERE periode = ? AND pilihan_hima IS NOT NULL AND hima_org IS NOT NULL GROUP BY hima_org");
      if ($stH) {
         $stH->bind_param('s', $periode);
         $stH->execute();
         $stH->bind_result($ho, $cntH);
         while ($stH->fetch()) {
            if (isset($orgStats[$ho])) {
               $orgStats[$ho]['suara'] = (int)$cntH;
            }
         }
         $stH->close();
      }

      foreach ($orgs as $kode => $_) {
         $orgStats[$kode]['pemilih'] = jumlah_pemilih($con, $periode, $kode);
      }
   }
} catch (Throwable $e) {
   // Fallback aman ke statistik 0 bila database belum siap
}
?>
<main>
   <section class="depan">
      <div class="lebar depan__isi" style="min-height: min(32rem, calc(100dvh - 10rem));">
         <div class="depan__teks">
            <span class="org-lencana">Portal Pemilihan Raya</span>
            <h1>Satu NIM, dua suara</h1>
            <p>Setiap mahasiswa aktif Polifurneka berhak memilih <strong>1 kali untuk BEM</strong> dan <strong>1 kali untuk HIMA</strong> sesuai fakultas atau jurusannya pada periode <?php echo e($periode); ?>.</p>
         </div>

         <div class="depan__panggung">
            <p class="balon" data-balon role="status">
               Pilih link organisasi di bawah sesuai hak pilihmu: BEM dan satu HIMA fakultasmu.
            </p>
            <?php tampil_maskot(false, [
               'Setiap mahasiswa memilih di 2 bilik: BEM dan HIMA jurusannya.',
               'Mahasiswa Teknik memilih di BEM dan HIMATEKSIF.',
               'Mahasiswa Sistem Informasi memilih di BEM dan HIMASIF.',
               'Mahasiswa Desain Furnitur memilih di BEM dan HIMADEF.',
            ]); ?>
         </div>
      </div>
   </section>

   <section class="lebar portal-bagian" aria-labelledby="portal-judul">
      <h2 id="portal-judul" class="portal-judul">Pilih Bilik Suara Organisasi</h2>
      <p class="portal-sub">Masuk menggunakan NIM masing-masing pada area voting di bawah ini.</p>

      <div class="portal-grid">
         <?php foreach ($orgs as $kode => $info):
            $st = $orgStats[$kode];
            $pct = $st['pemilih'] > 0 ? min(100, round(($st['suara'] / $st['pemilih']) * 100)) : 0;
         ?>
         <article class="portal-kartu">
            <span class="portal-kartu__tag">/<?php echo e(org_slug($kode)); ?></span>
            <h3><?php echo e($info['nama']); ?></h3>
            <p><strong><?php echo e($info['panjang']); ?></strong><br><?php echo e($info['deskripsi']); ?></p>
            <div class="portal-kartu__meta">
               <span><?php echo (int)$st['kandidat']; ?> kandidat</span>
               <span><?php echo (int)$st['suara']; ?> / <?php echo (int)$st['pemilih']; ?> suara (<?php echo (int)$pct; ?>%)</span>
            </div>
            <a href="<?php echo e(org_url($kode)); ?>" class="btn btn--kuning">Masuk ke <?php echo e($info['nama']); ?></a>
         </article>
         <?php endforeach; ?>
      </div>
   </section>
</main>
