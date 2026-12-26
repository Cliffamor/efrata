<?php
require_once __DIR__ . '/inc/rekap.php';
require_once __DIR__ . '/inc/xlsx.php';
require_login();

$p = rekap_kolom_params();
$data = rekap_kolom_data($p);
$cols = rekap_kolom_cols();
$isKompelka = $p['group'] === 'kompelka';
$groupLabel = $isKompelka ? 'Kompelka' : 'Kolom';

$header = array_merge([$groupLabel], array_values($cols));
$sheet = [$header];
foreach ($data['groups'] as $label => $g) {
    $line = [$label];
    foreach ($cols as $k => $lbl) $line[] = (int)$g[$k];
    $sheet[] = $line;
}
$totalLine = ['Jumlah'];
foreach ($cols as $k => $lbl) $totalLine[] = (int)$data['totals'][$k];
$sheet[] = $totalLine;

$info = [
    ['Rekap Data Jemaat per ' . $groupLabel . ' — GMIM ' . setting('nama_jemaat')],
    ['Status jemaat: ' . ($p['status'] !== '' ? $p['status'] : 'Semua status') . ' · Dicetak: ' . date('d/m/Y H:i')],
];
$bin = xlsx_build([['name' => 'Rekap_' . $groupLabel, 'rows' => array_merge($info, [[]], $sheet)]]);
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="Rekap_' . $groupLabel . '_' . date('Ymd_His') . '.xlsx"');
header('Content-Length: ' . strlen($bin));
header('Cache-Control: no-store');
echo $bin;
