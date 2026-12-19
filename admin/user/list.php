<?php
if (!isset($_SESSION['id_admin'])) {
   header('Location: ../');
   exit;
}

require_once __DIR__ . '/../../include/connection.php';
require_once __DIR__ . '/../../include/organisasi.php';
require_once __DIR__ . '/../../include/suara.php';

$periode = periode_aktif();

$q     = trim((string)($_GET['q'] ?? ''));
$hima  = strtolower(trim((string)($_GET['hima'] ?? '')));
if (!in_array($hima, org_hima_list(), true)) {
   $hima = '';
}
$hlm   = max(1, (int)($_GET['hlm'] ?? 1));
$limit = 10;
$start = ($hlm - 1) * $limit;
$no    = $start + 1;

$where  = [];
$types  = '';
$params = [];

if ($q !== '') {
   $where[]  = "(u.id_user LIKE ? OR u.fullname LIKE ? OR u.fakultas LIKE ?)";
   $like     = '%' . $q . '%';
   $types   .= 'sss';
   $params[] = $like;
   $params[] = $like;
   $params[] = $like;
}

if ($hima === 'himatek') {
   $where[] = "(LOWER(u.fakultas) LIKE '%himatek%' OR LOWER(u.fakultas) LIKE '%teknik%')";
} elseif ($hima === 'himasif') {
   $where[] = "(LOWER(u.fakultas) LIKE '%himasif%' OR LOWER(u.fakultas) LIKE '%sistem informasi%' OR LOWER(u.fakultas) IN ('sif', 'si'))";
} elseif ($hima === 'himadef') {
   $where[] = "(LOWER(u.fakultas) LIKE '%himadef%' OR LOWER(u.fakultas) LIKE '%desain%' OR LOWER(u.fakultas) LIKE '%furnitur%' OR LOWER(u.fakultas) = 'df')";
}

$whereSql = count($where) > 0 ? ' WHERE ' . implode(' AND ', $where) : '';

$totalRows = 0;
$cntSql    = "SELECT COUNT(*) FROM t_user u" . $whereSql;
$cntStmt   = $con->prepare($cntSql);
if ($cntStmt) {
   if ($types !== '') {
      $bindParams = [&$types];
      foreach (array_keys($params) as $index) {
         $bindParams[] = &$params[$index];
      }
      $cntStmt->bind_param(...$bindParams);
   }
   $cntStmt->execute();
   $cntStmt->bind_result($totalRows);
   $cntStmt->fetch();
   $cntStmt->close();
}

$totalPages = max(1, (int)ceil($totalRows / $limit));

$listSql = "SELECT u.id_user, u.fullname, u.fakultas, u.jk, u.pemilih,
            p.pilihan_bem IS NOT NULL, p.waktu_bem,
            p.pilihan_hima IS NOT NULL, p.waktu_hima, p.hima_org, p.waktu
            FROM t_user u
            LEFT JOIN t_pemilih p ON p.nis = u.id_user AND p.periode = ?" . $whereSql . "
            ORDER BY u.id_user ASC
            LIMIT ?, ?";

$listStmt = $con->prepare($listSql);
$users    = [];
if ($listStmt) {
   $fullTypes  = 's' . $types . 'ii';
   $fullParams = array_merge([$periode], $params, [$start, $limit]);
   $bindParams = [&$fullTypes];
   foreach (array_keys($fullParams) as $index) {
      $bindParams[] = &$fullParams[$index];
   }
   $listStmt->bind_param(...$bindParams);
   $listStmt->execute();
   $listStmt->bind_result($uId, $uNama, $uFakultas, $uJk, $uPemilih, $uVotedBem, $uWaktuBem, $uVotedHima, $uWaktuHima, $uHimaOrg, $uWaktu);
   while ($listStmt->fetch()) {
      $himaMilik = $uHimaOrg ?: petakan_fakultas_ke_hima($uFakultas);
      $users[] = [
         'id'         => $uId,
         'nama'       => $uNama,
         'fakultas'   => $uFakultas,
         'hima_kode'  => $himaMilik,
         'jk'         => $uJk,
         'pemilih'    => $uPemilih,
         'voted_bem'  => ((int)$uVotedBem) > 0,
         'waktu_bem'  => $uWaktuBem ?: $uWaktu,
         'voted_hima' => ((int)$uVotedHima) > 0,
         'waktu_hima' => $uWaktuHima ?: $uWaktu,
      ];
   }
   $listStmt->close();
}

