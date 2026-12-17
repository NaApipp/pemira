<?php
define("BASEPATH", dirname(__FILE__));
require('./include/sesi.php');
require('./include/tampilan.php');
mulai_sesi();

$org = strtolower(trim((string)($_GET['org'] ?? '')));
if (!org_valid($org)) {
   header('Location: ' . app_base_path() . '/');
   exit;
}

if (!isset($_SESSION['pemilih'][$org]['nim'])) {
   header('Location: ' . org_url($org));
   exit;
}

if (empty($_SESSION['pemilih'][$org]['csrf'])) {
   $_SESSION['pemilih'][$org]['csrf'] = bin2hex(random_bytes(32));
}

require('./include/connection.php');

$orgInfo = org_info($org);
$periode = periode_aktif();
$voterId = $_SESSION['pemilih'][$org]['nim'];
$base    = app_base_path();

// Ambil info pemilih terbaru dari database dan pastikan belum memilih di organisasi ini
$voterName = $_SESSION['pemilih'][$org]['nama'] ?? $voterId;
$voterFakultas = $_SESSION['pemilih'][$org]['fakultas'] ?? '';
$uStmt = $con->prepare(
   "SELECT u.fullname, u.fakultas, u.pemilih, p.pilihan_bem IS NOT NULL, p.pilihan_hima IS NOT NULL
    FROM t_user u
    LEFT JOIN t_pemilih p ON p.nis = u.id_user AND p.periode = ?
    WHERE u.id_user = ? LIMIT 1"
);
if ($uStmt) {
   $uStmt->bind_param('ss', $periode, $voterId);
   $uStmt->execute();
   $uStmt->bind_result($vName, $vFak, $vAktif, $sudahBem, $sudahHima);
   if ($uStmt->fetch()) {
      $sudahOrg = ($org === 'bem') ? ((int)$sudahBem > 0) : ((int)$sudahHima > 0);
      if ($vAktif !== 'Y' || !user_boleh_org($vFak, $org) || $sudahOrg) {
         $uStmt->close();
         unset($_SESSION['pemilih'][$org]);
         header('Location: ' . org_url($org));
         exit;
      }
      $voterName     = $vName ?: $voterId;
      $voterFakultas = $vFak ?: '';
   } else {
      $uStmt->close();
      unset($_SESSION['pemilih'][$org]);
      header('Location: ' . org_url($org));
      exit;
   }
   $uStmt->close();
}

// Ambil daftar kandidat untuk organisasi dan periode aktif
$candidates = [];
$sql = $con->prepare("SELECT id_kandidat, nama_calon, foto, visi, misi, suara, periode FROM t_kandidat WHERE periode = ? AND kandidat_for = ? ORDER BY id_kandidat ASC");
if ($sql) {
   $sql->bind_param('ss', $periode, $org);
   $sql->execute();
   $sql->bind_result($id, $nama, $foto, $visi, $misi, $suara, $per);
   while ($sql->fetch()) {
      $imgPath = $base . '/assets/img/kandidat/' . $foto;
      if ($foto === '' || !is_file(__DIR__ . '/assets/img/kandidat/' . $foto)) {
         $imgPath = $base . '/assets/img/default.png';
      }
      $candidates[] = [
         'id'      => $id,
         'nama'    => $nama,
         'foto'    => $imgPath,
         'visi'    => $visi,
         'misi'    => $misi,
         'periode' => $per,
      ];
   }
   $sql->close();
}

$jumlah = count($candidates);
$subKet = label_fakultas($voterFakultas);
$aksi   = '<span class="kop__nama">' . e($voterName) . ($subKet !== '-' ? '<small>' . e($subKet) . '</small>' : '') . '</span>'
        . '<a href="' . e(org_url($org, 'logout')) . '" class="btn btn--garis btn--kecil">Keluar</a>';

