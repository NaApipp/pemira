<?php
defined('BASEPATH') or die("No access direct allowed");

require_once __DIR__ . '/organisasi.php';
date_default_timezone_set('Asia/Jakarta');

/** Escape pendek untuk output HTML. */
function e($v) {
   return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

/** URL file aset tanpa cache-busting (untuk gambar statis). */
function aset_url(string $path): string {
   return app_base_path() . '/assets/' . ltrim($path, '/');
}

/** Versi file supaya browser mengambil CSS/JS terbaru setelah diubah. */
function aset($path) {
   $path = ltrim($path, '/');
   $file = dirname(__DIR__) . '/assets/' . $path;
   return app_base_path() . '/assets/' . $path . '?v=' . (is_file($file) ? filemtime($file) : 1);
}

/** Misi dipisah per baris; satu baris saja tetap jadi paragraf. */
function daftar_misi($misi) {
   $butir = array_values(array_filter(array_map('trim', preg_split('/\R/', (string)$misi))));
   if (count($butir) < 2) {
      return '<p>' . nl2br(e($misi)) . '</p>';
   }
   return '<ul class="misi"><li>' . implode('</li><li>', array_map('e', $butir)) . '</li></ul>';
}

function tampil_kepala($judul) { ?>
<!DOCTYPE html>
<html lang="id">
<head>
   <meta charset="utf-8">
   <meta name="viewport" content="width=device-width, initial-scale=1">
   <title><?php echo e($judul); ?></title>
   <link rel="icon" type="image/webp" href="<?php echo e(aset_url('img/maskot/avatar.webp')); ?>">
   <link rel="preconnect" href="https://fonts.googleapis.com">
   <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
   <link href="https://fonts.googleapis.com/css2?family=Sofia+Sans+Extra+Condensed:wght@800;900&family=Sofia+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
   <script>
      (() => {
         const saved = localStorage.getItem('pemira-theme');
         document.documentElement.setAttribute('data-theme', saved === 'light' || saved === 'dark'
            ? saved
            : (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light'));
      })();
   </script>
   <link rel="stylesheet" href="<?php echo e(aset('css/pemira.css')); ?>">
</head>
<?php }

/** Header halaman. $aksi berisi HTML tautan tambahan yang sudah aman. */
function tampil_header($href, $sub, $aksi = '') { ?>
   <header class="kop">
      <div class="lebar kop__isi">
         <a href="<?php echo e($href); ?>" class="merek">
            <img src="<?php echo e(aset_url('img/logopemira.png')); ?>" alt="" width="44" height="44">
            <span><strong>Pemira Polifurneka</strong><small><?php echo e($sub); ?></small></span>
         </a>
         <div class="kop__aksi">
            <?php echo $aksi; ?>
            <button type="button" class="btn btn--ikon" data-theme-toggle aria-label="Ganti tema warna">
               <svg class="ikon-bulan" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" aria-hidden="true"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/></svg>
               <svg class="ikon-surya" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M6.3 17.7l-1.4 1.4M19.1 4.9l-1.4 1.4"/></svg>
            </button>
         </div>
      </div>
   </header>
<?php }

/**
 * Maskot berlapis (tangan, badan, kepala) supaya bisa bergerak.
 * $bertinta = true hanya setelah suara tersimpan.
 */
function tampil_maskot($bertinta = false, $tips = []) { ?>
   <button type="button" class="maskot<?php echo $bertinta ? ' is-bertinta' : ''; ?>" data-maskot data-tips="<?php echo e(json_encode($tips, JSON_UNESCAPED_UNICODE)); ?>" aria-label="Maskot Pemira. Tekan untuk tips.">
      <img class="maskot__tangan maskot__tangan--bersih" src="<?php echo e(aset_url('img/maskot/tangan-bersih.webp')); ?>" alt="">
      <img class="maskot__tangan maskot__tangan--tinta" src="<?php echo e(aset_url('img/maskot/tangan-tinta.webp')); ?>" alt="">
      <img class="maskot__badan" src="<?php echo e(aset_url('img/maskot/badan.webp')); ?>" alt="">
      <img class="maskot__kepala" src="<?php echo e(aset_url('img/maskot/kepala.webp')); ?>" alt="">
   </button>
<?php }

/** Dialog konfirmasi: tahan tombol sampai kelingking bertinta, baru suara terkirim. */
function tampil_dialog_pilih($periode, $csrf, array $orgInfo) { ?>
   <dialog id="voteConfirmDialog" class="dialog-pilih" closedby="any" aria-labelledby="confirm-title">
      <div class="celup" aria-hidden="true">
         <img src="<?php echo e(aset_url('img/maskot/celup-bersih.webp')); ?>" alt="">
         <img class="celup__tinta" src="<?php echo e(aset_url('img/maskot/celup-tinta.webp')); ?>" alt="">
      </div>
      <div class="dialog__isi">
         <h2 id="confirm-title">Kirim suara untuk pasangan ini?</h2>
         <div class="pilihan">
            <img src="<?php echo e(aset_url('img/default.png')); ?>" alt="" data-confirm-foto>
            <div>
               <strong data-confirm-nama></strong>
               <span><span data-confirm-nomor></span>, <?php echo e($orgInfo['nama']); ?> periode <?php echo e($periode); ?></span>
            </div>
         </div>
         <p>Setelah terkirim, kamu tidak bisa mengubahnya sendiri.</p>
         <form action="<?php echo e(org_url($orgInfo['kode'], 'submit')); ?>" method="post" data-tahan-form>
            <input type="hidden" name="id_kandidat" value="" data-confirm-id>
            <input type="hidden" name="csrf_token" value="<?php echo e($csrf); ?>">
            <button type="submit" name="submit_vote" value="1" class="btn btn--tinta btn--besar" data-tahan aria-describedby="tahan-info">
               <span data-btn-label>Tahan untuk kirim suara</span>
            </button>
            <button type="button" class="btn btn--garis btn--besar" data-dialog-close autofocus>Periksa lagi</button>
            <p id="tahan-info" class="tahan-info" role="status" data-tahan-info>Tekan dan tahan sampai kelingking bertinta.</p>
         </form>
      </div>
   </dialog>
<?php }

function tampil_kaki() { ?>
   <footer class="kaki">
      <div class="lebar kaki__isi">
         <span>Komisi Pemilihan Raya dan DPM Polifurneka, Kendal. <?php echo date('Y'); ?></span>
         <span class="kaki__logo">
            <img src="<?php echo e(aset_url('img/logopemira.png')); ?>" alt="Komisi Pemilihan Raya" loading="lazy">
            <img src="<?php echo e(aset_url('img/DPM.png')); ?>" alt="DPM Polifurneka" loading="lazy">
            <img src="<?php echo e(aset_url('img/poltek2.png')); ?>" alt="Politeknik Industri Furnitur dan Pengolahan Kayu" loading="lazy">
         </span>
      </div>
   </footer>
   <script src="<?php echo e(aset('js/pemira.js')); ?>" defer></script>
</body>
</html>
<?php }
