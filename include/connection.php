<?php
defined('BASEPATH') or die("No access direct allowed");

date_default_timezone_set('Asia/Jakarta');

// Prod
$host = 'sql312.infinityfree.com';
$user = 'if0_43694964';
$pass = 'XvdU33s0p3m5tyA';
$db   = 'if0_43694964_pemira';

// Local
// $host = 'localhost';
// $user = 'root';
// $pass = '';
// $db   = 'pemira';

$con  = new mysqli($host, $user, $pass, $db) or die(mysqli_error());

if ($con instanceof mysqli && !$con->connect_error) {
   require_once __DIR__ . '/skema.php';
   pastikan_skema_multi_org($con);
}

?>
