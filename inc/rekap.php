<?php
/** Logika bersama: Rekap Kelahiran, Rekap Kematian, Rekap Kolom/Kompelka, Daftar Keluarga. */
require_once __DIR__ . '/helpers.php';

function rekap_params(): array {
    $mode = get('mode', 'kelahiran');
    if (!in_array($mode, ['kelahiran', 'kematian'], true)) $mode = 'kelahiran';
    $dari = get('dari', date('Y-01-01'));
    $sampai = get('sampai', date('Y-m-d'));
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dari)) $dari = date('Y-01-01');
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $sampai)) $sampai = date('Y-m-d');
    if ($sampai < $dari) { $t = $dari; $dari = $sampai; $sampai = $t; }
    $status = get('status');
    if ($mode === 'kematian' && $status === '') $status = 'Meninggal';
    return [
        'mode' => $mode, 'dari' => $dari, 'sampai' => $sampai,
        'kolom' => get('kolom'), 'kompelka' => get('kompelka'), 'q' => get('q'), 'status' => $status,
    ];
}

function rekap_qs(array $p): string {
    return http_build_query($p);
}

function rekap_label(string $mode): string {
    return $mode === 'kematian' ? 'Rekap Kematian' : 'Rekap Kelahiran';
}

function rekap_rows(array $p): array {
    $where = []; $params = [];
    if ($p['mode'] === 'kematian') {
        $where[] = "tanggal_meninggal <> ''";
        $where[] = 'tanggal_meninggal BETWEEN ? AND ?';
        array_push($params, $p['dari'], $p['sampai']);
    } else {
        $where[] = "tanggal_lahir <> ''";
        $where[] = 'tanggal_lahir BETWEEN ? AND ?';
        array_push($params, $p['dari'], $p['sampai']);
    }
    if ($p['kolom'] !== '') { if ($p['kolom'] === '__kosong__') $where[] = "lingkungan = ''"; else { $where[] = 'lingkungan = ?'; $params[] = $p['kolom']; } }
    if ($p['kompelka'] !== '') { if ($p['kompelka'] === '__kosong__') $where[] = "kompelka = ''"; else { $where[] = 'kompelka = ?'; $params[] = $p['kompelka']; } }
    if ($p['q'] !== '') {
        $where[] = '(nama LIKE ? OR nama_keluarga LIKE ? OR lingkungan LIKE ? OR kompelka LIKE ?)';
        $like = '%' . $p['q'] . '%';
        array_push($params, $like, $like, $like, $like);
    }
    $st = db()->prepare('SELECT * FROM jemaat WHERE ' . implode(' AND ', $where) . ($p['mode'] === 'kematian' ? ' ORDER BY tanggal_meninggal ASC' : ' ORDER BY tanggal_lahir ASC'));
    $st->execute($params);
    $rows = $st->fetchAll();
    if ($p['status'] !== '') {
        if ($p['mode'] === 'kelahiran') $rows = array_values(array_filter($rows, fn($r) => $r['status'] === $p['status']));
    }
    if ($p['mode'] === 'kematian') {
        // Gabungkan data dari modul Sensus → Meninggal Dunia (jemaat sudah dihapus dari tabel jemaat)
        try {
            $s2 = db()->prepare('SELECT * FROM sensus_meninggal WHERE tanggal_meninggal BETWEEN ? AND ? ORDER BY tanggal_meninggal ASC');
            $s2->execute([$p['dari'], $p['sampai']]);
            foreach ($s2->fetchAll() as $r) {
                if ($p['kolom'] !== '') {
                    if ($p['kolom'] === '__kosong__') { if ($r['kolom'] !== '') continue; }
                    elseif ($r['kolom'] !== $p['kolom']) continue;
                }
                if ($p['kompelka'] !== '') {
                    if ($p['kompelka'] === '__kosong__') { if ($r['kompelka'] !== '') continue; }
                    elseif ($r['kompelka'] !== $p['kompelka']) continue;
                }
                if ($p['q'] !== '') {
                    $hay = $r['nama'] . ' ' . $r['nama_keluarga'] . ' ' . $r['kolom'] . ' ' . $r['penyebab'];
                    if (stripos($hay, $p['q']) === false) continue;
                }
                $rows[] = [
                    'id' => 0,
                    'nama' => $r['nama'],
                    'jenis_kelamin' => $r['jenis_kelamin'] !== '' ? $r['jenis_kelamin'] : 'L',
                    'tanggal_lahir' => $r['tanggal_lahir'],
                    'tanggal_meninggal' => $r['tanggal_meninggal'],
                    'nama_keluarga' => $r['nama_keluarga'],
                    'lingkungan' => $r['kolom'],
                    'kompelka' => $r['kompelka'],
                    'keterangan' => $r['penyebab'],
                    'status' => 'Meninggal',
                ];
            }
            usort($rows, fn($a, $b) => strcmp($a['tanggal_meninggal'], $b['tanggal_meninggal']));
        } catch (Throwable $e) { /* tabel belum ada */ }
    }
    return $rows;
}

function rekap_distinct(string $col): array {
    $allowed = ['lingkungan', 'kompelka'];
    if (!in_array($col, $allowed, true)) return [];
    return array_column(db()->query("SELECT DISTINCT $col AS v FROM jemaat WHERE $col <> '' ORDER BY $col COLLATE NOCASE")->fetchAll(), 'v');
}

/* ================= Rekap Kolom / Kompelka ================= */

