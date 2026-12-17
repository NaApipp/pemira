<?php
// Mengisi tanggal lahir banyak peserta sekaligus, ditempel dari Excel.
if (!defined('BASEPATH') || !isset($_SESSION['id_admin'])) {
   header('Location: ../');
   exit;
}
require_once __DIR__ . '/../../include/masuk.php';

$data  = '';
$salah = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
   $data  = (string)($_POST['data'] ?? '');
   $isi   = [];
   $cari  = $con->prepare("SELECT id_user FROM t_user WHERE id_user = ?");

   foreach (preg_split('/\R/', $data) as $i => $baris) {
      $baris = trim($baris);
      if ($baris === '' || ($i === 0 && !preg_match('/\d/', $baris))) {
         continue;
      }
      $kolom = array_map('trim', preg_split('/[\t;,]+/', $baris));
      $nis   = $kolom[0];
      $tgl   = baca_tanggal((string)end($kolom));
      $cari->bind_param('s', $nis);
      $cari->execute();
      $cari->store_result();
      if ($cari->num_rows === 0) {
         $salah[] = 'Baris ' . ($i + 1) . ": NIM $nis belum ada di daftar pemilih.";
      } elseif ($tgl === null) {
         $salah[] = 'Baris ' . ($i + 1) . ": tanggal untuk NIM $nis tidak terbaca.";
      } elseif (isset($isi[$nis]) && $isi[$nis] !== $tgl) {
         $salah[] = 'Baris ' . ($i + 1) . ": NIM $nis muncul dua kali dengan tanggal berbeda.";
      }
      $isi[$nis] = $tgl;
   }
   $cari->close();

   if (!$isi) {
      $salah[] = 'Belum ada data yang ditempel.';
   }
   // Semua atau tidak sama sekali: satu tanggal yang tidak terbaca sering berarti urutan hari dan bulan terbalik
   if (!$salah) {
      $con->begin_transaction();
      $st = $con->prepare("UPDATE t_user SET tgl_lahir = ? WHERE id_user = ?");
      foreach ($isi as $nis => $tgl) {
         $nis = (string)$nis;
         $st->bind_param('ss', $tgl, $nis);
         $st->execute();
      }
      $con->commit();
      pesan('sukses', 'Tanggal lahir ' . count($isi) . ' peserta sudah disimpan.');
      pindah('?page=user');
   }
}
?>
<div class="page-header-bar">
   <div>
      <h3>Isi tanggal lahir</h3>
      <span style="color: var(--adm-text-muted);">Dipakai peserta untuk masuk, bersama NIM</span>
   </div>
   <a href="?page=user" class="btn btn-default">Kembali ke pemilih</a>
</div>

<?php if ($salah): ?>
   <div class="alert alert-danger" role="alert">
      <strong>Belum ada yang disimpan.</strong> Perbaiki baris ini, lalu simpan lagi.
      <ul style="margin: 6px 0 0; padding-left: 20px;">
         <?php foreach (array_slice($salah, 0, 10) as $s): ?><li><?php echo htmlspecialchars($s); ?></li><?php endforeach; ?>
         <?php if (count($salah) > 10): ?><li>dan <?php echo count($salah) - 10; ?> baris lainnya.</li><?php endif; ?>
      </ul>
   </div>
<?php endif; ?>

<form action="" method="post" style="max-width: 620px;">
   <?php echo input_csrf(); ?>
   <div class="form-group">
      <label for="data-tanggal">Tempel dua kolom dari Excel: NIM dan tanggal lahir</label>
      <textarea id="data-tanggal" name="data" rows="12" class="form-control" style="font-variant-numeric: tabular-nums;" placeholder="21010045	31-12-2003&#10;21010046	05-06-2004" required><?php echo htmlspecialchars($data); ?></textarea>
      <p class="help-block">Urutannya hari, bulan, tahun. Pesertanya harus sudah ada di daftar pemilih. Tanggal yang sudah terisi akan diganti.</p>
   </div>
   <button type="submit" class="btn btn-primary">Simpan tanggal lahir</button>
</form>
