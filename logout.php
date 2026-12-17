<?php
define('BASEPATH', __DIR__);
require('./include/sesi.php');
require('./include/organisasi.php');
mulai_sesi();

$org = strtolower(trim((string)($_GET['org'] ?? '')));
if (org_valid($org)) {
   unset($_SESSION['pemilih'][$org]);
   header('Location: ' . org_url($org));
} else {
   unset($_SESSION['pemilih']);
   header('Location: ' . app_base_path() . '/');
}
exit;
