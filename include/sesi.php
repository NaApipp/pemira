<?php
defined('BASEPATH') or die("No access direct allowed");

date_default_timezone_set('Asia/Jakarta');

/** Dipakai semua halaman pengganti session_start(), supaya cookie dan header amannya seragam. */
function mulai_sesi(): void {
   ini_set('session.use_strict_mode', '1');
   session_set_cookie_params([
      'path'     => '/',
      'httponly' => true,
      'samesite' => 'Lax',
      'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
   ]);
   session_start();
   header('X-Frame-Options: DENY');
   header('X-Content-Type-Options: nosniff');
   header('Referrer-Policy: same-origin');
}

function csrf_admin(): string {
   if (empty($_SESSION['csrf_admin'])) {
      $_SESSION['csrf_admin'] = bin2hex(random_bytes(32));
   }
   return $_SESSION['csrf_admin'];
}

function input_csrf(): string {
   return '<input type="hidden" name="csrf" value="' . csrf_admin() . '">';
}

function csrf_cocok(): bool {
   $token = (string)($_SESSION['csrf_admin'] ?? '');
   return $_SERVER['REQUEST_METHOD'] === 'POST' && $token !== '' && hash_equals($token, (string)($_POST['csrf'] ?? ''));
}

/** Pesan sekali tampil di bagian atas meja panitia. */
function pesan(string $jenis, string $teks): void {
   $_SESSION['pesan'] = ['jenis' => $jenis, 'teks' => $teks];
}

function pindah(string $url): void {
   header('Location: ' . $url);
   exit;
}

/** Wajib dipanggil di awal setiap file admin yang mengubah data dan bisa dibuka langsung. */
function jaga_aksi_admin(string $keDashboard): void {
   if (!isset($_SESSION['id_admin']) || !empty($_SESSION['sandi_lemah'])) {
      pindah($keDashboard);
   }
   if (!csrf_cocok()) {
      pesan('gagal', 'Permintaan kedaluwarsa dan tidak diproses. Muat ulang halaman, lalu coba lagi.');
      pindah($keDashboard);
   }
}
