<?php
require_once __DIR__ . '/inc/helpers.php';
require_login();
require_module('mod_pendeta');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('pendeta.php');
csrf_check();
db()->prepare('DELETE FROM pendeta WHERE id = ?')->execute([(int)post('id')]);
flash('Data pendeta berhasil dihapus.');
redirect('pendeta.php');
