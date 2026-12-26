<?php
/** Logika bersama rekap HUT Pribadi & HUT Pernikahan. */
require_once __DIR__ . '/helpers.php';

function hut_jenis_label(string $jenis): string {
    return $jenis === 'pernikahan' ? 'HUT Pernikahan' : 'HUT Pribadi';
}

function hut_jenis_slug(string $jenis): string {
    return $jenis === 'pernikahan' ? 'HUT_Pernikahan' : 'HUT_Pribadi';
}

function hut_field_tanggal(string $jenis): string {
    return $jenis === 'pernikahan' ? 'tanggal_nikah' : 'tanggal_lahir';
}

/** Ambil & normalkan parameter filter dari GET. */
function hut_params(): array {
    $jenis = get('jenis', 'pribadi');
    if (!in_array($jenis, ['pribadi', 'pernikahan'], true)) $jenis = 'pribadi';
    $dari = get('dari', date('Y-m-d'));
    $sampai = get('sampai', date('Y-m-d', strtotime('+30 days')));
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dari)) $dari = date('Y-m-d');
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $sampai)) $sampai = date('Y-m-d', strtotime('+30 days'));
    if ($sampai < $dari) { $t = $dari; $dari = $sampai; $sampai = $t; }
    return [
        'jenis' => $jenis,
        'dari' => $dari,
        'sampai' => $sampai,
        'kolom' => get('kolom'),
        'kompelka' => get('kompelka'),
        'q' => get('q'),
    ];
}

/** Nilai unik kolom/lingkungan & kompelka untuk dropdown filter. */
function hut_distinct(string $col): array {
    $allowed = ['lingkungan', 'kompelka'];
    if (!in_array($col, $allowed, true)) return [];
    $out = [];
    foreach (db()->query("SELECT DISTINCT $col AS v FROM jemaat WHERE $col <> '' ORDER BY $col COLLATE NOCASE") as $r) $out[] = $r['v'];
    return $out;
}

/**
 * Daftar jemaat yang ber-HUT pada rentang tanggal [dari, sampai].
 * Satu baris per kejadian (bila rentang melewati tahun, bisa >1 baris untuk orang yang sama).
 */
function hut_rows(array $p): array {
    $field = hut_field_tanggal($p['jenis']);
    $where = ["status = 'Aktif'", "$field <> ''"];
    $params = [];
    if ($p['kolom'] !== '') { $where[] = 'lingkungan = ?'; $params[] = $p['kolom']; }
    if ($p['kompelka'] !== '') { $where[] = 'kompelka = ?'; $params[] = $p['kompelka']; }
    if ($p['q'] !== '') {
        $where[] = '(nama LIKE ? OR nama_keluarga LIKE ? OR lingkungan LIKE ? OR kompelka LIKE ?)';
        $like = '%' . $p['q'] . '%';
        array_push($params, $like, $like, $like, $like);
    }
    $st = db()->prepare('SELECT * FROM jemaat WHERE ' . implode(' AND ', $where) . ' ORDER BY nama COLLATE NOCASE ASC');
    $st->execute($params);

    $dariTs = strtotime($p['dari'] . ' 00:00:00');
    $sampaiTs = strtotime($p['sampai'] . ' 23:59:59');
    $y1 = (int)date('Y', $dariTs);
    $y2 = (int)date('Y', $sampaiTs);

    $rows = [];
    foreach ($st->fetchAll() as $r) {
        $asli = strtotime($r[$field]);
        if (!$asli) continue;
        $mm = (int)date('n', $asli);
        $dd = (int)date('j', $asli);
        $yy = (int)date('Y', $asli);
        for ($y = $y1; $y <= $y2; $y++) {
            if (!checkdate($mm, $dd, $y)) continue;
            $occ = mktime(12, 0, 0, $mm, $dd, $y);
            if ($occ < $dariTs || $occ > $sampaiTs) continue;
            $ke = $y - $yy;
            if ($ke < 1) continue;
            $rows[] = [
                'nama' => $r['nama'],
                'jk' => $r['jenis_kelamin'] === 'P' ? 'P' : 'L',
                'tanggal' => date('Y-m-d', $occ),
                'tanggal_asli' => $r[$field],
                'hut_ke' => $ke,
                'keluarga' => $r['nama_keluarga'] ?? '',
                'kolom' => $r['lingkungan'],
                'kompelka' => $r['kompelka'] ?? '',
                'ts' => $occ,
            ];
        }
    }
    usort($rows, function ($a, $b) {
        if ($a['ts'] !== $b['ts']) return $a['ts'] <=> $b['ts'];
        return strcasecmp($a['nama'], $b['nama']);
    });
    return $rows;
}

function hut_qs(array $p): string {
    return http_build_query([
        'jenis' => $p['jenis'], 'dari' => $p['dari'], 'sampai' => $p['sampai'],
        'kolom' => $p['kolom'], 'kompelka' => $p['kompelka'], 'q' => $p['q'],
    ]);
}
