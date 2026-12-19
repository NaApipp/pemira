<?php
// Import daftar pemilih (DPT) dari tempelan Excel / CSV: nim, nama, fakultas, jk
if (!defined('BASEPATH') || !isset($_SESSION['id_admin'])) {
   header('Location: ../');
   exit;
}

require_once __DIR__ . '/../../include/organisasi.php';

$data  = '';
$salah = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
   $data   = (string)($_POST['data'] ?? '');
   $daftar = [];

   foreach (preg_split('/\R/', $data) as $i => $baris) {
      $baris = trim($baris);
      if ($baris === '') {
         continue;
      }
      // Lewati baris header jika terlihat seperti judul kolom
      if ($i === 0 && preg_match('/^(nim|nis|id_user)\b/i', $baris)) {
         continue;
      }
      $kolom = array_map('trim', preg_split('/[\t;,]+/', $baris));
      if (count($kolom) < 3) {
         $salah[] = 'Baris ' . ($i + 1) . ': minimal harus ada 3 kolom (NIM, Nama, Fakultas/HIMA).';
         continue;
      }
      $nis      = $kolom[0];
      $nama     = $kolom[1];
      $fakultas = $kolom[2];
      $jk       = strtoupper($kolom[3] ?? 'L');
      if (!in_array($jk, ['L', 'P'], true)) {
         $jk = 'L';
      }

      if ($nis === '' || mb_strlen($nis) > 15) {
         $salah[] = 'Baris ' . ($i + 1) . ": NIM '$nis' kosong atau lebih dari 15 karakter.";
         continue;
      }
      if ($nama === '' || mb_strlen($nama) > 50) {
         $salah[] = 'Baris ' . ($i + 1) . ": Nama untuk NIM $nis kosong atau lebih dari 50 karakter.";
         continue;
      }
      if (petakan_fakultas_ke_hima($fakultas) === null) {
         $salah[] = 'Baris ' . ($i + 1) . ": Fakultas '$fakultas' untuk NIM $nis tidak dikenali (gunakan himasif, himatek, HIMADEF, atau nama fakultas seperti Teknik).";
         continue;
      }

      $daftar[$nis] = [
         'nis'      => $nis,
         'nama'     => $nama,
         'fakultas' => $fakultas,
         'jk'       => $jk,
      ];
   }

   if (!$daftar && !$salah) {
      $salah[] = 'Belum ada data yang ditempel.';
   }

   if (!$salah) {
      $con->begin_transaction();
      try {
         $st = $con->prepare(
            "INSERT INTO t_user (id_user, fullname, fakultas, jk, pemilih) VALUES (?, ?, ?, ?, 'Y')
             ON DUPLICATE KEY UPDATE fullname = VALUES(fullname), fakultas = VALUES(fakultas), jk = VALUES(jk), pemilih = 'Y'"
         );
         foreach ($daftar as $item) {
            $st->bind_param('ssss', $item['nis'], $item['nama'], $item['fakultas'], $item['jk']);
            $st->execute();
         }
         $st->close();
         $con->commit();
         pesan('sukses', count($daftar) . ' data mahasiswa pemilih berhasil diimpor / diperbarui.');
         pindah('?page=user');
      } catch (Throwable $e) {
         $con->rollback();
         $salah[] = 'Gagal menyimpan data ke database.';
      }
   }
}
?>
<div class="page-header-bar">
   <div>
      <h3>Import Daftar Pemilih (DPT)</h3>
      <span style="color: var(--adm-text-muted);">Tempel dari Excel atau CSV: NIM, Nama, Fakultas/HIMA, JK (L/P)</span>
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

<form action="" method="post" style="max-width: 720px;">
   <?php echo input_csrf(); ?>
   <div class="form-group">
      <label for="data-dpt">Tempel kolom dari Excel atau CSV</label>
      <textarea id="data-dpt" name="data" rows="12" class="form-control" style="font-variant-numeric: tabular-nums;" placeholder="21010045,Budi Santoso,himatek,L&#10;21010046,Siti Aminah,himasif,P&#10;21010047,Andi Wijaya,HIMADEF,L" required><?php echo htmlspecialchars($data); ?></textarea>
      <p class="help-block">Pemisah bisa koma (<code>,</code>), titik koma (<code>;</code>), atau tab dari Excel. Kolom ke-4 (<code>L</code>/<code>P</code>) opsional (default <code>L</code>). Fakultas boleh ditulis <code>himasif</code>, <code>himatek</code>, <code>HIMADEF</code>, atau nama fakultas seperti <code>Teknik</code>.</p>
   </div>
   <button type="submit" class="btn btn-primary">Import DPT</button>
</form>