$belumMap = 0;
$resFak = $con->query("SELECT fakultas FROM t_user WHERE pemilih = 'Y'");
if ($resFak) {
   while ($rf = $resFak->fetch_assoc()) {
      if (petakan_fakultas_ke_hima($rf['fakultas']) === null) {
         $belumMap++;
      }
   }
}

$queryBase = '?page=user'
   . ($q !== '' ? '&q=' . urlencode($q) : '')
   . ($hima !== '' ? '&hima=' . urlencode($hima) : '');
?>

<div class="page-header-bar">
   <div>
      <h3>Daftar Mahasiswa Pemilih</h3>
      <span style="color: var(--adm-text-muted); font-size: 13px;">Total <?php echo (int)$totalRows; ?> data ditemukan</span>
   </div>
   <div>
      <a class="btn btn-default" href="?page=user&action=riwayat">Riwayat reset</a>
      <a class="btn btn-default" href="?page=user&action=import"><i class="fa fa-upload"></i> Import CSV</a>
      <a class="btn btn-primary" href="?page=user&action=tambah">
         <i class="fa fa-plus"></i> Tambah Mahasiswa
      </a>
   </div>
</div>

<?php if ($belumMap > 0): ?>
   <div class="alert alert-warning" role="status"><?php echo $belumMap; ?> pemilih aktif memiliki isi kolom fakultas yang belum cocok dengan HIMASIF, HIMATEK, atau himadef (hanya bisa memilih BEM sampai fakultasnya disesuaikan).</div>
<?php endif; ?>