function rekap_kolom_params(): array {
    $group = get('group', 'kolom');
    if (!in_array($group, ['kolom', 'kompelka'], true)) $group = 'kolom';
    $status = get('status', 'Aktif');
    if (!in_array($status, ['Aktif', 'Pindah', 'Meninggal', ''], true)) $status = 'Aktif';
    return ['group' => $group, 'status' => $status];
}

function rekap_kolom_data(array $p): array {
    $groupCol = $p['group'] === 'kompelka' ? 'kompelka' : 'lingkungan';
    $statusSql = $p['status'] !== '' ? "WHERE status = " . db()->quote($p['status']) : '';
    $rows = db()->query("SELECT * FROM jemaat $statusSql ORDER BY $groupCol COLLATE NOCASE")->fetchAll();

    $keys = ['L', 'P', 'Anak', 'Remaja', 'Pemuda', 'Ibu', 'Bapa', 'Lansia', 'Baptis', 'Sidi', 'TdkDomisili'];
    $emptyBucket = function () use ($keys) {
        $b = ['keluarga' => [], 'anggota' => 0];
        foreach ($keys as $k) $b[$k] = 0;
        return $b;
    };
    $groups = [];
    $totals = $emptyBucket();
    foreach ($rows as $r) {
        $key = trim((string)$r[$groupCol]);
        $label = $key !== '' ? $key : ($p['group'] === 'kompelka' ? '(Tanpa Kompelka)' : '(Tanpa Kolom)');
        if (!isset($groups[$label])) { $groups[$label] = $emptyBucket(); $groups[$label]['_key'] = $key; }
        $groups[$label]['anggota']++;
        $fam = trim((string)($r['nama_keluarga'] ?? ''));
        if ($fam !== '') $groups[$label]['keluarga'][$fam] = true;
        $totals['anggota']++;
        if ($fam !== '') $totals['keluarga'][$fam] = true;
        foreach ($keys as $k) {
            if (jemaat_dalam_segmen($r, $k)) { $groups[$label][$k]++; $totals[$k]++; }
        }
    }
    uksort($groups, fn($a, $b) => strnatcasecmp($a, $b));
    foreach ($groups as &$g) $g['keluarga'] = count($g['keluarga']);
    unset($g);
    $totals['keluarga'] = count($totals['keluarga']);
    return ['groups' => $groups, 'totals' => $totals, 'keys' => $keys];
}

function rekap_kolom_cols(): array {
    return [
        'keluarga' => 'Keluarga', 'anggota' => 'Anggota', 'L' => 'L', 'P' => 'P', 'Anak' => 'Anak',
        'Remaja' => 'Remaja', 'Pemuda' => 'Pemuda', 'Ibu' => 'Ibu', 'Bapa' => 'Bapa', 'Lansia' => 'Lansia',
        'Baptis' => 'Baptis', 'Sidi' => 'Sidi', 'TdkDomisili' => 'Tdk.Domisili',
    ];
}

/* ================= Daftar Keluarga ================= */

function keluarga_params(): array {
    return [
        'kolom' => get('kolom'),
        'kompelka' => get('kompelka'),
        'q' => get('q'),
    ];
}

function keluarga_rows(array $p): array {
    $where = ["nama_keluarga <> ''"]; $params = [];
    if ($p['kolom'] !== '') { if ($p['kolom'] === '__kosong__') $where[] = "lingkungan = ''"; else { $where[] = 'lingkungan = ?'; $params[] = $p['kolom']; } }
    if ($p['kompelka'] !== '') { if ($p['kompelka'] === '__kosong__') $where[] = "kompelka = ''"; else { $where[] = 'kompelka = ?'; $params[] = $p['kompelka']; } }
    if ($p['q'] !== '') {
        $where[] = '(nama_keluarga LIKE ? OR no_kk LIKE ? OR nama LIKE ?)';
        $like = '%' . $p['q'] . '%';
        array_push($params, $like, $like, $like);
    }
    $st = db()->prepare('SELECT * FROM jemaat WHERE ' . implode(' AND ', $where) . ' ORDER BY nama_keluarga COLLATE NOCASE ASC, nama COLLATE NOCASE ASC');
    $st->execute($params);
    $fam = [];
    foreach ($st->fetchAll() as $r) {
        $k = $r['nama_keluarga'];
        if (!isset($fam[$k])) {
            $fam[$k] = [
                'nama_keluarga' => $k, 'no_kk' => '', 'tanggal_nikah' => '', 'nikah_diteguhkan_oleh' => '',
                'jenis_tempat_tinggal' => '', 'penghasilan_bulanan' => '', 'jml' => 0, 'kolom' => [], 'kompelka' => [],
            ];
        }
        $f = &$fam[$k];
        $f['jml']++;
        foreach (['no_kk', 'tanggal_nikah', 'nikah_diteguhkan_oleh', 'jenis_tempat_tinggal', 'penghasilan_bulanan'] as $fld) {
            if ($f[$fld] === '' && trim((string)$r[$fld]) !== '') $f[$fld] = $r[$fld];
        }
        if ($r['lingkungan'] !== '') $f['kolom'][$r['lingkungan']] = true;
        if ($r['kompelka'] !== '') $f['kompelka'][$r['kompelka']] = true;
        unset($f);
    }
    foreach ($fam as &$f) {
        $f['kolom'] = implode(', ', array_keys($f['kolom']));
        $f['kompelka'] = implode(', ', array_keys($f['kompelka']));
    }
    unset($f);
    return array_values($fam);
}
