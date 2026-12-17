<?php
defined('BASEPATH') or die("No Access Allowed");

$receipt = $_SESSION['vote_receipt'][$org] ?? null;
unset($_SESSION['vote_receipt'][$org]);
$otherOrgInfo = (!empty($receipt['other_org']) && org_valid($receipt['other_org']))
   ? org_info($receipt['other_org'])
   : null;
?>
<main class="selesai">
   <div class="lebar selesai__isi">
      <?php if ($receipt): ?>
         <div class="selesai__teks">
            <span class="org-lencana"><?php echo e($receipt['org_nama']); ?></span>
            <h1>Suaramu sudah masuk</h1>
            <p>Terima kasih sudah ikut menentukan pemimpin <?php echo e($receipt['org_nama']); ?>. Hak pilihmu untuk <?php echo e($receipt['org_nama']); ?> pada periode ini sudah terpakai.</p>
            <dl class="bukti">
               <div><dt>Organisasi</dt><dd><?php echo e($receipt['org_nama']); ?></dd></div>
               <div><dt>Kode bukti</dt><dd><?php echo e($receipt['kode']); ?></dd></div>
               <div><dt>Periode</dt><dd><?php echo e($receipt['periode']); ?></dd></div>
               <div><dt>Waktu</dt><dd><?php echo e($receipt['timestamp']); ?></dd></div>
            </dl>
            <div class="selesai__aksi">
               <?php if ($otherOrgInfo): ?>
                  <a href="<?php echo e(org_url($otherOrgInfo['kode'])); ?>" class="btn btn--tinta btn--besar">Lanjut pilih <?php echo e($otherOrgInfo['nama']); ?></a>
               <?php endif; ?>
               <a href="<?php echo e(org_url($org)); ?>" class="btn btn--kuning btn--besar">Selesai</a>
            </div>
         </div>
         <div class="depan__panggung" data-rayakan>
            <p class="balon" data-balon role="status">
               <?php if ($otherOrgInfo): ?>
                  Suara <?php echo e($receipt['org_nama']); ?> sudah tercatat! Kamu juga masih bisa memilih di <?php echo e($otherOrgInfo['nama']); ?>.
               <?php else: ?>
                  Lihat, kelingkingku sudah bertinta. Ajak temanmu juga!
               <?php endif; ?>
            </p>
            <?php tampil_maskot(true, [
               'Simpan kode buktinya kalau perlu. Halaman ini hanya tampil sekali.',
               'Hasil pemilihan akan diumumkan oleh panitia.',
            ]); ?>
         </div>
      <?php else: ?>
         <div class="selesai__teks">
            <span class="org-lencana"><?php echo e($orgInfo['nama']); ?></span>
            <h1>Bukti hanya tampil sekali</h1>
            <p>Mau memastikan suaramu untuk <?php echo e($orgInfo['nama']); ?> sudah masuk? Masukkan NIM-mu di halaman depan <?php echo e($orgInfo['nama']); ?>. Kalau sudah tercatat, maskot akan memberi tahu.</p>
            <a href="<?php echo e(org_url($org)); ?>" class="btn btn--kuning btn--besar">Ke halaman depan <?php echo e($orgInfo['nama']); ?></a>
         </div>
         <div class="depan__panggung"><?php tampil_maskot(false); ?></div>
      <?php endif; ?>
   </div>
</main>
