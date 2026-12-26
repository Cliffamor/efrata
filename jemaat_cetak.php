<?php
require_once __DIR__ . '/inc/helpers.php';
require_login();
$pdo = db();

$q = get('q');
$status = get('status');
$where = []; $params = [];
if ($q !== '') {
    $where[] = "(nama LIKE ? OR alamat LIKE ? OR lingkungan LIKE ? OR telepon LIKE ?)";
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like, $like);
}
if ($status !== '') { $where[] = 'status = ?'; $params[] = $status; }
$w = $where ? 'WHERE ' . implode(' AND ', $where) : '';
$st = $pdo->prepare("SELECT * FROM jemaat $w ORDER BY nama COLLATE NOCASE ASC");
$st->execute($params);
$rows = $st->fetchAll();
$filter = [];
if ($status !== '') $filter[] = 'Status: ' . $status;
if ($q !== '') $filter[] = 'Kata kunci: "' . $q . '"';
?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Daftar Jemaat</title>
<link rel="stylesheet" href="assets/cetak.css?v=<?= (int)@filemtime(__DIR__ . '/assets/cetak.css') ?>">
</head>
<body>
<div class="print-bar no-print">
  <a class="ghost" href="jemaat.php">← Kembali</a>
  <button type="button" onclick="window.print()">🖨 Cetak</button>
</div>
<div class="sheet">
  <?= kop_gereja_html() ?>
  <div class="title">Daftar Jemaat</div>
  <div class="subtitle"><?= $filter ? h(implode(' · ', $filter)) . ' · ' : '' ?>Total <?= count($rows) ?> jiwa · Dicetak <?= h(tanggal_indo(date('Y-m-d'))) ?></div>
  <table class="data">
    <thead><tr><th style="width:28px">No</th><th>Nama</th><th style="width:34px">JK</th><th>Kolom</th><th>Tempat, Tgl Lahir</th><th>Telepon</th><th>Status</th></tr></thead>
    <tbody>
    <?php if (!$rows): ?><tr><td colspan="7" style="text-align:center">Tidak ada data</td></tr><?php endif; ?>
    <?php foreach ($rows as $i => $r): ?>
      <tr>
        <td><?= $i + 1 ?></td>
        <td><?= h($r['nama']) ?></td>
        <td><?= h($r['jenis_kelamin']) ?></td>
        <td><?= h($r['lingkungan']) ?></td>
        <td><?= h(trim($r['tempat_lahir'] . ($r['tanggal_lahir'] ? ', ' . tanggal_indo($r['tanggal_lahir']) : ''))) ?></td>
        <td><?= h($r['telepon']) ?></td>
        <td><?= h($r['status']) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?= ttd_gereja_html(date('Y-m-d')) ?>
  <div class="footer-note">Dicetak dari Sistem Informasi Jemaat · <?= h(date('d/m/Y H:i')) ?></div>
</div>
</body>
</html>
