<?php
defined('BASEPATH') or die("No Access Allowed");

$receipt = $_SESSION['vote_receipt'] ?? null;
unset($_SESSION['vote_receipt']);
?>
<main class="selesai">
   <div class="lebar selesai__isi">
      <?php if ($receipt): ?>
         <div class="selesai__teks">
            <h1>Suaramu sudah masuk</h1>
            <p>Terima kasih sudah ikut menentukan ketua dan wakil ketua mahasiswa. Hak pilihmu untuk periode ini sudah terpakai.</p>
            <dl class="bukti">
               <div><dt>Kode bukti</dt><dd><?php echo e($receipt['kode']); ?></dd></div>
               <div><dt>Periode</dt><dd><?php echo e($receipt['periode']); ?></dd></div>
               <div><dt>Waktu</dt><dd><?php echo e($receipt['timestamp']); ?></dd></div>
            </dl>
            <a href="./index.php" class="btn btn--kuning btn--besar">Selesai</a>
         </div>
         <div class="depan__panggung" data-rayakan>
            <p class="balon" data-balon role="status">Lihat, kelingkingku sudah bertinta. Ajak teman sekelasmu juga!</p>
            <?php tampil_maskot(true, [
               'Simpan kode buktinya kalau perlu. Halaman ini hanya tampil sekali.',
               'Hasil pemilihan akan diumumkan oleh panitia.',
            ]); ?>
         </div>
      <?php else: ?>
         <div class="selesai__teks">
            <h1>Bukti hanya tampil sekali</h1>
            <p>Mau memastikan suaramu sudah masuk? Masukkan NIM dan tanggal lahirmu di halaman depan. Kalau sudah tercatat, maskot akan memberi tahu.</p>
            <a href="./index.php" class="btn btn--kuning btn--besar">Ke halaman depan</a>
         </div>
         <div class="depan__panggung"><?php tampil_maskot(false); ?></div>
      <?php endif; ?>
   </div>
</main>
