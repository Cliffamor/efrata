<?php
require_once __DIR__ . '/inc/rekap.php';
require_login();

$p = rekap_params();
$mode = $p['mode'];
$rows = rekap_rows($p);
$label = rekap_label($mode);
$filter = [];
if ($p['kolom'] !== '') $filter[] = 'Kolom: ' . ($p['kolom'] === '__kosong__' ? '(Tanpa Kolom)' : $p['kolom']);
if ($p['kompelka'] !== '') $filter[] = 'Kompelka: ' . ($p['kompelka'] === '__kosong__' ? '(Tanpa Kompelka)' : $p['kompelka']);
if ($p['q'] !== '') $filter[] = 'Kata kunci: "' . $p['q'] . '"';
if ($p['status'] !== '') $filter[] = 'Status: ' . $p['status'];
?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($label) ?></title>
<link rel="stylesheet" href="assets/cetak.css?v=<?= (int)@filemtime(__DIR__ . '/assets/cetak.css') ?>">
</head>
<body>
<div class="print-bar no-print">
  <a class="ghost" href="rekap.php?<?= h(rekap_qs($p)) ?>">← Kembali</a>
  <button type="button" onclick="window.print()">🖨 Cetak</button>
</div>
<div class="sheet">
  <?= kop_gereja_html() ?>
  <div class="title"><?= h($label) ?></div>
  <div class="subtitle">Periode <?= h(tanggal_indo($p['dari'])) ?> s.d. <?= h(tanggal_indo($p['sampai'])) ?><?= $filter ? ' · ' . h(implode(' · ', $filter)) : '' ?> · Total <?= count($rows) ?> jiwa</div>
  <table class="data">
    <thead>
    <?php if ($mode === 'kematian'): ?>
      <tr><th style="width:26px">No</th><th>Nama Lengkap</th><th style="width:30px">L/P</th><th style="width:90px">Tgl Lahir</th><th style="width:44px">Usia</th><th style="width:100px">Tgl Meninggal</th><th>Keluarga</th><th style="width:44px">Kolom</th></tr>
    <?php else: ?>
      <tr><th style="width:26px">No</th><th>Nama Lengkap</th><th style="width:30px">L/P</th><th>Tempat Lahir</th><th style="width:90px">Tgl Lahir</th><th style="width:44px">Usia</th><th>Keluarga</th><th style="width:44px">Kolom</th></tr>
    <?php endif; ?>
    </thead>
    <tbody>
    <?php if (!$rows): ?><tr><td colspan="8" style="text-align:center">Tidak ada data</td></tr><?php endif; ?>
    <?php foreach ($rows as $i => $r): ?>
      <?php if ($mode === 'kematian'): $usia = usia_dari($r['tanggal_lahir'], $r['tanggal_meninggal']); ?>
        <tr>
          <td><?= $i + 1 ?></td><td><?= h($r['nama']) ?></td><td><?= h($r['jenis_kelamin']) ?></td>
          <td><?= h($r['tanggal_lahir'] !== '' ? tanggal_indo($r['tanggal_lahir']) : '-') ?></td>
          <td><?= $usia !== null ? $usia : '-' ?></td>
          <td><?= h(tanggal_indo($r['tanggal_meninggal'])) ?></td>
          <td><?= h($r['nama_keluarga']) ?></td><td><?= h($r['lingkungan']) ?></td>
        </tr>
      <?php else: $usia = usia_dari($r['tanggal_lahir']); ?>
        <tr>
          <td><?= $i + 1 ?></td><td><?= h($r['nama']) ?></td><td><?= h($r['jenis_kelamin']) ?></td>
          <td><?= h($r['tempat_lahir']) ?></td><td><?= h(tanggal_indo($r['tanggal_lahir'])) ?></td>
          <td><?= $usia !== null ? $usia : '-' ?></td>
          <td><?= h($r['nama_keluarga']) ?></td><td><?= h($r['lingkungan']) ?></td>
        </tr>
      <?php endif; ?>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?= ttd_gereja_html(date('Y-m-d')) ?>
  <div class="footer-note">Dicetak dari Sistem Informasi Jemaat <?= h(nama_jemaat_tampil()) ?> · <?= h(date('d/m/Y H:i')) ?></div>
</div>
</body>
</html>
