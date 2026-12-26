<?php
require_once __DIR__ . '/inc/helpers.php';
require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('warta.php');
csrf_check();
db()->prepare('DELETE FROM warta WHERE id = ?')->execute([(int)post('id')]);
flash('Edisi warta berhasil dihapus.');
redirect('warta.php');
