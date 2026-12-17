<?php
// Angka partisipasi terbaru untuk halaman Pantauan (dibaca berkala oleh admin-modern.js)
define('BASEPATH', __DIR__);
require __DIR__ . '/../include/sesi.php';
mulai_sesi();
$masuk = isset($_SESSION['id_admin']) && empty($_SESSION['sandi_lemah']);
session_write_close();

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (!$masuk) {
   http_response_code(401);
   exit('{}');
}

require __DIR__ . '/../include/connection.php';
require __DIR__ . '/partisipasi.php';
echo json_encode(ambil_partisipasi($con, date('Y') . '/' . (date('Y') + 1)));
