<?php
require_once __DIR__ . '/inc/helpers.php';
require_once __DIR__ . '/inc/warta_render.php';
require_login();
$pdo = db();
$id = (int)get('id');
$st = $pdo->prepare('SELECT * FROM warta WHERE id = ?');
$st->execute([$id]);
$w = $st->fetch();
if (!$w) { http_response_code(404); exit('Warta tidak ditemukan.'); }

$sheet = warta_sheet_html($w);
?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Warta Jemaat <?= h($w['nomor'] !== '' ? 'No. ' . $w['nomor'] : tanggal_indo($w['tanggal'])) ?></title>
<link rel="stylesheet" href="assets/cetak.css?v=<?= (int)@filemtime(__DIR__ . '/assets/cetak.css') ?>">
<?= cetak_font_style('warta') ?>
</head>
<body>
<div class="print-bar no-print">
  <a class="ghost" href="warta.php">← Kembali</a>
  <a class="ghost" href="warta_form.php?id=<?= (int)$w['id'] ?>">Ubah</a>
  <a class="ghost" href="warta_word.php?id=<?= (int)$w['id'] ?>">⤓ Unduh Word</a>
  <button type="button" onclick="window.print()">🖨 Cetak</button>
</div>
<div class="sheet warta-paged" id="warta-sheet">
  <div id="warta-src" class="warta-src"><?= $sheet ?></div>
</div>
<script src="assets/warta_print.js?v=<?= (int)@filemtime(__DIR__ . '/assets/warta_print.js') ?>"></script>
</body>
</html>
