<?php
defined('BASEPATH') or die("No access direct allowed");

date_default_timezone_set('Asia/Jakarta');

$host = 'localhost';
$user = 'root';
$pass = '';
$db   = 'pemira';

$con  = new mysqli($host, $user, $pass, $db) or die(mysqli_error());

?>
