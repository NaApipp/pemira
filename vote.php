<?php
define("BASEPATH", dirname(__FILE__));
require('./include/sesi.php');
mulai_sesi();

if (!isset($_SESSION['siswa'])) {
   header('Location: ./index.php');
   exit;
}

if (empty($_SESSION['csrf_token'])) {
   $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

require('./include/connection.php');
require('./include/tampilan.php');

$thn     = date('Y');
$dpn     = date('Y') + 1;
$periode = $thn . '/' . $dpn;

// Ambil info pemilih yang sedang login
$voterName  = $_SESSION['siswa'];
$voterClass = '';
$uStmt = $con->prepare("SELECT u.fullname, k.nama_kelas FROM t_user u LEFT JOIN t_kelas k ON u.id_kelas = k.id_kelas WHERE u.id_user = ? LIMIT 1");
if ($uStmt) {
   $uStmt->bind_param('s', $_SESSION['siswa']);
   $uStmt->execute();
   $uStmt->bind_result($vName, $vClass);
   if ($uStmt->fetch()) {
      $voterName  = $vName ?: $_SESSION['siswa'];
      $voterClass = $vClass ?: '';
   }
   $uStmt->close();
}

// Ambil daftar kandidat periode aktif
$candidates = [];
$sql = $con->prepare("SELECT id_kandidat, nama_calon, foto, visi, misi, suara, periode FROM t_kandidat WHERE periode = ? ORDER BY id_kandidat ASC");
if ($sql) {
   $sql->bind_param('s', $periode);
   $sql->execute();
   $sql->bind_result($id, $nama, $foto, $visi, $misi, $suara, $per);
   while ($sql->fetch()) {
      $imgPath = './assets/img/kandidat/' . $foto;
      if ($foto === '' || !is_file(__DIR__ . '/assets/img/kandidat/' . $foto)) {
         $imgPath = './assets/img/default.png';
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
$aksi   = '<span class="kop__nama">' . e($voterName) . ($voterClass ? '<small>' . e($voterClass) . '</small>' : '') . '</span>'
        . '<a href="./logout.php" class="btn btn--garis btn--kecil">Keluar</a>';

tampil_kepala('Bilik suara, Pemira Polifurneka');
?>
<body>
   <?php tampil_header('./vote.php', 'Bilik suara ' . $periode, $aksi); ?>

   <main>
      <section class="pita">
         <div class="lebar pita__isi">
            <div class="pita__teks">
               <h1>Kenali dulu, baru pilih</h1>
               <p>Ada <?php echo $jumlah; ?> pasangan calon ketua dan wakil ketua. Baca visi dan misinya, lalu pilih satu.</p>
               <?php if ($jumlah >= 2): ?>
                  <button type="button" class="btn btn--kuning" data-compare-trigger>Bandingkan visi dan misi</button>
               <?php endif; ?>
            </div>
            <div class="pita__panggung">
               <?php if (isset($_GET['gagal'])): ?>
                  <p class="balon balon--kanan balon--salah" data-balon role="alert"><strong>Suara belum terkirim</strong> Coba pilih sekali lagi. Kalau tetap gagal, lapor ke panitia.</p>
               <?php else: ?>
                  <p class="balon balon--kanan" data-balon role="status">Hai, <?php echo e(strtok($voterName, ' ')); ?>. Kelingkingku masih bersih, artinya kamu belum memilih.</p>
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
               <h2 id="surat-judul" class="surat__judul">Surat suara ketua dan wakil ketua, periode <?php echo e($periode); ?></h2>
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
                           <a href="./detail.php?id=<?php echo (int)$c['id']; ?>" class="btn btn--garis">Baca visi dan misi</a>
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
               <h2>Surat suara belum siap</h2>
               <p>Panitia belum memasukkan pasangan calon untuk periode <?php echo e($periode); ?>. Coba lagi nanti, hak pilihmu tetap aman.</p>
               <a href="./logout.php" class="btn btn--kuning">Keluar dari bilik suara</a>
            </section>
         <?php endif; ?>
      </div>
   </main>

   <?php if ($jumlah >= 2): ?>
   <dialog id="compareDialog" class="dialog-banding" closedby="any" aria-labelledby="compare-title">
      <div class="dialog-banding__kop">
         <h2 id="compare-title">Visi dan misi berdampingan</h2>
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
   tampil_dialog_pilih($periode, $_SESSION['csrf_token']);
   tampil_kaki();
