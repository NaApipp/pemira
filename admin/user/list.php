<?php
if (!isset($_SESSION['id_admin'])) {
   header('Location: ../');
   exit;
}

require('../include/connection.php');
require_once __DIR__ . '/../../include/suara.php';
require_once __DIR__ . '/../../include/masuk.php';

$thn     = date('Y');
$dpn     = date('Y') + 1;
$periode = $thn . '/' . $dpn;

$q     = trim((string)($_GET['q'] ?? ''));
$kelas = trim((string)($_GET['kelas'] ?? ''));
$hlm   = max(1, (int)($_GET['hlm'] ?? 1));
$limit = 10;
$start = ($hlm - 1) * $limit;
$no    = $start + 1;

// Build filter clauses safely
$where  = [];
$types  = '';
$params = [];

if ($q !== '') {
   $where[]  = "(u.id_user LIKE ? OR u.fullname LIKE ?)";
   $like     = '%' . $q . '%';
   $types   .= 'ss';
   $params[] = $like;
   $params[] = $like;
}

if ($kelas !== '') {
   $where[]  = "u.id_kelas = ?";
   $types   .= 's';
   $params[] = $kelas;
}

$whereSql = count($where) > 0 ? ' WHERE ' . implode(' AND ', $where) : '';

// Count total filtered rows
$totalRows = 0;
$cntSql = "SELECT COUNT(*) FROM t_user u" . $whereSql;
$cntStmt = $con->prepare($cntSql);
if ($cntStmt) {
   if ($types !== '') {
      $cntStmt->bind_param($types, ...$params);
   }
   $cntStmt->execute();
   $cntStmt->bind_result($totalRows);
   $cntStmt->fetch();
   $cntStmt->close();
}

$totalPages = max(1, (int)ceil($totalRows / $limit));

// Fetch rows with class and voting status
$listSql = "SELECT u.id_user, u.fullname, k.nama_kelas, u.jk, u.pemilih,
            p.nis IS NOT NULL, p.waktu, p.pilihan IS NOT NULL, u.tgl_lahir IS NOT NULL
            FROM t_user u
            LEFT JOIN t_kelas k ON u.id_kelas = k.id_kelas
            LEFT JOIN t_pemilih p ON p.nis = u.id_user AND p.periode = ?" . $whereSql . "
            ORDER BY u.id_user ASC
            LIMIT ?, ?";

$listStmt = $con->prepare($listSql);
$users    = [];
if ($listStmt) {
   $fullTypes  = 's' . $types . 'ii';
   $fullParams = array_merge([$periode], $params, [$start, $limit]);
   $listStmt->bind_param($fullTypes, ...$fullParams);
   $listStmt->execute();
   $listStmt->bind_result($uId, $uNama, $uKelas, $uJk, $uPemilih, $uVoted, $uWaktu, $uBisaReset, $uLahir);
   while ($listStmt->fetch()) {
      $users[] = [
         'id'       => $uId,
         'nama'     => $uNama,
         'kelas'    => $uKelas ?? '-',
         'jk'       => $uJk,
         'pemilih'  => $uPemilih,
         'voted'    => ((int)$uVoted) > 0,
         'waktu'    => $uWaktu,
         'reset'    => (bool)$uBisaReset,
         'lahir'    => (bool)$uLahir,
      ];
   }
   $listStmt->close();
   foreach ($users as &$u) {
      $u['kunci'] = !$u['voted'] && terlalu_sering($con, [kunci_pemilih($u['id']) => [BATAS_SALAH, 86400]]);
   }
   unset($u);
}

$kosong = (int)$con->query("SELECT COUNT(*) FROM t_user WHERE pemilih = 'Y' AND tgl_lahir IS NULL")->fetch_row()[0];

// Fetch kelas options
$kelasOpts = [];
$resKl = $con->query("SELECT id_kelas, nama_kelas FROM t_kelas ORDER BY nama_kelas ASC");
if ($resKl) {
   while ($rk = $resKl->fetch_assoc()) {
      $kelasOpts[] = $rk;
   }
}

$queryBase = '?page=user'
   . ($q !== '' ? '&q=' . urlencode($q) : '')
   . ($kelas !== '' ? '&kelas=' . urlencode($kelas) : '');
?>

