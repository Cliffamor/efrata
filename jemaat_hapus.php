<?php
require_once __DIR__ . '/inc/helpers.php';
require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('jemaat.php');
csrf_check();
$id = (int)post('id');
db()->prepare('DELETE FROM jemaat WHERE id = ?')->execute([$id]);
flash('Data jemaat berhasil dihapus.');
redirect('jemaat.php');
