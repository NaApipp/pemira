<?php
defined('BASEPATH') or die("No access direct allowed");

/** Mengubah 31-12-2005, 31/12/2005, 31122005, atau 2005-12-31 menjadi 2005-12-31. Null kalau bukan tanggal. */
function baca_tanggal(string $teks): ?string {
   $teks = trim($teks);
   if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})$/', $teks, $m)) {
      [, $t, $b, $h] = $m;
   } elseif (preg_match('/^(\d{1,2})[-\/. ](\d{1,2})[-\/. ](\d{4})$/', $teks, $m)
      || preg_match('/^(\d{2})(\d{2})(\d{4})$/', $teks, $m)) {
      [, $h, $b, $t] = $m;
   } else {
      return null;
   }
   if (!checkdate((int)$b, (int)$h, (int)$t) || $t < 1940 || $t > date('Y') - 10) {
      return null;
   }
   return sprintf('%04d-%02d-%02d', $t, $b, $h);
}

/* Pembatas percobaan login. $aturan: ['kunci' => [batas, rentang detik]] */

const BATAS_SALAH = 5;

function kunci_pemilih(string $nis): string {
   return 'pemilih|' . $nis;
}

function terlalu_sering(mysqli $con, array $aturan): bool {
   $st = $con->prepare("SELECT COUNT(*) FROM t_percobaan WHERE kunci = ? AND waktu > ?");
   foreach ($aturan as $kunci => [$batas, $rentang]) {
      $k     = hash('sha256', $kunci);
      $sejak = date('Y-m-d H:i:s', time() - $rentang);
      $st->bind_param('ss', $k, $sejak);
      $st->execute();
      $st->bind_result($n);
      $st->fetch();
      $st->free_result();
      if ($n >= $batas) {
         return true;
      }
   }
   return false;
}

function catat_gagal(mysqli $con, array $aturan): void {
   $kini = date('Y-m-d H:i:s');
   $st = $con->prepare("INSERT INTO t_percobaan (kunci, waktu) VALUES (?, ?)");
   foreach (array_keys($aturan) as $kunci) {
      $k = hash('sha256', $kunci);
      $st->bind_param('ss', $k, $kini);
      $st->execute();
   }
   if (random_int(1, 50) === 1) {
      $lama = date('Y-m-d H:i:s', time() - 172800);
      $st = $con->prepare("DELETE FROM t_percobaan WHERE waktu < ?");
      $st->bind_param('s', $lama);
      $st->execute();
   }
}

function lupakan_gagal(mysqli $con, string $kunci): void {
   $k  = hash('sha256', $kunci);
   $st = $con->prepare("DELETE FROM t_percobaan WHERE kunci = ?");
   $st->bind_param('s', $k);
   $st->execute();
}

/**
 * Jumlah pemilih satu periode (semua/BEM atau khusus satu HIMA):
 * yang aktif, ditambah yang sudah memilih pada area tersebut tetapi datanya
 * kemudian dihapus atau dinonaktifkan, supaya yang hadir tidak pernah melebihi total.
 */
function jumlah_pemilih(mysqli $con, string $periode, string $org = 'bem'): int {
   if ($org === 'bem') {
      try {
         $st = @$con->prepare(
            "SELECT (SELECT COUNT(*) FROM t_user WHERE pemilih = 'Y')
                  + (SELECT COUNT(*) FROM t_pemilih p LEFT JOIN t_user u ON u.id_user = p.nis AND u.pemilih = 'Y'
                     WHERE p.periode = ? AND p.pilihan_bem IS NOT NULL AND u.id_user IS NULL)"
         );
         if ($st) {
            $st->bind_param('s', $periode);
            $st->execute();
            $st->bind_result($n);
            $st->fetch();
            $st->close();
            return (int)$n;
         }
      } catch (Throwable $e) {
         // Fallback bila kolom pilihan_bem belum ada di database
      }

      try {
         $res = @$con->query("SELECT COUNT(*) FROM t_user WHERE pemilih = 'Y'");
         if ($res instanceof mysqli_result) {
            $row = $res->fetch_row();
            $res->free();
            return (int)($row[0] ?? 0);
         }
      } catch (Throwable $e) {
         return 0;
      }
      return 0;
   }

   require_once __DIR__ . '/organisasi.php';
   $aktifIds = [];
   try {
      $res = @$con->query("SELECT id_user, fakultas FROM t_user WHERE pemilih = 'Y'");
      if ($res instanceof mysqli_result) {
         while ($r = $res->fetch_assoc()) {
            if (petakan_fakultas_ke_hima($r['fakultas']) === $org) {
               $aktifIds[$r['id_user']] = true;
            }
         }
         $res->free();
      }
   } catch (Throwable $e) {
      return 0;
   }

   $ekstra = 0;
   try {
      $st = @$con->prepare("SELECT nis FROM t_pemilih WHERE periode = ? AND pilihan_hima IS NOT NULL AND hima_org = ?");
      if ($st) {
         $st->bind_param('ss', $periode, $org);
         $st->execute();
         $st->bind_result($nis);
         while ($st->fetch()) {
            if (!isset($aktifIds[$nis])) {
               $ekstra++;
            }
         }
         $st->close();
      }
   } catch (Throwable $e) {
      // Abaikan bila kolom hima_org belum tersedia
   }

   return count($aktifIds) + $ekstra;
}