<div class="page-header-bar">
   <div>
      <h3>Daftar Mahasiswa Pemilih</h3>
      <span style="color: var(--adm-text-muted); font-size: 13px;">Total <?php echo (int)$totalRows; ?> data ditemukan</span>
   </div>
   <div>
      <a class="btn btn-default" href="?page=user&action=riwayat">Riwayat reset</a>
      <a class="btn btn-default" href="?page=user&action=tanggal">Isi tanggal lahir</a>
      <a class="btn btn-primary" href="?page=user&action=tambah">
         <i class="fa fa-plus"></i> Tambah Mahasiswa
      </a>
   </div>
</div>

<?php if ($kosong > 0): ?>
   <div class="alert alert-warning" role="status"><?php echo $kosong; ?> pemilih aktif belum bisa masuk karena tanggal lahirnya kosong. <a href="?page=user&action=tanggal">Isi tanggal lahir</a></div>
<?php endif; ?>

<form method="get" action="" class="row" style="margin-bottom: 18px;">
   <input type="hidden" name="page" value="user">
   <div class="col-md-5 col-sm-6" style="margin-bottom: 8px;">
      <input type="text" name="q" class="form-control" placeholder="Cari NIM atau nama mahasiswa..." value="<?php echo htmlspecialchars($q); ?>">
   </div>
   <div class="col-md-3 col-sm-4" style="margin-bottom: 8px;">
      <select name="kelas" class="form-control">
         <option value="">-- Semua Kelas --</option>
         <?php foreach ($kelasOpts as $ko): ?>
            <option value="<?php echo htmlspecialchars($ko['id_kelas']); ?>" <?php if ($kelas === $ko['id_kelas']) echo 'selected'; ?>>
               <?php echo htmlspecialchars($ko['nama_kelas']); ?>
            </option>
         <?php endforeach; ?>
      </select>
   </div>
   <div class="col-md-4 col-sm-12">
      <button type="submit" class="btn btn-default"><i class="fa fa-search"></i> Filter</button>
      <?php if ($q !== '' || $kelas !== ''): ?>
         <a href="?page=user" class="btn btn-link">Hapus filter</a>
      <?php endif; ?>
   </div>
</form>

<div class="table-responsive">
   <table class="table table-striped table-hover">
      <thead>
         <tr>
            <th style="text-align:center;">#</th>
            <th>NIM</th>
            <th>Nama Mahasiswa</th>
            <th style="text-align:center;">Kelas</th>
            <th style="text-align:center;">Jenis Kelamin</th>
            <th>Mencoblos (<?php echo htmlspecialchars($periode); ?>)</th>
            <th style="text-align:right;">Opsi</th>
         </tr>
      </thead>
      <tbody>
         <?php if (count($users) > 0): ?>
            <?php foreach ($users as $u): ?>
            <tr>
               <td style="text-align:center;"><?php echo $no++; ?></td>
               <td><code><?php echo htmlspecialchars($u['id']); ?></code></td>
               <td><strong><?php echo htmlspecialchars($u['nama']); ?></strong></td>
               <td style="text-align:center;"><?php echo htmlspecialchars($u['kelas']); ?></td>
               <td style="text-align:center;"><?php echo $u['jk'] === 'L' ? 'Laki-laki' : 'Perempuan'; ?></td>
               <td>
                  <?php if ($u['voted']): ?>
                     <span class="badge-pill badge-pill--success"><i class="fa fa-check"></i> Sudah memilih</span>
                     <span class="waktu-coblos"><?php echo $u['waktu'] ? waktu_indonesia($u['waktu']) : 'Waktu tidak tercatat'; ?></span>
                  <?php elseif ($u['pemilih'] !== 'Y'): ?>
                     <span class="badge-pill badge-pill--muted">Non-aktif</span>
                  <?php else: ?>
                     <span class="badge-pill badge-pill--pending"><i class="fa fa-clock-o"></i> Belum memilih</span>
                     <span class="waktu-coblos"><?php echo !$u['lahir'] ? 'Tanggal lahir belum diisi' : ($u['kunci'] ? 'Terkunci, terlalu sering salah' : ''); ?></span>
                  <?php endif; ?>
               </td>
               <td style="text-align:right; white-space:nowrap;">
                  <?php if ($u['reset']): ?>
                     <button type="button" class="btn btn-default btn-sm" data-toggle="modal" data-target="#modalReset"
                        data-reset-nis="<?php echo htmlspecialchars($u['id']); ?>"
                        data-reset-nama="<?php echo htmlspecialchars($u['nama']); ?>"><i class="fa fa-undo"></i> Reset pilihan</button>
                  <?php elseif ($u['kunci']): ?>
                     <a href="./user/buka.php?nis=<?php echo urlencode($u['id']); ?>" class="btn btn-default btn-sm"
                        data-yakin="Buka kunci <?php echo htmlspecialchars($u['nama']); ?>?" data-yakin-teks="Cocokkan dulu orangnya dengan KTM. Bisa jadi ada orang lain yang mencoba memakai NIM ini."
                        data-yakin-tombol="Buka kunci"><i class="fa fa-unlock"></i> Buka kunci</a>
                  <?php endif; ?>
                  <a href="?page=user&action=edit&id=<?php echo urlencode($u['id']); ?>" class="btn btn-warning btn-sm" title="Edit">
                     <i class="fa fa-pencil"></i> Edit
                  </a>
                  <a href="?page=user&action=hapus&id=<?php echo urlencode($u['id']); ?>" data-yakin="Hapus mahasiswa ini?" data-yakin-teks="NIM-nya tidak bisa lagi dipakai untuk memilih." data-yakin-tombol="Hapus" aria-label="Hapus" class="btn btn-danger btn-sm" title="Hapus">
                     <i class="fa fa-trash"></i>
                  </a>
               </td>
            </tr>
            <?php endforeach; ?>
         <?php else: ?>
            <tr>
               <td colspan="7" style="text-align:center; padding: 30px;">
                  <h4 style="margin:0; color: var(--adm-text-muted);">Belum ada data mahasiswa</h4>
               </td>
            </tr>
         <?php endif; ?>
      </tbody>
   </table>
