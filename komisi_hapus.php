<?php
require_once __DIR__ . '/inc/helpers.php';
require_login();
require_module('mod_komisi');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('komisi.php');
csrf_check();
db()->prepare('DELETE FROM komisi WHERE id = ?')->execute([(int)post('id')]);
flash('Data komisi berhasil dihapus.');
redirect('komisi.php');
