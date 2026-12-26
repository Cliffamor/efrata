<?php
require_once __DIR__ . '/inc/helpers.php';
require_login();
require_module('mod_pelayan');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('pelayan.php');
csrf_check();
db()->prepare('DELETE FROM pelayan WHERE id = ?')->execute([(int)post('id')]);
flash('Data pelayan berhasil dihapus.');
redirect('pelayan.php');
