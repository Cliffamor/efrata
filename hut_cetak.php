<?php
require_once __DIR__ . '/inc/hut.php';
require_login();

$p = hut_params();
$jenis = $p['jenis'];
$rows = hut_rows($p);
$label = hut_jenis_label($jenis);
$isNikah = $jenis === 'pernikahan';
$filter = [];
if ($p['kolom'] !== '') $filter[] = 'Kolom: ' . $p['kolom'];
if ($p['kompelka'] !== '') $filter[] = 'Kompelka: ' . $p['kompelka'];
if ($p['q'] !== '') $filter[] = 'Kata kunci: "' . $p['q'] . '"';
?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Rekapitulasi <?= h($label) ?></title>
<link rel="stylesheet" href="assets/cetak.css?v=<?= (int)@filemtime(__DIR__ . '/assets/cetak.css') ?>">
</head>
<body>
<div class="print-bar no-print">
  <a class="ghost" href="hut.php?<?= h(hut_qs($p)) ?>">← Kembali</a>
  <button type="button" onclick="window.print()">🖨 Cetak</button>
</div>
<div class="sheet">
  <?= kop_gereja_html() ?>
  <div class="title">Rekapitulasi <?= h($label) ?></div>
  <div class="subtitle">Periode <?= h(tanggal_indo($p['dari'])) ?> s.d. <?= h(tanggal_indo($p['sampai'])) ?>
    <?= $filter ? ' · ' . h(implode(' · ', $filter)) : '' ?> · Total <?= count($rows) ?> jiwa</div>
  <table class="data">
    <thead>
      <tr>
        <th style="width:26px">No</th>
        <?php if (!$isNikah): ?><th>Nama Lengkap</th><th style="width:34px">L/P</th><?php endif; ?>
        <th style="width:110px"><?= $isNikah ? 'Tgl Pernikahan' : 'Tanggal Lahir' ?></th>
        <th style="width:48px">HUT ke</th>
        <th>Keluarga</th>
        <th style="width:48px">Kolom</th>
        <?php if (!$isNikah): ?><th style="width:90px">Kompelka</th><?php endif; ?>
      </tr>
    </thead>
    <tbody>
    <?php if (!$rows): ?><tr><td colspan="<?= $isNikah ? 5 : 8 ?>" style="text-align:center">Tidak ada data</td></tr><?php endif; ?>
    <?php foreach ($rows as $i => $r): ?>
      <tr>
        <td><?= $i + 1 ?></td>
        <?php if (!$isNikah): ?><td><?= h($r['nama']) ?></td><td><?= h($r['jk']) ?></td><?php endif; ?>
        <td><?= h(tanggal_indo($r['tanggal'])) ?></td>
        <td><?= (int)$r['hut_ke'] ?></td>
        <td><?= h($r['keluarga']) ?></td>
        <td><?= h($r['kolom']) ?></td>
        <?php if (!$isNikah): ?><td><?= h($r['kompelka']) ?></td><?php endif; ?>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?= ttd_gereja_html(date('Y-m-d')) ?>
  <div class="footer-note">Dicetak dari Sistem Informasi Jemaat <?= h(nama_jemaat_tampil()) ?> · <?= h(date('d/m/Y H:i')) ?></div>
</div>
</body>
</html>
