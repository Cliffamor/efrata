<?php
require_once __DIR__ . '/inc/helpers.php';
require_once __DIR__ . '/inc/xlsx.php';
require_login();
$pdo = db();

$q = get('q'); $status = get('status'); $kolom = get('kolom'); $kompelka = get('kompelka'); $segmen = get('segmen'); $keluarga = get('keluarga');
$where = []; $params = [];
if ($q !== '') {
    $where[] = "(nama LIKE ? OR alamat LIKE ? OR lingkungan LIKE ? OR telepon LIKE ? OR nama_keluarga LIKE ? OR kompelka LIKE ? OR nikah_diteguhkan_oleh LIKE ? OR nik LIKE ? OR no_kk LIKE ?)";
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like, $like, $like, $like, $like, $like, $like);
}
if ($status !== '') { $where[] = 'status = ?'; $params[] = $status; }
if ($kolom !== '') { if ($kolom === '__kosong__') $where[] = "lingkungan = ''"; else { $where[] = 'lingkungan = ?'; $params[] = $kolom; } }
if ($kompelka !== '') { if ($kompelka === '__kosong__') $where[] = "kompelka = ''"; else { $where[] = 'kompelka = ?'; $params[] = $kompelka; } }
if ($keluarga !== '') { if ($keluarga === '__kosong__') $where[] = "nama_keluarga = ''"; else { $where[] = 'nama_keluarga = ?'; $params[] = $keluarga; } }
$w = $where ? 'WHERE ' . implode(' AND ', $where) : '';
$st = $pdo->prepare("SELECT * FROM jemaat $w ORDER BY nama COLLATE NOCASE ASC");
$st->execute($params);
$data = $st->fetchAll();
if ($segmen !== '') $data = array_values(array_filter($data, fn($r) => jemaat_dalam_segmen($r, $segmen)));

$map = jemaat_excel_columns();
$header = array_keys($map);
$rows = [$header];
foreach ($data as $r) {
    $line = [];
    foreach ($map as $label => $col) {
        if ($col === 'tdk_domisili') $line[] = (int)$r[$col] === 1 ? 'Ya' : 'Tidak';
        elseif (in_array($col, ['tanggal_lahir', 'tanggal_nikah', 'tanggal_meninggal'], true)) $line[] = $r[$col] !== '' ? date('d/m/Y', strtotime($r[$col])) : '';
        else $line[] = (string)($r[$col] ?? '');
    }
    $rows[] = $line;
}
$bin = xlsx_build([['name' => 'Data Jemaat', 'rows' => $rows]]);
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="Data_Jemaat_' . date('Ymd_His') . '.xlsx"');
header('Content-Length: ' . strlen($bin));
header('Cache-Control: no-store');
echo $bin;
