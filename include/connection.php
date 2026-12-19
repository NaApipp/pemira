<?php
defined('BASEPATH') or die("No access direct allowed");

date_default_timezone_set('Asia/Jakarta');

// Prod
$host = 'sql205.infinityfree.com';
$user = 'if0_43734265';
$pass = 'HuIiZ8Pcnln';
$db   = 'if0_43734265_pemira';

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