</div>

<?php if ($totalPages > 1): ?>
<ul class="pagination">
   <?php if ($hlm > 1): ?>
      <li><a href="<?php echo $queryBase; ?>&hlm=<?php echo $hlm - 1; ?>"><i class="fa fa-caret-left"></i> Sebelumnya</a></li>
   <?php endif; ?>
   <?php for ($i = 1; $i <= $totalPages; $i++): ?>
      <li class="<?php echo $hlm === $i ? 'active' : ''; ?>">
         <a href="<?php echo $queryBase; ?>&hlm=<?php echo $i; ?>"><?php echo $i; ?></a>
      </li>
   <?php endfor; ?>
   <?php if ($hlm < $totalPages): ?>
      <li><a href="<?php echo $queryBase; ?>&hlm=<?php echo $hlm + 1; ?>">Berikutnya <i class="fa fa-caret-right"></i></a></li>
   <?php endif; ?>
</ul>
<?php endif; ?>

<div class="modal fade" id="modalReset" tabindex="-1" role="dialog" aria-labelledby="modalResetJudul" aria-hidden="true">
   <div class="modal-dialog modal-sm">
      <form action="./user/reset.php" method="post" class="modal-content yakin">
         <img src="../assets/img/maskot/avatar.webp" alt="" width="96" height="96">
         <h4 id="modalResetJudul">Reset pilihan <span data-reset-isi="nama"></span>?</h4>
         <p>Suara dari NIM <span data-reset-isi="nis"></span> akan ditarik dari perolehan, lalu peserta bisa memilih lagi.</p>
         <?php echo input_csrf(); ?>
         <input type="hidden" name="nis" value="" data-reset-input>
         <input type="hidden" name="q" value="<?php echo htmlspecialchars($q); ?>">
         <input type="hidden" name="filter_kelas" value="<?php echo htmlspecialchars($kelas); ?>">
         <input type="hidden" name="hlm" value="<?php echo (int)$hlm; ?>">
         <div class="form-group" style="text-align:left;">
            <label for="alasan-reset">Alasan (wajib)</label>
            <textarea id="alasan-reset" name="alasan" rows="2" maxlength="255" class="form-control" required></textarea>
         </div>
         <button type="submit" class="btn btn-danger btn-block">Reset pilihan</button>
         <button type="button" class="btn btn-default btn-block" data-dismiss="modal">Batal</button>
      </form>
   </div>
</div>
