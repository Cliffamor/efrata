<?php
require_once __DIR__ . '/inc/helpers.php';
require_login();
require_module('mod_bpmj');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('bpmj.php');
csrf_check();
db()->prepare('DELETE FROM bpmj WHERE id = ?')->execute([(int)post('id')]);
flash('Data BPMJ berhasil dihapus.');
redirect('bpmj.php');