tampil_kepala('Bilik suara ' . $orgInfo['nama'] . ', Pemira Polifurneka');
?>
<body>
   <?php tampil_header(org_url($org, 'vote'), 'Bilik suara ' . $orgInfo['nama'] . ' ' . $periode, $aksi); ?>

   <main>
      <section class="pita">
         <div class="lebar pita__isi">
            <div class="pita__teks">
               <span class="org-lencana"><?php echo e($orgInfo['nama']); ?></span>
               <h1>Kenali dulu, baru pilih</h1>
               <p>Ada <?php echo $jumlah; ?> kandidat <?php echo e($orgInfo['jabatan']); ?>. Baca visi dan misinya, lalu pilih satu.</p>
               <?php if ($jumlah >= 2): ?>
                  <button type="button" class="btn btn--kuning" data-compare-trigger>Bandingkan visi dan misi</button>
               <?php endif; ?>
            </div>
            <div class="pita__panggung">
               <?php if (isset($_GET['gagal'])): ?>
                  <p class="balon balon--kanan balon--salah" data-balon role="alert"><strong>Suara belum terkirim</strong> Coba pilih sekali lagi. Kalau tetap gagal, lapor ke panitia.</p>
               <?php else: ?>
                  <p class="balon balon--kanan" data-balon role="status">Hai, <?php echo e(strtok($voterName, ' ')); ?>. Ini bilik suara <?php echo e($orgInfo['nama']); ?>, silakan tentukan pilihanmu.</p>
               <?php endif; ?>
               <?php tampil_maskot(false, [
                  'Aku netral. Pilihan sepenuhnya di tanganmu.',
                  'Tombol Bandingkan menampilkan semua visi dan misi berdampingan.',
                  'Salah tekan Pilih? Tenang, masih ada konfirmasi sebelum suara terkirim.',
                  'Pilihanmu disimpan terenkripsi dan tidak ditampilkan ke panitia.',
               ]); ?>
            </div>
         </div>
      </section>

      <div class="lebar">
         <?php if ($jumlah > 0): ?>
            <section class="surat" aria-labelledby="surat-judul">
               <h2 id="surat-judul" class="surat__judul">Surat suara <?php echo e($orgInfo['jabatan']); ?>, periode <?php echo e($periode); ?></h2>
               <div class="surat__kolom">
                  <?php foreach ($candidates as $idx => $c): $no = $idx + 1; ?>
                     <article class="paslon" data-paslon="<?php echo $no; ?>">
                        <div class="paslon__foto">
                           <span class="paslon__no"><span class="sr-only">Nomor </span><?php echo $no; ?></span>
                           <img src="<?php echo e($c['foto']); ?>" alt="Foto <?php echo e($c['nama']); ?>" loading="<?php echo $idx < 3 ? 'eager' : 'lazy'; ?>">
                        </div>
                        <h3><?php echo e($c['nama']); ?></h3>
                        <p class="paslon__visi"><?php echo e($c['visi']); ?></p>
                        <div class="paslon__aksi">
                           <a href="<?php echo e(org_url($org, 'detail?id=' . (int)$c['id'])); ?>" class="btn btn--garis">Baca visi dan misi</a>
                           <button type="button" class="btn btn--tinta" data-vote-trigger
                              data-id="<?php echo (int)$c['id']; ?>"
                              data-nomor="Nomor <?php echo $no; ?>"
                              data-nama="<?php echo e($c['nama']); ?>"
                              data-foto="<?php echo e($c['foto']); ?>">Pilih nomor <?php echo $no; ?></button>
                        </div>
                     </article>
                  <?php endforeach; ?>
               </div>
            </section>
         <?php else: ?>
            <section class="surat surat--kosong">
               <h2>Surat suara <?php echo e($orgInfo['nama']); ?> belum siap</h2>
               <p>Panitia belum memasukkan kandidat <?php echo e($orgInfo['nama']); ?> untuk periode <?php echo e($periode); ?>. Coba lagi nanti, hak pilihmu tetap aman.</p>
               <a href="<?php echo e(org_url($org, 'logout')); ?>" class="btn btn--kuning">Keluar dari bilik suara</a>
            </section>
         <?php endif; ?>
      </div>
   </main>

   <?php if ($jumlah >= 2): ?>
   <dialog id="compareDialog" class="dialog-banding" closedby="any" aria-labelledby="compare-title">
      <div class="dialog-banding__kop">
         <h2 id="compare-title">Visi dan misi berdampingan — <?php echo e($orgInfo['nama']); ?></h2>
         <button type="button" class="btn btn--garis btn--kecil" data-dialog-close autofocus>Tutup</button>
      </div>
      <div class="banding">
         <?php foreach ($candidates as $idx => $c): $no = $idx + 1; ?>
            <div class="banding__kolom">
               <div class="pilihan">
                  <img src="<?php echo e($c['foto']); ?>" alt="">
                  <div><strong><?php echo e($c['nama']); ?></strong><span>Nomor <?php echo $no; ?></span></div>
               </div>
               <h3>Visi</h3>
               <p><?php echo nl2br(e($c['visi'])); ?></p>
               <h3>Misi</h3>
               <?php echo daftar_misi($c['misi']); ?>
               <button type="button" class="btn btn--tinta" data-vote-trigger
                  data-id="<?php echo (int)$c['id']; ?>"
                  data-nomor="Nomor <?php echo $no; ?>"
                  data-nama="<?php echo e($c['nama']); ?>"
                  data-foto="<?php echo e($c['foto']); ?>">Pilih nomor <?php echo $no; ?></button>
            </div>
         <?php endforeach; ?>
      </div>
   </dialog>
   <?php endif; ?>

   <?php
   tampil_dialog_pilih($periode, $_SESSION['pemilih'][$org]['csrf'], $orgInfo);
   tampil_kaki();
