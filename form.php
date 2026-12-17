<?php defined('BASEPATH') or die("No Access Allowed"); ?>

<main>
   <section class="depan">
      <div class="lebar depan__isi">
         <div class="depan__teks">
            <h1>Satu kelingking, satu suara</h1>
            <p>Pemilihan raya ketua dan wakil ketua mahasiswa Polifurneka, periode <?php echo e($periode); ?>.</p>
         </div>

         <div class="depan__panggung">
            <p class="balon<?php echo $alert !== null ? ' balon--salah' : ''; ?>" data-balon role="<?php echo $alert !== null ? 'alert' : 'status'; ?>">
               <?php if ($alert !== null): ?>
                  <strong><?php echo e($alert['title']); ?></strong>
                  <?php echo e($alert['message']); ?>
               <?php else: ?>
                  Kelingkingku masih bersih. Masukkan NIM dan tanggal lahirmu, kita mulai.
               <?php endif; ?>
            </p>
            <?php tampil_maskot(false, [
               'Caranya: masukkan NIM dan tanggal lahir, pilih satu pasangan, lalu tahan tombol sampai kelingking bertinta.',
               'Satu NIM hanya bisa memilih satu kali, jadi pilih sendiri, jangan diwakilkan.',
               'Pilihanmu disimpan terenkripsi dan tidak ditampilkan ke panitia.',
               'Data tanggal lahirmu salah? Panitia bisa membetulkannya di meja DPM.',
            ]); ?>
         </div>

         <form action="./" method="post" class="masuk" data-loading-form>
            <div class="masuk__isian">
            <label for="nim-input">NIM</label>
            <input id="nim-input" type="text" name="nis" inputmode="numeric" maxlength="25"
               placeholder="Contoh: 21010045" value="<?php echo e($lastNis); ?>" autocomplete="off" required
               <?php if ($alert !== null) echo 'aria-invalid="true"'; ?>>
            </div>
            <div class="masuk__isian">
            <label for="lahir-input">Tanggal lahir</label>
            <input id="lahir-input" type="text" name="lahir" inputmode="numeric" maxlength="10" placeholder="31-12-2003"
               autocomplete="off" required
               <?php if ($alert !== null) echo 'aria-invalid="true"'; ?>>
            </div>
            <button type="submit" name="submit" value="Login" class="btn btn--kuning btn--besar" data-loading-text="Memeriksa...">
               <span data-btn-label>Masuk bilik suara</span>
            </button>
         </form>
      </div>
   </section>

   <section class="lebar info">
      <div class="hadir">
         <h2><span data-countup="<?php echo (int)$stats['suara_masuk']; ?>"><?php echo (int)$stats['suara_masuk']; ?></span> dari <?php echo (int)$stats['pemilih']; ?> pemilih sudah mencoblos</h2>
         <div class="hadir__bar" role="img" aria-label="Partisipasi <?php echo (int)$stats['partisipasi']; ?> persen"><span style="inline-size: <?php echo (int)$stats['partisipasi']; ?>%"></span></div>
         <p>Partisipasi <?php echo (int)$stats['partisipasi']; ?>%, dengan <?php echo (int)$stats['kandidat']; ?> pasangan calon di surat suara.</p>
      </div>
      <div class="tanya">
         <details>
            <summary>Saya tidak bisa masuk</summary>
            <p>Pastikan NIM sama dengan KTM dan tanggal lahir ditulis hari, bulan, tahun. Setelah 5 kali salah, NIM dikunci sampai besok. Panitia DPM bisa membukanya kalau kamu datang dengan KTM.</p>
         </details>
         <details>
            <summary>Apakah pilihan saya rahasia?</summary>
            <p>Panitia melihat siapa yang sudah memilih dan jam berapa, tetapi halaman panitia tidak menampilkan siapa yang dipilih. Pilihanmu disimpan terenkripsi, dan hanya dipakai sistem kalau suaramu perlu dibatalkan.</p>
         </details>
         <details>
            <summary>Bisa ganti pilihan?</summary>
            <p>Tidak bisa sendiri setelah suara terkirim. Kalau ada kendala, lapor ke panitia. Panitia bisa membatalkan suaramu supaya kamu memilih lagi, dan pembatalannya tercatat.</p>
         </details>
      </div>
   </section>
</main>
