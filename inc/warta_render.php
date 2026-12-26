<?php
/**
 * Render isi Warta Jemaat menjadi blok-blok HTML.
 * Dipakai oleh warta_cetak.php (dipaginasi 4 halaman oleh JS) dan warta_word.php (unduhan .doc).
 */
require_once __DIR__ . '/helpers.php';

/**
 * Susun daftar blok warta.
 * @return array<int, array{key:string, html:string}>
 */
function warta_blocks(array $w): array {
    $pdo = db();
    $adaIsi = fn($s) => trim((string)$s) !== '';
    $pelMinggu = json_decode_arr($w['pelayanan_minggu']);
    $pelDepan = json_decode_arr($w['pelayanan_depan']);
    $pers = json_decode_arr($w['persembahan_detail']);
    $bipra = json_decode_arr($w['ibadah_bipra']);
    $subuhRows = json_decode_arr($w['ibadah_subuh_detail']);
    $matrix = json_decode_arr($w['persembahan_matrix']);
    $rinci = json_decode_arr($w['persembahan_rinci']);
    $pelhut = json_decode_arr($w['pelayanan_ibadah_hut']);

    $edisi = $w['tanggal'];
    $tanggalDepan = $w['tanggal_depan'] !== '' ? $w['tanggal_depan'] : date('Y-m-d', strtotime($edisi . ' +7 days'));
    $bulanNama = ['01'=>'Januari','02'=>'Februari','03'=>'Maret','04'=>'April','05'=>'Mei','06'=>'Juni','07'=>'Juli','08'=>'Agustus','09'=>'September','10'=>'Oktober','11'=>'November','12'=>'Desember'];
    $bl = date('m', strtotime($edisi));
    $th = date('Y', strtotime($edisi));
    $bulanTahun = strtoupper(($bulanNama[$bl] ?? '') . ' ' . $th);
    $t = form_toggles();

    $hutManual = trim((string)$w['hut']);
    $hutInfo = warta_hut_rows($edisi);
    $hutRange = strtoupper(rentang_tanggal_indo($edisi));
    $fmtTgl = fn($ymd) => $ymd !== '' ? strtoupper(tanggal_indo($ymd)) : '';
    $fmtNum = fn($n) => ((int)$n) > 0 ? number_format((int)$n, 0, ',', '.') : '-';

    $matrixRows = []; $mt = ['m1'=>0,'m2'=>0,'m3'=>0,'m4'=>0,'jumlah'=>0,'diakonia'=>0];
    foreach ($matrix as $r) {
        $v = [];
        foreach (['m1','m2','m3','m4','diakonia'] as $f) $v[$f] = (int)preg_replace('/[^0-9]/', '', (string)($r[$f] ?? ''));
        if (trim((string)($r['uraian'] ?? '')) === '' && !array_filter($v)) continue;
        $v['uraian'] = trim((string)($r['uraian'] ?? ''));
        $v['jumlah'] = $v['m1'] + $v['m2'] + $v['m3'] + $v['m4'];
        foreach ($mt as $k => $x) $mt[$k] += $v[$k];
        $matrixRows[] = $v;
    }
    $rinciRows = [];
    foreach (persembahan_rinci_fields() as $cat => $lbl) {
        $items = []; $sub = 0;
        foreach (($rinci[$cat] ?? []) as $it) {
            $nama = trim((string)($it['nama'] ?? ''));
            $jml = (int)preg_replace('/[^0-9]/', '', (string)($it['jumlah'] ?? ''));
            if ($nama === '' && $jml === 0) continue;
            $items[] = ['nama' => $nama, 'jumlah' => $jml];
            $sub += $jml;
        }
        if ($items) $rinciRows[$lbl] = ['items' => $items, 'sub' => $sub];
    }
    $persLama = []; $persLamaTotal = 0;
    foreach (persembahan_fields() as $k => $label) {
        $v = (int)($pers[$k] ?? 0);
        if ($v > 0) { $persLama[$label] = $v; $persLamaTotal += $v; }
    }
    $persAuto = null;
    if (!$matrixRows && !$rinciRows && !$persLama) {
        $mulai = date('Y-m-01', strtotime($edisi));
        $akhir = date('Y-m-t', strtotime($edisi));
        $s = $pdo->prepare("SELECT COALESCE(SUM(jumlah),0) FROM transaksi WHERE jenis = 'masuk' AND tanggal BETWEEN ? AND ? AND kategori LIKE 'Persembahan%'");
        $s->execute([$mulai, $akhir]);
        $sum = (int)$s->fetchColumn();
        if ($sum > 0) $persAuto = $sum;
    }

    $barisPel = function (array $p) {
        $out = '';
        foreach (pelayanan_fields() as $k => $label) {
            $v = trim((string)($p[$k] ?? ''));
            if ($v === '') continue;
            $lines = array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $v)), fn($x) => $x !== '');
            $out .= '<tr><td class="k">' . h($label) . '</td><td class="s">:</td><td class="v">' . nl2br(h(implode("\n", $lines))) . '</td></tr>';
        }
        return $out;
    };

    $blocks = [];
    $add = function (string $key, string $html) use (&$blocks) {
        if (trim($html) !== '') $blocks[] = ['key' => $key, 'html' => $html];
    };

    // --- Kepala warta (selalu di halaman 1) ---
    $head = '<div class="w-head-title">' . h(kop_surat('warta')['judul']) . '</div>'
        . kop_gereja_html('', 'warta')
        . '<div class="w-edisi">Edisi <strong>' . h(tanggal_indo($edisi, true)) . '</strong>' . ($adaIsi($w['nomor']) ? ' &nbsp;·&nbsp; No. ' . h($w['nomor']) : '') . '</div>';
    if (!empty($t['w_meta']) && ($adaIsi($w['tata_ibadat']) || $adaIsi($w['pembacaan_alkitab']) || $adaIsi($w['tema_bulanan']) || $adaIsi($w['tema_mingguan']))) {
        $head .= '<table class="w-meta">';
        if ($adaIsi($w['tata_ibadat'])) $head .= '<tr><td class="k">TATA IBADAT</td><td class="s">:</td><td class="v">' . h($w['tata_ibadat']) . '</td></tr>';
        if ($adaIsi($w['pembacaan_alkitab'])) $head .= '<tr><td class="k">PEMBACAAN ALKITAB</td><td class="s">:</td><td class="v">' . h($w['pembacaan_alkitab']) . '</td></tr>';
        if ($adaIsi($w['tema_bulanan'])) $head .= '<tr><td class="k">TEMA BULANAN</td><td class="s">:</td><td class="v">' . h($w['tema_bulanan']) . '</td></tr>';
        if ($adaIsi($w['tema_mingguan'])) $head .= '<tr><td class="k">TEMA MINGGUAN</td><td class="s">:</td><td class="v">' . h($w['tema_mingguan']) . '</td></tr>';
        $head .= '</table>';
    }
    $add('kepala', $head);

    if (!empty($t['w_pelayanan'])) {
        $rowsMinggu = $barisPel($pelMinggu);
        if ($rowsMinggu !== '') $add('pelayanan', '<table class="w-pel">' . $rowsMinggu . '</table>');
    }

    if (!empty($t['w_depan'])) {
        $rowsDepan = $barisPel($pelDepan);
        if ($rowsDepan !== '') {
            $add('depan', '<div class="w-sec">Informasi Ibadah Minggu, ' . h(strtoupper(tanggal_indo($tanggalDepan))) . '</div><table class="w-pel">' . $rowsDepan . '</table>');
        }
    }

    if (!empty($t['w_bipra']) && $bipra) {
        $rows = '';
        foreach ($bipra as $r) {
            if (implode('', array_map('trim', array_map('strval', $r))) === '') continue;
            $rows .= '<tr><td><strong>' . h($r['komisi'] ?? '') . '</strong></td><td>' . h($r['hari_tanggal'] ?? '') . '</td><td>' . h($r['waktu'] ?? '') . '</td><td>' . h($r['tempat'] ?? '') . '</td><td>' . h($r['keluarga'] ?? '') . '</td><td>' . h($r['kolom'] ?? '') . '</td><td>' . h($r['khadim'] ?? '') . '</td></tr>';
        }
        if ($rows !== '') {
            $add('bipra', '<div class="w-sec">Informasi Ibadah Komisi BIPRA / Komisi Kerja Jemaat</div><table class="data sm"><thead><tr><th style="width:90px">Komisi</th><th style="width:120px">Hari / Tanggal</th><th style="width:48px">Waktu</th><th>Tempat</th><th>Keluarga</th><th style="width:48px">Kolom</th><th>Khadim</th></tr></thead><tbody>' . $rows . '</tbody></table>');
        }
    }

    if (!empty($t['w_hut'])) {
        $html = '<div class="w-sec">Jemaat yang Ber-HUT Kelahiran dan Perkawinan</div><div class="w-sub">Tanggal ' . h($hutRange) . '</div>';
        if ($hutManual !== '') {
            $html .= '<ul class="w-list">';
            foreach (array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $hutManual))) as $line) $html .= '<li>' . h($line) . '</li>';
            $html .= '</ul>';
        } else {
            if ($hutInfo['kelahiran']) {
                $html .= '<table class="data sm"><thead><tr><th style="width:24px">No</th><th>Nama</th><th style="width:110px">Tanggal Lahir</th><th style="width:40px">HUT</th><th>Keluarga</th><th style="width:40px">Klm</th></tr></thead><tbody>';
                foreach ($hutInfo['kelahiran'] as $i => $r) {
                    $html .= '<tr><td>' . ($i + 1) . '</td><td><strong>' . h($r['nama']) . '</strong></td><td>' . h($fmtTgl($r['tanggal_asli'])) . '</td><td class="num">' . (int)$r['hut_ke'] . '</td><td>' . h($r['keluarga'] !== '' ? $r['keluarga'] : '-') . '</td><td>' . h($r['klm'] !== '' ? $r['klm'] : '-') . '</td></tr>';
                }
                $html .= '</tbody></table>';
            }
            if ($hutInfo['pernikahan']) {
                $html .= '<table class="data sm" style="margin-top:8px"><thead><tr><th style="width:24px">No</th><th style="width:40px">HUT</th><th style="width:130px">Tanggal / Tahun Nikah</th><th style="width:40px">Klm</th><th>Nama Keluarga</th></tr></thead><tbody>';
                foreach ($hutInfo['pernikahan'] as $i => $r) {
                    $html .= '<tr><td>' . ($i + 1) . '</td><td class="num">' . (int)$r['hut_ke'] . '</td><td>' . h($fmtTgl($r['tanggal_asli'])) . '</td><td>' . h($r['klm'] !== '' ? $r['klm'] : '-') . '</td><td><strong>' . h($r['keluarga']) . '</strong></td></tr>';
                }
                $html .= '</tbody></table>';
            }
            if (!$hutInfo['kelahiran'] && !$hutInfo['pernikahan']) {
                $html .= '<div class="w-empty">Tidak ada jemaat yang ber-HUT pada rentang tanggal ini.</div>';
            }
        }
        $add('hut', $html);
    }

    if (!empty($t['w_subuh'])) {
        $rows = ''; $n = 0;
        foreach ($subuhRows as $r) {
            if (implode('', array_map('trim', array_map('strval', $r))) === '') continue;
            $n++;
            $rows .= '<tr><td>' . $n . '</td><td><strong>' . h($r['hari'] ?? '') . '</strong>' . (($r['tanggal'] ?? '') !== '' ? '<br>' . h(tanggal_indo($r['tanggal'])) : '') . '</td><td>' . h($r['pemimpin'] ?? '') . '</td><td>' . h($r['ket'] ?? '') . '</td></tr>';
        }
        if ($rows !== '') {
            $add('subuh', '<div class="w-sec">Jadwal Pemimpin Ibadah Subuh</div><table class="data sm"><thead><tr><th style="width:24px">No</th><th style="width:170px">Hari / Tanggal</th><th>Penanggung Jawab / Pemimpin Ibadah Subuh</th><th style="width:90px">Ket.</th></tr></thead><tbody>' . $rows . '</tbody></table>');
        } elseif ($adaIsi($w['ibadah_subuh'])) {
            $add('subuh', '<div class="w-sec">Jadwal Pemimpin Ibadah Subuh</div><p class="w-note">' . h($w['ibadah_subuh']) . '</p>');
        }
    }

    if (!empty($t['w_renungan']) && ($adaIsi($w['renungan_judul']) || $adaIsi($w['renungan_isi']))) {
        $html = '<div class="w-sec">Renungan' . ($adaIsi($w['renungan_judul']) ? ' — ' . h($w['renungan_judul']) : '') . '</div>';
        if ($adaIsi($w['renungan_isi'])) $html .= '<p class="w-note">' . h($w['renungan_isi']) . '</p>';
        $add('renungan', $html);
    }

    // --- Persembahan ---
    if (!empty($t['w_persembahan']) && $matrixRows) {
        $html = '<div class="w-sec">Persembahan Bulan ' . h($bulanTahun) . '</div>';
        $html .= '<table class="data sm w-mt"><thead><tr><th style="width:110px">Uraian</th><th class="num">Minggu I</th><th class="num">Minggu II</th><th class="num">Minggu III</th><th class="num">Minggu IV</th><th class="num">Jumlah</th><th class="num">Pundi Diakonia</th></tr></thead><tbody>';
        foreach ($matrixRows as $r) {
            $html .= '<tr><td>' . h($r['uraian']) . '</td><td class="num">' . h($fmtNum($r['m1'])) . '</td><td class="num">' . h($fmtNum($r['m2'])) . '</td><td class="num">' . h($fmtNum($r['m3'])) . '</td><td class="num">' . h($fmtNum($r['m4'])) . '</td><td class="num"><strong>' . h($fmtNum($r['jumlah'])) . '</strong></td><td class="num">' . h($fmtNum($r['diakonia'])) . '</td></tr>';
        }
        $html .= '</tbody><tfoot><tr style="font-weight:700; background:#f1f1f1"><td>Jumlah</td><td class="num">' . h($fmtNum($mt['m1'])) . '</td><td class="num">' . h($fmtNum($mt['m2'])) . '</td><td class="num">' . h($fmtNum($mt['m3'])) . '</td><td class="num">' . h($fmtNum($mt['m4'])) . '</td><td class="num">' . h($fmtNum($mt['jumlah'])) . '</td><td class="num">' . h($fmtNum($mt['diakonia'])) . '</td></tr></tfoot></table>';
        $add('persembahan-matrik', $html);
    }

    if (!empty($t['w_persembahan_rinci']) && $rinciRows) {
        $first = true;
        foreach ($rinciRows as $lbl => $grp) {
            $html = '';
            if ($first && (empty($t['w_persembahan']) || !$matrixRows)) {
                $html .= '<div class="w-sec">Persembahan Bulan ' . h($bulanTahun) . '</div>';
            }
            $first = false;
            $html .= '<div class="w-subsec">' . h($lbl) . '</div><table class="w-rinci">';
            foreach ($grp['items'] as $i => $it) {
                $html .= '<tr><td class="no">' . ($i + 1) . '.</td><td>' . h($it['nama'] !== '' ? $it['nama'] : '-') . '</td><td class="amt">' . h($fmtNum($it['jumlah'])) . '</td></tr>';
            }
            $html .= '<tr class="sub"><td></td><td>Jumlah</td><td class="amt">' . h($fmtNum($grp['sub'])) . '</td></tr></table>';
            $add('rinci-' . substr(md5($lbl), 0, 6), $html);
        }
    }

    if ((empty($matrixRows) && empty($rinciRows) && ($persLama || $persAuto !== null)) && (!empty($t['w_persembahan']) || !empty($t['w_persembahan_rinci']))) {
        $html = '<div class="w-sec">Persembahan Bulan ' . h($bulanTahun) . '</div>';
        if ($persLama) {
            $html .= '<table class="w-pers">';
            foreach ($persLama as $label => $val) $html .= '<tr><td>' . h($label) . '</td><td class="num">' . h(rupiah($val)) . '</td></tr>';
            $html .= '<tr class="total"><td>JUMLAH</td><td class="num">' . h(rupiah($persLamaTotal)) . '</td></tr></table>';
        } elseif ($persAuto !== null) {
            $html .= '<table class="w-pers"><tr><td>TOTAL PERSEMBAHAN BULAN ' . h($bulanTahun) . '</td><td class="num">' . h(rupiah($persAuto)) . '</td></tr></table>';
        }
        $add('persembahan-lama', $html);
    }

    if ($adaIsi($w['persembahan'])) {
        $add('catatan-persembahan', '<p class="w-note">' . h($w['persembahan']) . '</p>');
    }

    if (!empty($t['w_pelayanan_hut']) && $pelhut) {
        $rows = ''; $n = 0;
        foreach ($pelhut as $r) {
            if (implode('', array_map('trim', array_map('strval', $r))) === '') continue;
            $n++;
            $rows .= '<tr><td>' . $n . '</td><td><strong>' . h($r['nama'] ?? '') . '</strong></td><td>' . h($r['wilayah'] ?? '') . '</td></tr>';
        }
        if ($rows !== '') {
            $add('pelayanan-hut', '<div class="w-sec">Pelayanan Ibadah dan HUT</div><div class="w-sub">' . h($bulanTahun) . '</div><table class="data sm"><thead><tr><th style="width:24px">No</th><th>Nama Pelayan</th><th style="width:180px">Wilayah / Kolom</th></tr></thead><tbody>' . $rows . '</tbody></table>');
        }
    }

    if (setting('pendeta_jemaat') !== '') {
        $add('ttd', '<div class="ttd"><div class="ttd-box"><div>' . h(setting('kota') !== '' ? setting('kota') . ', ' : '') . h(tanggal_indo($edisi)) . '</div><div>Pendeta Jemaat</div><div class="ttd-space"></div><div class="ttd-name">' . h(setting('pendeta_jemaat')) . '</div></div></div>');
    }

    $add('footer', '<div class="footer-note">Warta Jemaat ' . h(nama_jemaat_tampil()) . ' · Dicetak ' . h(date('d/m/Y H:i')) . '</div>');

    return $blocks;
}

/** HTML isi warta (blok-blok dibungkus <section class="wblk">). */
function warta_sheet_html(array $w, bool $forWord = false): string {
    $blocks = warta_blocks($w);
    $out = '';
    foreach ($blocks as $i => $b) {
        $cls = 'wblk wblk-' . preg_replace('/[^a-z0-9-]/i', '', $b['key']);
        $out .= '<section class="' . $cls . '">' . $b['html'] . '</section>';
    }
    return $out;
}
