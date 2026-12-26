<?php
require_once __DIR__ . '/inc/rekap.php';
require_login();

$p = rekap_kolom_params();
$data = rekap_kolom_data($p);
$cols = rekap_kolom_cols();
$isKompelka = $p['group'] === 'kompelka';
$groupLabel = $isKompelka ? 'Kompelka' : 'Kolom';
?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Rekap per <?= h($groupLabel) ?></title>
<link rel="stylesheet" href="assets/cetak.css?v=<?= (int)@filemtime(__DIR__ . '/assets/cetak.css') ?>">
</head>
<body>
<div class="print-bar no-print">
  <a class="ghost" href="rekap_kolom.php?<?= h(rekap_qs($p)) ?>">← Kembali</a>
  <button type="button" onclick="window.print()">🖨 Cetak</button>
</div>
<div class="sheet">
  <?= kop_gereja_html() ?>
  <div class="title">Rekap Data Jemaat per <?= h($groupLabel) ?></div>
  <div class="subtitle">Status jemaat: <?= h($p['status'] !== '' ? $p['status'] : 'Semua status') ?> · Dicetak <?= h(tanggal_indo(date('Y-m-d'))) ?></div>
  <table class="data">
    <thead>
      <tr><th><?= h($groupLabel) ?></th><?php foreach ($cols as $k => $lbl): ?><th class="num"><?= h($lbl) ?></th><?php endforeach; ?></tr>
    </thead>
    <tbody>
    <?php foreach ($data['groups'] as $label => $g): ?>
      <tr>
        <td><?= h($label) ?></td>
        <?php foreach ($cols as $k => $lbl): ?><td class="num"><?= (int)$g[$k] ?></td><?php endforeach; ?>
      </tr>
    <?php endforeach; ?>
    <tr>
      <td><strong>Jumlah</strong></td>
      <?php foreach ($cols as $k => $lbl): ?><td class="num"><strong><?= (int)$data['totals'][$k] ?></strong></td><?php endforeach; ?>
    </tr>
    </tbody>
  </table>
  <?= ttd_gereja_html(date('Y-m-d')) ?>
  <div class="footer-note">Dicetak dari Sistem Informasi Jemaat <?= h(nama_jemaat_tampil()) ?> · <?= h(date('d/m/Y H:i')) ?></div>
</div>
</body>
</html>
