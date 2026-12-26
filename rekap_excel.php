<?php
require_once __DIR__ . '/inc/rekap.php';
require_once __DIR__ . '/inc/xlsx.php';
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

if ($mode === 'kematian') {
    $sheet = [['No', 'Nama Lengkap', 'L/P', 'Tanggal Lahir', 'Usia', 'Tanggal Meninggal', 'Keluarga', 'Kolom', 'Kompelka', 'Keterangan']];
    foreach ($rows as $i => $r) {
        $usia = usia_dari($r['tanggal_lahir'], $r['tanggal_meninggal']);
        $sheet[] = [
            $i + 1, $r['nama'], $r['jenis_kelamin'],
            $r['tanggal_lahir'] !== '' ? tanggal_indo($r['tanggal_lahir']) : '',
            $usia !== null ? $usia : '',
            tanggal_indo($r['tanggal_meninggal']),
            $r['nama_keluarga'], $r['lingkungan'], $r['kompelka'], $r['keterangan'],
        ];
    }
} else {
    $sheet = [['No', 'Nama Lengkap', 'L/P', 'Tempat Lahir', 'Tanggal Lahir', 'Usia', 'Keluarga', 'Kolom', 'Kompelka']];
    foreach ($rows as $i => $r) {
        $usia = usia_dari($r['tanggal_lahir']);
        $sheet[] = [
            $i + 1, $r['nama'], $r['jenis_kelamin'], $r['tempat_lahir'],
            tanggal_indo($r['tanggal_lahir']),
            $usia !== null ? $usia : '',
            $r['nama_keluarga'], $r['lingkungan'], $r['kompelka'],
        ];
    }
}
$info = [
    [$label . ' — ' . 'GMIM ' . setting('nama_jemaat')],
    ['Periode: ' . tanggal_indo($p['dari']) . ' s.d. ' . tanggal_indo($p['sampai'])],
    ['Filter: ' . ($filter ? implode(' · ', $filter) : '-')],
    ['Jumlah: ' . count($rows) . ' jiwa'],
];
$bin = xlsx_build([
    ['name' => 'Rekap', 'rows' => array_merge($info, [[]], $sheet)],
]);
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="' . str_replace(' ', '_', $label) . '_' . date('Ymd_His') . '.xlsx"');
header('Content-Length: ' . strlen($bin));
header('Cache-Control: no-store');
echo $bin;
