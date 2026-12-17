<?php
define('BASEPATH', __DIR__);
require('./include/sesi.php');
mulai_sesi();
unset($_SESSION['siswa'], $_SESSION['csrf_token']);
header('Location: ./index.php');
exit;
