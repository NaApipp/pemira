<?php defined('BASEPATH') or die("No Access Allowed"); ?>

<main>
   <section class="depan">
      <div class="lebar depan__isi">
         <div class="depan__teks">
            <span class="org-lencana"><?php echo e($orgInfo['nama']); ?></span>
            <h1>Satu kelingking, satu suara</h1>
            <p>Pemilihan raya <?php echo e($orgInfo['jabatan']); ?> (<?php echo e($orgInfo['panjang']); ?>), periode <?php echo e($periode); ?>.</p>
         </div>

         <div class="depan__panggung">
            <p class="balon<?php echo $alert !== null ? ' balon--salah' : ''; ?>" data-balon role="<?php echo $alert !== null ? 'alert' : 'status'; ?>">
               <?php if ($alert !== null): ?>
                  <strong><?php echo e($alert['title']); ?></strong>
                  <?php echo e($alert['message']); ?>
               <?php else: ?>
                  Kelingkingku masih bersih. Masukkan NIM-mu untuk masuk ke bilik suara <?php echo e($orgInfo['nama']); ?>.
               <?php endif; ?>
            </p>
            <?php tampil_maskot(false, [
               'Caranya: masukkan NIM, pilih satu kandidat ' . $orgInfo['nama'] . ', lalu tahan tombol sampai kelingking bertinta.',
               'Satu NIM bisa memilih 1x di BEM dan 1x di HIMA sesuai fakultasnya.',
               'Pilihanmu disimpan terenkripsi dan tidak ditampilkan ke panitia.',
               'NIM bermasalah atau belum terdaftar? Hubungi panitia di meja DPM.',
            ]); ?>
         </div>

         <form action="<?php echo e(org_url($org)); ?>" method="post" class="masuk masuk--tunggal" data-loading-form>
            <div class="masuk__isian">
               <label for="nim-input">NIM</label>
               <input id="nim-input" type="text" name="nis" inputmode="numeric" pattern="[0-9aA]*" maxlength="25"
                  placeholder="Contoh: 21010045" value="<?php echo e($lastNis); ?>" autocomplete="off" required
                  <?php if ($alert !== null) echo 'aria-invalid="true"'; ?>>
            </div>
            <button type="submit" name="submit" value="Login" class="btn btn--kuning btn--besar" data-loading-text="Memeriksa...">
               <span data-btn-label>Masuk bilik suara <?php echo e($orgInfo['nama']); ?></span>
            </button>
         </form>
      </div>
   </section>

   <section class="lebar info">
      <div class="hadir">
         <h2><span data-countup="<?php echo (int)$stats['suara_masuk']; ?>"><?php echo (int)$stats['suara_masuk']; ?></span> dari <?php echo (int)$stats['pemilih']; ?> pemilih <?php echo e($orgInfo['nama']); ?> sudah mencoblos</h2>
         <div class="hadir__bar" role="img" aria-label="Partisipasi <?php echo (int)$stats['partisipasi']; ?> persen"><span style="inline-size: <?php echo (int)$stats['partisipasi']; ?>%"></span></div>
         <p>Partisipasi <?php echo (int)$stats['partisipasi']; ?>%, dengan <?php echo (int)$stats['kandidat']; ?> kandidat di surat suara <?php echo e($orgInfo['nama']); ?>.</p>
      </div>
      <div class="tanya">
         <details>
            <summary>Saya tidak bisa masuk di area <?php echo e($orgInfo['nama']); ?></summary>
            <p>Pastikan NIM sesuai KTM dan kamu membuka link yang benar. <?php echo $org === 'bem' ? 'Semua mahasiswa aktif berhak memilih di BEM.' : 'Area ' . e($orgInfo['nama']) . ' khusus untuk mahasiswa jurusan/fakultas terkait (' . e($orgInfo['deskripsi']) . ').'; ?> Jika masih ditolak, hubungi meja panitia DPM.</p>
         </details>
         <details>
            <summary>Apakah satu NIM bisa memilih BEM dan HIMA?</summary>
            <p>Ya. Setiap mahasiswa aktif memiliki 2 hak suara: 1 kali di <a href="<?php echo e(org_url('bem')); ?>">/bem</a> dan 1 kali di HIMA sesuai fakultasnya.</p>
         </details>
         <details>
            <summary>Apakah pilihan saya rahasia?</summary>
            <p>Panitia hanya melihat apakah kamu sudah memilih atau belum pada tiap organisasi, bukan kandidat yang kamu pilih. Pilihanmu disimpan terenkripsi.</p>
         </details>
      </div>
   </section>
</main>
