<?php
require_once __DIR__ . '/inc/helpers.php';
require_login();
$pdo = db();
$id = (int)get('id');
$st = $pdo->prepare('SELECT * FROM warta_tambahan WHERE id = ?');
$st->execute([$id]);
$w = $st->fetch();
if (!$w) { http_response_code(404); exit('Warta tambahan tidak ditemukan.'); }

$ucapan = json_decode_arr($w['ucapan']);
$pengumuman = json_decode_arr($w['pengumuman']);
$ucapan = array_values(array_filter($ucapan, fn($r) => trim((string)($r['kepada'] ?? '')) !== '' || trim((string)($r['isi'] ?? '')) !== ''));
$pengumuman = array_values(array_filter($pengumuman, fn($r) => trim((string)($r['isi'] ?? '')) !== ''));
?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Warta Tambahan <?= h(tanggal_indo($w['tanggal'], true)) ?></title>
<link rel="stylesheet" href="assets/cetak.css?v=<?= (int)@filemtime(__DIR__ . '/assets/cetak.css') ?>">
<?= cetak_font_style('warta_tambahan') ?>
</head>
<body>
<div class="print-bar no-print">
  <a class="ghost" href="warta_tambahan.php">← Kembali</a>
  <a class="ghost" href="warta_tambahan_form.php?id=<?= (int)$w['id'] ?>">Ubah</a>
  <button type="button" onclick="window.print()">🖨 Cetak</button>
</div>
<div class="sheet">
  <div class="w-head-title"><?= h(kop_surat('warta_tambahan')['judul']) ?></div>
  <?= kop_gereja_html('', 'warta_tambahan') ?>
  <div class="w-edisi"><?= h($w['judul'] !== '' ? $w['judul'] : tanggal_indo($w['tanggal'], true)) ?></div>
  <div class="w-sub"><?= h(tanggal_indo($w['tanggal'], true)) ?></div>

  <?php if ($ucapan): ?>
    <div class="w-sec">Ucapan Terima Kasih Kepada</div>
    <ol class="wt-list">
      <?php foreach ($ucapan as $r): ?>
        <li>
          <strong><?= h(trim((string)($r['kepada'] ?? ''))) ?></strong><?= trim((string)($r['isi'] ?? '')) !== '' ? ' — ' . h($r['isi']) : '' ?>
        </li>
      <?php endforeach; ?>
    </ol>
  <?php endif; ?>

  <?php if ($pengumuman): ?>
    <div class="w-sec">Pengumuman</div>
    <ol class="wt-list">
      <?php foreach ($pengumuman as $r): ?>
        <li><?= nl2br(h(trim((string)($r['isi'] ?? '')))) ?></li>
      <?php endforeach; ?>
    </ol>
  <?php endif; ?>

  <?php if (!$ucapan && !$pengumuman): ?>
    <div class="w-empty">Belum ada isi warta tambahan.</div>
  <?php endif; ?>

  <?= ttd_gereja_html($w['tanggal']) ?>
  <div class="footer-note">Warta Tambahan <?= h(nama_jemaat_tampil()) ?> · Dicetak <?= h(date('d/m/Y H:i')) ?></div>
</div>
</body>
</html>
