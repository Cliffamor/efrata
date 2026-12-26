<?php
require_once __DIR__ . '/inc/helpers.php';
require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('warta_tambahan.php');
csrf_check();
db()->prepare('DELETE FROM warta_tambahan WHERE id = ?')->execute([(int)post('id')]);
flash('Warta tambahan berhasil dihapus.');
redirect('warta_tambahan.php');