<form method="get" action="" class="row" style="margin-bottom: 18px;">
   <input type="hidden" name="page" value="user">
   <div class="col-md-5 col-sm-6" style="margin-bottom: 8px;">
      <input type="text" name="q" class="form-control" placeholder="Cari NIM, nama, atau fakultas..." value="<?php echo htmlspecialchars($q); ?>">
   </div>
   <div class="col-md-3 col-sm-4" style="margin-bottom: 8px;">
      <select name="hima" class="form-control">
         <option value="">-- Semua HIMA / Fakultas --</option>
         <?php foreach (org_hima_list() as $kodeHima): $infoH = org_info($kodeHima); ?>
            <option value="<?php echo htmlspecialchars($kodeHima); ?>" <?php if ($hima === $kodeHima) echo 'selected'; ?>>
               <?php echo htmlspecialchars($infoH['nama'] . ' — ' . $infoH['panjang']); ?>
            </option>
         <?php endforeach; ?>
      </select>
   </div>
   <div class="col-md-4 col-sm-12">
      <button type="submit" class="btn btn-default"><i class="fa fa-search"></i> Filter</button>
      <?php if ($q !== '' || $hima !== ''): ?>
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
            <th>Fakultas / HIMA</th>
            <!-- <th style="text-align:center;">JK</th> -->
            <th>Status Mencoblos (<?php echo htmlspecialchars($periode); ?>)</th>
            <th style="text-align:right;">Opsi</th>
         </tr>
      </thead>
      <tbody>
         <?php if (count($users) > 0): ?>
            <?php foreach ($users as $u):
               $himaNama = $u['hima_kode'] ? (org_info($u['hima_kode'])['nama'] ?? strtoupper($u['hima_kode'])) : 'Belum dipetakan';
            ?>
            <tr>
               <td style="text-align:center;"><?php echo $no++; ?></td>
               <td><code><?php echo htmlspecialchars($u['id']); ?></code></td>
               <td><strong><?php echo htmlspecialchars($u['nama']); ?></strong></td>
               <td><?php echo htmlspecialchars(label_fakultas($u['fakultas'])); ?></td>
               <!-- <td style="text-align:center;"><?php echo $u['jk'] === 'L' ? 'L' : 'P'; ?></td> -->
               <td>
                  <?php if ($u['pemilih'] !== 'Y'): ?>
                     <span class="badge-pill badge-pill--muted">Non-aktif</span>
                  <?php else: ?>
                     <div style="display:flex; flex-direction:column; gap:4px;">
                        <div>
                           <?php if ($u['voted_bem']): ?>
                              <span class="badge-pill badge-pill--success"><i class="fa fa-check"></i> BEM: Sudah</span>
                              <span class="waktu-coblos"><?php echo $u['waktu_bem'] ? waktu_indonesia($u['waktu_bem']) : ''; ?></span>
                           <?php else: ?>
                              <span class="badge-pill badge-pill--pending"><i class="fa fa-clock-o"></i> BEM: Belum</span>
                           <?php endif; ?>
                        </div>
                        <div>
                           <?php if ($u['voted_hima']): ?>
                              <span class="badge-pill badge-pill--success"><i class="fa fa-check"></i> <?php echo htmlspecialchars($himaNama); ?>: Sudah</span>
                              <span class="waktu-coblos"><?php echo $u['waktu_hima'] ? waktu_indonesia($u['waktu_hima']) : ''; ?></span>
                           <?php elseif ($u['hima_kode']): ?>
                              <span class="badge-pill badge-pill--pending"><i class="fa fa-clock-o"></i> <?php echo htmlspecialchars($himaNama); ?>: Belum</span>
                           <?php else: ?>
                              <span class="badge-pill badge-pill--muted">HIMA: Belum dipetakan</span>
                           <?php endif; ?>
                        </div>
                     </div>
                  <?php endif; ?>
               </td>
               <td style="text-align:right; white-space:nowrap;">
                  <?php if ($u['voted_bem']): ?>
                     <button type="button" class="btn btn-default btn-sm" data-toggle="modal" data-target="#modalReset"
                        data-reset-nis="<?php echo htmlspecialchars($u['id']); ?>"
                        data-reset-nama="<?php echo htmlspecialchars($u['nama']); ?>"
                        data-reset-area="bem"
                        data-reset-org-label="BEM"><i class="fa fa-undo"></i> Reset BEM</button>
                  <?php endif; ?>
                  <?php if ($u['voted_hima']): ?>
                     <button type="button" class="btn btn-default btn-sm" data-toggle="modal" data-target="#modalReset"
                        data-reset-nis="<?php echo htmlspecialchars($u['id']); ?>"
                        data-reset-nama="<?php echo htmlspecialchars($u['nama']); ?>"
                        data-reset-area="hima"
                        data-reset-org-label="<?php echo htmlspecialchars($himaNama); ?>"><i class="fa fa-undo"></i> Reset <?php echo htmlspecialchars($himaNama); ?></button>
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
         <h4 id="modalResetJudul">Reset pilihan <span data-reset-isi="org"></span> untuk <span data-reset-isi="nama"></span>?</h4>
         <p>Suara <strong data-reset-isi="org"></strong> dari NIM <span data-reset-isi="nis"></span> akan ditarik dari perolehan, lalu peserta bisa memilih lagi di organisasi tersebut.</p>
         <?php echo input_csrf(); ?>
         <input type="hidden" name="nis" value="" data-reset-input>
         <input type="hidden" name="area" value="bem" data-reset-area-input>
         <input type="hidden" name="q" value="<?php echo htmlspecialchars($q); ?>">
         <input type="hidden" name="filter_hima" value="<?php echo htmlspecialchars($hima); ?>">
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
