<?php
require_once __DIR__ . '/inc/hut.php';
require_login();

$p = hut_params();
$jenis = $p['jenis'];
$rows = hut_rows($p);
$label = hut_jenis_label($jenis);
$isNikah = $jenis === 'pernikahan';
$tglCol = $isNikah ? 'Tanggal Pernikahan' : 'Tanggal Lahir';
$tglAsliCol = $isNikah ? 'Tgl Pernikahan Asli' : 'Tgl Lahir Asli';

$filename = 'Rekap_' . hut_jenis_slug($jenis) . '_' . date('Ymd_His') . '.xls';
header('Content-Type: application/vnd.ms-excel; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: no-store, no-cache, must-revalidate');
echo "\xEF\xBB\xBF";
?><!DOCTYPE html>
<html lang="id">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
<style>
  table { border-collapse: collapse; font-family: Arial, sans-serif; font-size: 11pt; }
  td, th { border: 1px solid #999; padding: 4px 8px; }
  th { background: #4F46E5; color: #ffffff; font-weight: bold; }
  .title { font-size: 14pt; font-weight: bold; border: none; }
  .sub { border: none; font-size: 10pt; }
</style>
</head>
<body>
<table>
  <?php $cols = $isNikah ? 5 : 9; ?>
  <tr><td colspan="<?= $cols ?>" class="title">Rekapitulasi <?= h($label) ?> — <?= h('GMIM ' . setting('nama_jemaat')) ?></td></tr>
  <tr><td colspan="<?= $cols ?>" class="sub">Periode: <?= h(tanggal_indo($p['dari'])) ?> s.d. <?= h(tanggal_indo($p['sampai'])) ?>
    <?= $p['kolom'] !== '' ? ' · Kolom: ' . h($p['kolom']) : '' ?>
    <?= $p['kompelka'] !== '' ? ' · Kompelka: ' . h($p['kompelka']) : '' ?>
    <?= $p['q'] !== '' ? ' · Cari: ' . h($p['q']) : '' ?>
    · Dicetak: <?= h(date('d/m/Y H:i')) ?></td></tr>
  <tr><td colspan="<?= $cols ?>" class="sub"></td></tr>
  <tr>
    <th>#</th>
    <?php if (!$isNikah): ?><th>Nama Lengkap</th><th>L/P</th><?php endif; ?>
    <th><?= h($tglCol) ?></th>
    <?php if (!$isNikah): ?><th><?= h($tglAsliCol) ?></th><?php endif; ?>
    <th>HUT ke</th>
    <th>Keluarga</th>
    <th>Kolom</th>
    <?php if (!$isNikah): ?><th>Kompelka</th><?php endif; ?>
  </tr>
  <?php if (!$rows): ?>
    <tr><td colspan="<?= $cols ?>">Tidak ada data</td></tr>
  <?php endif; ?>
  <?php foreach ($rows as $i => $r): ?>
    <tr>
      <td><?= $i + 1 ?></td>
      <?php if (!$isNikah): ?><td><?= h($r['nama']) ?></td><td><?= h($r['jk']) ?></td><?php endif; ?>
      <td style="mso-number-format:'dd\/mm\/yyyy'"><?= h($r['tanggal']) ?></td>
      <?php if (!$isNikah): ?><td style="mso-number-format:'dd\/mm\/yyyy'"><?= h($r['tanggal_asli']) ?></td><?php endif; ?>
      <td><?= (int)$r['hut_ke'] ?></td>
      <td><?= h($r['keluarga']) ?></td>
      <td style="mso-number-format:'\@'"><?= h($r['kolom']) ?></td>
      <?php if (!$isNikah): ?><td><?= h($r['kompelka']) ?></td><?php endif; ?>
    </tr>
  <?php endforeach; ?>
</table>
</body>
</html>
