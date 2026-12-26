<?php
require_once __DIR__ . '/inc/layout.php';
$u = require_login();
$pdo = db();
$id = (int)get('id');

$row = [
    'nomor' => '', 'tanggal' => date('Y-m-d'),
    'tata_ibadat' => '', 'pembacaan_alkitab' => '', 'tema_bulanan' => '', 'tema_mingguan' => '',
    'pelayanan_minggu' => '', 'tanggal_depan' => '', 'pelayanan_depan' => '',
    'hut' => '', 'ibadah_subuh' => '',
    'renungan_judul' => '', 'renungan_isi' => '',
    'pelayanan' => '', 'pokok_doa' => '', 'pengumuman' => '',
    'persembahan' => '', 'persembahan_detail' => '',
    'ibadah_bipra' => '', 'ibadah_subuh_detail' => '', 'persembahan_matrix' => '',
    'persembahan_rinci' => '', 'pelayanan_ibadah_hut' => '',
];
if ($id) {
    $st = $pdo->prepare('SELECT * FROM warta WHERE id = ?');
    $st->execute([$id]);
    $found = $st->fetch();
    if (!$found) { flash('Warta tidak ditemukan.', 'err'); redirect('warta.php'); }
    $row = array_merge($row, $found);
}

$BIPRA_F = ['komisi','hari_tanggal','waktu','tempat','keluarga','kolom','khadim'];
$SUBUH_F = ['hari','tanggal','pemimpin','ket'];
$MATRIX_F = ['uraian','m1','m2','m3','m4','diakonia'];
$RINCI_F = ['nama','jumlah'];
$PELHUT_F = ['nama','wilayah'];

$bipra = json_decode_arr($row['ibadah_bipra']);
$subuh = json_decode_arr($row['ibadah_subuh_detail']);
$matrix = json_decode_arr($row['persembahan_matrix']);
$rinci = json_decode_arr($row['persembahan_rinci']);
$pelhut = json_decode_arr($row['pelayanan_ibadah_hut']);

/** Nilai awal untuk warta baru */
if (!$id && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $edisi = $row['tanggal'];
    $pelMinggu = []; $pelDepan = [];
    // Ibadah komisi: ambil dari modul Jadwal Ibadah dalam rentang HUT
    [$ra, $rb] = hut_range_dates($edisi);
    $s = $pdo->prepare("SELECT * FROM ibadah WHERE tanggal BETWEEN ? AND ? AND jenis <> 'Ibadah Minggu' ORDER BY tanggal ASC, jam ASC");
    $s->execute([$ra, $rb]);
    foreach ($s->fetchAll() as $ib) {
        $bipra[] = [
            'komisi' => preg_replace('/^Ibadah\s+/i', '', (string)$ib['jenis']),
            'hari_tanggal' => tanggal_indo($ib['tanggal'], true),
            'waktu' => substr((string)$ib['jam'], 0, 5),
            'tempat' => $ib['tempat'],
            'keluarga' => $ib['lingkungan'],
            'kolom' => '',
            'khadim' => $ib['pengkhotbah'],
        ];
    }
    // Jadwal ibadah subuh: 6 hari mulai tanggal edisi
    $ts = strtotime($edisi) ?: time();
    for ($i = 0; $i < 6; $i++) {
        $d = date('Y-m-d', strtotime("+$i day", $ts));
        $hari = nama_hari_indo($d);
        $subuh[] = ['hari' => $hari === 'Senin' ? 'Senin Berdoa' : $hari, 'tanggal' => $d, 'pemimpin' => '', 'ket' => ''];
    }
    $matrix = persembahan_matrix_preset();
    // Pelayanan Ibadah dan HUT: dari data pendeta aktif
    foreach ($pdo->query("SELECT * FROM pendeta WHERE aktif = 1 ORDER BY id ASC")->fetchAll() as $pd) {
        $nm = trim($pd['gelar_depan'] . ' ' . $pd['nama'] . ($pd['gelar_belakang'] !== '' ? ', ' . $pd['gelar_belakang'] : ''));
        $pelhut[] = ['nama' => $nm, 'wilayah' => ''];
    }
}
if (!is_array($pelMinggu ?? null)) $pelMinggu = json_decode_arr($row['pelayanan_minggu']);
if (!is_array($pelDepan ?? null)) $pelDepan = json_decode_arr($row['pelayanan_depan']);
$error = '';

function rows_from_post(string $key, array $fields): array {
    $raw = $_POST[$key] ?? [];
    if (!is_array($raw)) return [];
    $out = [];
    foreach ($raw as $r) {
        if (!is_array($r)) continue;
        $line = []; $any = false;
        foreach ($fields as $f) {
            $v = trim((string)($r[$f] ?? ''));
            $line[$f] = $v;
            if ($v !== '') $any = true;
        }
        if ($any) $out[] = $line;
    }
    return $out;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach (['nomor','tanggal','tata_ibadat','pembacaan_alkitab','tema_bulanan','tema_mingguan','tanggal_depan','hut','renungan_judul','renungan_isi','persembahan'] as $k) {
        $row[$k] = post($k);
    }
    foreach (pelayanan_fields() as $k => $label) {
        $pelMinggu[$k] = trim((string)($_POST['pel_minggu'][$k] ?? ''));
        $pelDepan[$k] = trim((string)($_POST['pel_depan'][$k] ?? ''));
    }
    $bipra = rows_from_post('bipra', $BIPRA_F);
    $subuh = rows_from_post('subuh', $SUBUH_F);
    $pelhut = rows_from_post('pelhut', $PELHUT_F);
    $matrix = rows_from_post('matrix', $MATRIX_F);
    foreach ($matrix as &$m) {
        foreach (['m1','m2','m3','m4','diakonia'] as $f) {
            $n = number_rupiah_input($m[$f] ?? '');
            $m[$f] = $n > 0 ? (string)$n : '';
        }
    }
    unset($m);
    $rinci = [];
    foreach (persembahan_rinci_fields() as $cat => $lbl) {
        $items = [];
        $raw = $_POST['rinci'][$cat] ?? [];
        if (is_array($raw)) {
            foreach ($raw as $it) {
                if (!is_array($it)) continue;
                $nama = trim((string)($it['nama'] ?? ''));
                $jml = number_rupiah_input((string)($it['jumlah'] ?? ''));
                if ($nama !== '' || $jml > 0) $items[] = ['nama' => $nama, 'jumlah' => $jml > 0 ? (string)$jml : ''];
            }
        }
        $rinci[$cat] = $items;
    }
    if ($row['tanggal'] === '') {
        $error = 'Tanggal edisi wajib diisi.';
    } else {
        if ($row['tanggal_depan'] === '') $row['tanggal_depan'] = date('Y-m-d', strtotime($row['tanggal'] . ' +7 days'));
        $row['pelayanan_minggu'] = json_encode($pelMinggu, JSON_UNESCAPED_UNICODE);
        $row['pelayanan_depan'] = json_encode($pelDepan, JSON_UNESCAPED_UNICODE);
        $row['ibadah_bipra'] = json_encode($bipra, JSON_UNESCAPED_UNICODE);
        $row['ibadah_subuh_detail'] = json_encode($subuh, JSON_UNESCAPED_UNICODE);
        $row['persembahan_matrix'] = json_encode($matrix, JSON_UNESCAPED_UNICODE);
        $row['persembahan_rinci'] = json_encode($rinci, JSON_UNESCAPED_UNICODE);
        $row['pelayanan_ibadah_hut'] = json_encode($pelhut, JSON_UNESCAPED_UNICODE);
        $cols = ['nomor','tanggal','tata_ibadat','pembacaan_alkitab','tema_bulanan','tema_mingguan','pelayanan_minggu','tanggal_depan','pelayanan_depan','hut','renungan_judul','renungan_isi','persembahan','persembahan_detail','ibadah_bipra','ibadah_subuh_detail','persembahan_matrix','persembahan_rinci','pelayanan_ibadah_hut'];
        $vals = [];
        foreach ($cols as $c) $vals[] = $row[$c];
        if ($id) {
            $vals[] = $id;
            $pdo->prepare('UPDATE warta SET ' . implode(' = ?, ', $cols) . ' = ?, updated_at = datetime(\'now\',\'localtime\') WHERE id = ?')->execute($vals);
            flash('Warta jemaat berhasil diperbarui.');
        } else {
            $vals[] = (int)$u['id'];
            $pdo->prepare('INSERT INTO warta (' . implode(', ', $cols) . ', created_by) VALUES (' . rtrim(str_repeat('?, ', count($cols)), ', ') . ', ?)')->execute($vals);
            flash('Warta jemaat berhasil disimpan.');
        }
        redirect('warta.php');
    }
} else {
    if ($row['tanggal_depan'] === '' && $row['tanggal'] !== '') {
        $row['tanggal_depan'] = date('Y-m-d', strtotime($row['tanggal'] . ' +7 days'));
    }
}

$defaultPel = ['khadim'=>'', 'penyelenggara'=>'', 'pujian'=>'', 'piket'=>'', 'penerima_tamu'=>'', 'penghitungan_persembahan'=>'', 'warta'=>'', 'orgenis'=>'', 'singers'=>'', 'jabat_tangan'=>''];
$pelMinggu = array_merge($defaultPel, array_intersect_key($pelMinggu, $defaultPel));
$pelDepan = array_merge($defaultPel, array_intersect_key($pelDepan, $defaultPel));
if (!$bipra) $bipra = [array_fill_keys($BIPRA_F, '')];
if (!$subuh) $subuh = [array_fill_keys($SUBUH_F, '')];
if (!$matrix) $matrix = persembahan_matrix_preset();
if (!$pelhut) $pelhut = [array_fill_keys($PELHUT_F, '')];
foreach (persembahan_rinci_fields() as $cat => $lbl) {
    if (!isset($rinci[$cat]) || !is_array($rinci[$cat])) $rinci[$cat] = [];
    if (!$rinci[$cat]) $rinci[$cat] = [array_fill_keys($RINCI_F, '')];
}
$hutInfo = $row['tanggal'] !== '' ? warta_hut_rows($row['tanggal']) : ['kelahiran'=>[], 'pernikahan'=>[], 'mulai'=>$row['tanggal'], 'akhir'=>$row['tanggal']];
$hutRangeText = $row['tanggal'] !== '' ? rentang_tanggal_indo($row['tanggal']) : '-';
[$hutOff, $hutDays] = hut_range_settings();

layout_head($id ? 'Ubah Warta Jemaat' : 'Buat Warta Jemaat', 'warta.php');
?>
<?php if ($error): ?><div class="flash flash-err"><?= h($error) ?></div><?php endif; ?>

<form method="post" id="warta-form">
<?= csrf_field() ?>

<div class="card">
  <div class="card-head">
    <div><h2>Edisi &amp; Tema</h2><p class="sub">Bagian atas warta — nomor edisi, tanggal, tata ibadat dan tema.</p></div>
    <div class="btn-row">
      <?php if ($id): ?><a class="btn btn-ghost btn-sm" href="warta_cetak.php?id=<?= $id ?>" target="_blank">🖨 Cetak</a><?php endif; ?>
      <a class="btn btn-ghost btn-sm" href="warta.php">← Kembali</a>
    </div>
  </div>
  <div class="form-grid">
    <div class="field"><label>Tanggal Edisi *</label><input type="date" name="tanggal" id="f-tanggal" value="<?= h($row['tanggal']) ?>" required></div>
    <div class="field"><label>Nomor Edisi (opsional)</label><input type="text" name="nomor" value="<?= h($row['nomor']) ?>" placeholder="mis. 51/XLV/2026"></div>
    <?php if (form_enabled('w_meta')): ?>
      <div class="field"><label>Tata Ibadat</label><input type="text" name="tata_ibadat" value="<?= h($row['tata_ibadat']) ?>" placeholder="mis. Minggu Adven Bentuk III"></div>
      <div class="field"><label>Pembacaan Alkitab</label><input type="text" name="pembacaan_alkitab" value="<?= h($row['pembacaan_alkitab']) ?>" placeholder="mis. Maleakhi 4:1-6"></div>
      <div class="field full"><label>Tema Bulanan</label><input type="text" name="tema_bulanan" value="<?= h($row['tema_bulanan']) ?>" placeholder="mis. “Hamba Yang Teguh Berkomitmen Melayani Gereja-Nya”"></div>
      <div class="field full"><label>Tema Mingguan</label><input type="text" name="tema_mingguan" value="<?= h($row['tema_mingguan']) ?>" placeholder="mis. “Kamu Yang Takut Akan Nama-Ku Bagimu Akan Terbit Surya Kebenaran”"></div>
    <?php endif; ?>
  </div>
</div>

<?php if (form_enabled('w_pelayanan')): ?>
<div class="card">
  <div class="card-head">
    <div><h2>Pelayanan Ibadah Minggu Ini</h2><p class="sub">Baris yang dikosongkan tidak dicetak.</p></div>
  </div>
  <div class="form-grid">
    <?php foreach (pelayanan_fields() as $k => $label): ?>
      <div class="field">
        <label><?= h($label) ?></label>
        <input type="text" name="pel_minggu[<?= h($k) ?>]" value="<?= h($pelMinggu[$k] ?? '') ?>" placeholder="<?= h($label) ?>">
      </div>
    <?php endforeach; ?>
  </div>
</div>
<?php endif; ?>

<?php if (form_enabled('w_depan')): ?>
<div class="card">
  <div class="card-head">
    <div><h2>Informasi Ibadah Minggu Depan</h2><p class="sub">Tanggal otomatis 7 hari setelah edisi ini (bisa diubah).</p></div>
  </div>
  <div class="form-grid">
    <div class="field"><label>Tanggal Ibadah Minggu Depan</label><input type="date" name="tanggal_depan" value="<?= h($row['tanggal_depan']) ?>"></div>
    <div class="field"></div>
    <?php foreach (pelayanan_fields() as $k => $label): ?>
      <div class="field">
        <label><?= h($label) ?></label>
        <input type="text" name="pel_depan[<?= h($k) ?>]" value="<?= h($pelDepan[$k] ?? '') ?>" placeholder="<?= h($label) ?>">
      </div>
    <?php endforeach; ?>
  </div>
</div>
<?php endif; ?>

<?php if (form_enabled('w_bipra')): ?>
<div class="card" id="rep-bipra" data-name="bipra">
  <div class="card-head">
    <div><h2>Informasi Ibadah Komisi BIPRA / Komisi Kerja Jemaat</h2>
      <p class="sub">Tabel jadwal ibadah tiap komisi. Baris otomatis terisi dari modul Jadwal Ibadah (jenis selain Ibadah Minggu) dalam rentang tanggal HUT; silakan ubah/tambah.</p></div>
    <button class="btn btn-ghost btn-sm rep-add" type="button">＋ Tambah Baris</button>
  </div>
  <div class="rep-wrap">
    <table class="rep-tbl">
      <thead><tr>
        <th style="width:140px">Komisi</th><th style="width:170px">Hari / Tanggal</th><th style="width:80px">Waktu</th>
        <th>Tempat</th><th>Keluarga</th><th style="width:80px">Kolom</th><th style="width:170px">Khadim</th><th style="width:40px"></th>
      </tr></thead>
      <tbody>
      <?php foreach ($bipra as $r): ?>
        <tr>
          <td><input type="text" data-f="komisi" list="bipra-list" value="<?= h($r['komisi'] ?? '') ?>"></td>
          <td><input type="text" data-f="hari_tanggal" value="<?= h($r['hari_tanggal'] ?? '') ?>" placeholder="Minggu, 20-12-2026"></td>
          <td><input type="text" data-f="waktu" value="<?= h($r['waktu'] ?? '') ?>" placeholder="12.00"></td>
          <td><input type="text" data-f="tempat" value="<?= h($r['tempat'] ?? '') ?>"></td>
          <td><input type="text" data-f="keluarga" value="<?= h($r['keluarga'] ?? '') ?>"></td>
          <td><input type="text" data-f="kolom" value="<?= h($r['kolom'] ?? '') ?>"></td>
          <td><input type="text" data-f="khadim" value="<?= h($r['khadim'] ?? '') ?>"></td>
          <td><button class="rep-del" type="button" title="Hapus baris">✕</button></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <template>
      <tr>
        <td><input type="text" data-f="komisi" list="bipra-list"></td>
        <td><input type="text" data-f="hari_tanggal" placeholder="Minggu, 20-12-2026"></td>
        <td><input type="text" data-f="waktu" placeholder="12.00"></td>
        <td><input type="text" data-f="tempat"></td>
        <td><input type="text" data-f="keluarga"></td>
        <td><input type="text" data-f="kolom"></td>
        <td><input type="text" data-f="khadim"></td>
        <td><button class="rep-del" type="button" title="Hapus baris">✕</button></td>
      </tr>
    </template>
  </div>
  <datalist id="bipra-list"><?php foreach (bipra_komisi_preset() as $k): ?><option value="<?= h($k) ?>"><?php endforeach; ?></datalist>
</div>
<?php endif; ?>

<?php if (form_enabled('w_hut')): ?>
<div class="card">
  <div class="card-head">
    <div><h2>Jemaat yang Ber-HUT Kelahiran dan Perkawinan</h2>
      <p class="sub">Tabel HUT <strong>otomatis</strong> diambil dari Data Jemaat (tanggal lahir &amp; tanggal pernikahan) sesuai rentang tanggal yang diatur lewat kalender di menu Warta Jemaat: mulai <strong>H+<?= (int)$hutOff ?> hari</strong> setelah tanggal edisi, selama <strong><?= (int)$hutDays ?> hari</strong>.</p></div>
    <a class="btn btn-ghost btn-sm" href="warta.php">⚙ Ubah Rentang</a>
  </div>
  <div class="hint-box">
    Untuk edisi <strong><?= h($row['tanggal'] !== '' ? tanggal_indo($row['tanggal']) : '-') ?></strong>: rentang HUT = <strong><?= h(strtoupper($hutRangeText)) ?></strong><br>
    Ditemukan otomatis: <strong><?= count($hutInfo['kelahiran']) ?></strong> jemaat ber-HUT kelahiran dan <strong><?= count($hutInfo['pernikahan']) ?></strong> keluarga ber-HUT pernikahan.
    <?php if ($hutInfo['kelahiran']): ?>
      <div class="small muted" style="margin-top:6px"><?= h(implode('; ', array_map(fn($x) => $x['nama'] . ' (' . tanggal_indo($x['tanggal']) . ', ke-' . $x['hut_ke'] . ')', array_slice($hutInfo['kelahiran'], 0, 8)))) ?><?= count($hutInfo['kelahiran']) > 8 ? ' …' : '' ?></div>
    <?php endif; ?>
  </div>
  <div class="form-grid" style="margin-top:16px">
    <div class="field full">
      <label>HUT Manual (opsional — bila diisi, menggantikan tabel HUT otomatis)</label>
      <textarea name="hut" placeholder="Satu baris satu nama, mis.&#10;Ibu Maria Walewangko — 16 Desember (Ulang Tahun)"><?= h($row['hut']) ?></textarea>
    </div>
  </div>
</div>
<?php endif; ?>

<?php if (form_enabled('w_subuh')): ?>
<div class="card" id="rep-subuh" data-name="subuh">
  <div class="card-head">
    <div><h2>Jadwal Pemimpin Ibadah Subuh</h2><p class="sub">Baris otomatis terisi tanggal edisi dan 5 hari berikutnya; isi pemimpin &amp; keterangannya.</p></div>
    <button class="btn btn-ghost btn-sm rep-add" type="button">＋ Tambah Baris</button>
  </div>
  <div class="rep-wrap">
    <table class="rep-tbl">
      <thead><tr>
        <th style="width:150px">Hari</th><th style="width:150px">Tanggal</th><th>Penanggung Jawab / Pemimpin Ibadah Subuh</th><th style="width:150px">Ket. (Komisi)</th><th style="width:40px"></th>
      </tr></thead>
      <tbody>
      <?php foreach ($subuh as $r): ?>
        <tr>
          <td><input type="text" data-f="hari" value="<?= h($r['hari'] ?? '') ?>" placeholder="Senin Berdoa"></td>
          <td><input type="date" data-f="tanggal" value="<?= h($r['tanggal'] ?? '') ?>"></td>
          <td><input type="text" data-f="pemimpin" value="<?= h($r['pemimpin'] ?? '') ?>"></td>
          <td><input type="text" data-f="ket" list="komisi-list" value="<?= h($r['ket'] ?? '') ?>" placeholder="PKB"></td>
          <td><button class="rep-del" type="button" title="Hapus baris">✕</button></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <template>
      <tr>
        <td><input type="text" data-f="hari" placeholder="Senin Berdoa"></td>
        <td><input type="date" data-f="tanggal"></td>
        <td><input type="text" data-f="pemimpin"></td>
        <td><input type="text" data-f="ket" list="komisi-list" placeholder="PKB"></td>
        <td><button class="rep-del" type="button" title="Hapus baris">✕</button></td>
      </tr>
    </template>
  </div>
  <datalist id="komisi-list"><?php foreach (array_merge(bipra_komisi_preset(), ['WKI', 'ANAK', 'Lansia']) as $k): ?><option value="<?= h($k) ?>"><?php endforeach; ?></datalist>
</div>
<?php endif; ?>

<?php if (form_enabled('w_renungan')): ?>
<div class="card">
  <div class="card-head"><div><h2>Renungan</h2><p class="sub">Opsional — hanya dicetak bila diisi.</p></div></div>
  <div class="form-grid">
    <div class="field full"><label>Judul Renungan</label><input type="text" name="renungan_judul" value="<?= h($row['renungan_judul']) ?>"></div>
    <div class="field full"><label>Isi Renungan</label><textarea class="tall" name="renungan_isi"><?= h($row['renungan_isi']) ?></textarea></div>
  </div>
</div>
<?php endif; ?>

<?php if (form_enabled('w_persembahan')): ?>
<div class="card" id="rep-matrix" data-name="matrix">
  <div class="card-head">
    <div><h2>Persembahan Bulanan (per Minggu)</h2>
      <p class="sub">Isi angka per uraian (kolom/komisi/persekutuan) untuk Minggu I–IV dan kolom Pundi Diakonia. Jumlah dihitung otomatis. Angka kosong dicetak “-”.</p></div>
    <div class="btn-row">
      <button class="btn btn-ghost btn-sm" type="button" id="matrix-reset">Isi Uraian Bawaan</button>
      <button class="btn btn-ghost btn-sm rep-add" type="button">＋ Tambah Baris</button>
    </div>
  </div>
  <div class="rep-wrap">
    <table class="rep-tbl">
      <thead><tr>
        <th>Uraian</th><th style="width:110px" class="td-right">Minggu I</th><th style="width:110px" class="td-right">Minggu II</th>
        <th style="width:110px" class="td-right">Minggu III</th><th style="width:110px" class="td-right">Minggu IV</th>
        <th style="width:110px" class="td-right">Jumlah</th><th style="width:120px" class="td-right">Pundi Diakonia</th><th style="width:40px"></th>
      </tr></thead>
      <tbody>
      <?php foreach ($matrix as $r): ?>
        <tr>
          <td><input type="text" data-f="uraian" value="<?= h($r['uraian'] ?? '') ?>" placeholder="Kolom 1"></td>
          <td class="num"><input type="text" inputmode="numeric" data-f="m1" value="<?= h($r['m1'] ?? '') ?>"></td>
          <td class="num"><input type="text" inputmode="numeric" data-f="m2" value="<?= h($r['m2'] ?? '') ?>"></td>
          <td class="num"><input type="text" inputmode="numeric" data-f="m3" value="<?= h($r['m3'] ?? '') ?>"></td>
          <td class="num"><input type="text" inputmode="numeric" data-f="m4" value="<?= h($r['m4'] ?? '') ?>"></td>
          <td class="rep-total">-</td>
          <td class="num"><input type="text" inputmode="numeric" data-f="diakonia" value="<?= h($r['diakonia'] ?? '') ?>"></td>
          <td><button class="rep-del" type="button" title="Hapus baris">✕</button></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
      <tfoot>
        <tr>
          <th>Jumlah</th>
          <th class="td-right mono" id="mt-m1">-</th><th class="td-right mono" id="mt-m2">-</th>
          <th class="td-right mono" id="mt-m3">-</th><th class="td-right mono" id="mt-m4">-</th>
          <th class="td-right mono" id="mt-jumlah">-</th><th class="td-right mono" id="mt-diakonia">-</th><th></th>
        </tr>
      </tfoot>
    </table>
    <template>
      <tr>
        <td><input type="text" data-f="uraian" placeholder="Uraian"></td>
        <td class="num"><input type="text" inputmode="numeric" data-f="m1"></td>
        <td class="num"><input type="text" inputmode="numeric" data-f="m2"></td>
        <td class="num"><input type="text" inputmode="numeric" data-f="m3"></td>
        <td class="num"><input type="text" inputmode="numeric" data-f="m4"></td>
        <td class="rep-total">-</td>
        <td class="num"><input type="text" inputmode="numeric" data-f="diakonia"></td>
        <td><button class="rep-del" type="button" title="Hapus baris">✕</button></td>
      </tr>
    </template>
  </div>
</div>
<?php endif; ?>

<?php if (form_enabled('w_persembahan_rinci')): ?>
<div class="card">
  <div class="card-head"><div><h2>Rincian Persembahan</h2><p class="sub">Daftar rinci per kategori — dicetak sebagai daftar bernomor beserta jumlahnya.</p></div></div>
  <div class="grid" style="gap:20px">
  <?php foreach (persembahan_rinci_fields() as $cat => $lbl): ?>
    <div class="card" id="rep-rinci-<?= h($cat) ?>" data-name="rinci[<?= h($cat) ?>]" style="padding:16px 18px">
      <div class="card-head" style="margin-bottom:8px">
        <div><h3><?= h($lbl) ?></h3></div>
        <button class="btn btn-ghost btn-sm rep-add" type="button">＋ Tambah</button>
      </div>
      <div class="rep-wrap">
        <table class="rep-tbl">
          <thead><tr><th>Uraian / Nama</th><th style="width:160px" class="td-right">Jumlah (Rp)</th><th style="width:40px"></th></tr></thead>
          <tbody>
          <?php foreach ($rinci[$cat] as $r): ?>
            <tr>
              <td><input type="text" data-f="nama" value="<?= h($r['nama'] ?? '') ?>"></td>
              <td class="num"><input type="text" inputmode="numeric" data-f="jumlah" value="<?= h($r['jumlah'] ?? '') ?>"></td>
              <td><button class="rep-del" type="button" title="Hapus baris">✕</button></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
        <template>
          <tr>
            <td><input type="text" data-f="nama"></td>
            <td class="num"><input type="text" inputmode="numeric" data-f="jumlah"></td>
            <td><button class="rep-del" type="button" title="Hapus baris">✕</button></td>
          </tr>
        </template>
      </div>
    </div>
  <?php endforeach; ?>
  </div>
</div>
<?php endif; ?>

<?php if (form_enabled('w_pelayanan_hut')): ?>
<div class="card" id="rep-pelhut" data-name="pelhut">
  <div class="card-head">
    <div><h2>Pelayanan Ibadah dan HUT</h2><p class="sub">Daftar pelayan ibadah &amp; HUT bulan ini beserta wilayah/kolom yang dilayani. Terisi otomatis dari data Pendeta; bisa ditambah/diubah.</p></div>
    <button class="btn btn-ghost btn-sm rep-add" type="button">＋ Tambah Baris</button>
  </div>
  <div class="rep-wrap">
    <table class="rep-tbl">
      <thead><tr><th style="width:50px">#</th><th>Nama Pelayan</th><th style="width:220px">Wilayah / Kolom</th><th style="width:40px"></th></tr></thead>
      <tbody>
      <?php foreach ($pelhut as $i => $r): ?>
        <tr>
          <td class="mono"><?= $i + 1 ?></td>
          <td><input type="text" data-f="nama" value="<?= h($r['nama'] ?? '') ?>" placeholder="mis. Pdt. Gloria Laoh, S.Th"></td>
          <td><input type="text" data-f="wilayah" value="<?= h($r['wilayah'] ?? '') ?>" placeholder="Klm. 1,2,3,4"></td>
          <td><button class="rep-del" type="button" title="Hapus baris">✕</button></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <template>
      <tr>
        <td class="mono"></td>
        <td><input type="text" data-f="nama"></td>
        <td><input type="text" data-f="wilayah"></td>
        <td><button class="rep-del" type="button" title="Hapus baris">✕</button></td>
      </tr>
    </template>
  </div>
</div>
<?php endif; ?>

<div class="card">
  <div class="form-grid">
    <div class="field full"><label>Catatan Persembahan (opsional)</label><textarea name="persembahan" placeholder="Keterangan tambahan tentang persembahan..."><?= h($row['persembahan']) ?></textarea></div>
  </div>
  <div class="form-actions">
    <button class="btn" type="submit"><?= $id ? 'Simpan Perubahan' : 'Simpan Warta' ?></button>
    <a class="btn btn-ghost" href="warta.php">Batal</a>
  </div>
</div>
</form>

<script>
(function(){
  var t = document.getElementById('f-tanggal');
  var d = document.querySelector('input[name=tanggal_depan]');
  if (t && d) {
    t.addEventListener('change', function(){
      if (!t.value) return;
      var dt = new Date(t.value + 'T00:00:00');
      dt.setDate(dt.getDate() + 7);
      var y = dt.getFullYear(), m = String(dt.getMonth() + 1).padStart(2, '0'), dd = String(dt.getDate()).padStart(2, '0');
      d.value = y + '-' + m + '-' + dd;
    });
  }

  // ---- editor baris berulang ----
  function renumber(rep) {
    var tbody = rep.querySelector('tbody');
    Array.prototype.forEach.call(tbody.rows, function(tr, i) {
      Array.prototype.forEach.call(tr.querySelectorAll('[data-f]'), function(inp) {
        inp.name = rep.dataset.name + '[' + i + '][' + inp.dataset.f + ']';
      });
      var no = tr.querySelector('td.mono:first-child');
      if (no && tr.querySelector('[data-f="nama"]')) no.textContent = i + 1;
    });
  }
  function initRep(rep) {
    if (!rep) return;
    var tbody = rep.querySelector('tbody');
    var tpl = rep.querySelector('template');
    var add = rep.querySelector('.rep-add');
    if (add && tpl) add.addEventListener('click', function(){
      tbody.appendChild(tpl.content.cloneNode(true));
      renumber(rep);
      if (rep.id === 'rep-matrix') matrixTotals();
      var last = tbody.rows[tbody.rows.length - 1];
      var first = last && last.querySelector('input'); if (first) first.focus();
    });
    tbody.addEventListener('click', function(e){
      var b = e.target.closest ? e.target.closest('.rep-del') : null;
      if (!b) return;
      var tr = b.closest('tr');
      if (tbody.rows.length > 1) tr.remove();
      else Array.prototype.forEach.call(tr.querySelectorAll('input'), function(i){ i.value = ''; });
      renumber(rep);
      if (rep.id === 'rep-matrix') matrixTotals();
    });
    renumber(rep);
  }
  Array.prototype.forEach.call(document.querySelectorAll('.rep-tbl'), function(tbl){ initRep(tbl.closest('[data-name]')); });

  // ---- total matriks persembahan ----
  var mrep = document.getElementById('rep-matrix');
  function num(v){ return parseInt(String(v || '').replace(/\D/g, ''), 10) || 0; }
  function fmt(n){ return n ? n.toLocaleString('id-ID') : '-'; }
  function matrixTotals() {
    if (!mrep) return;
    var tot = { m1:0, m2:0, m3:0, m4:0, diakonia:0, jumlah:0 };
    Array.prototype.forEach.call(mrep.querySelectorAll('tbody tr'), function(tr) {
      var rowSum = 0;
      ['m1','m2','m3','m4'].forEach(function(f) {
        var v = num((tr.querySelector('[data-f="' + f + '"]') || {}).value);
        rowSum += v; tot[f] += v;
      });
      tot.diakonia += num((tr.querySelector('[data-f="diakonia"]') || {}).value);
      tot.jumlah += rowSum;
      var cell = tr.querySelector('.rep-total');
      if (cell) cell.textContent = fmt(rowSum);
    });
    ['m1','m2','m3','m4','jumlah','diakonia'].forEach(function(k) {
      var el = document.getElementById('mt-' + k); if (el) el.textContent = fmt(tot[k]);
    });
  }
  if (mrep) {
    mrep.addEventListener('input', matrixTotals);
    matrixTotals();
    var rst = document.getElementById('matrix-reset');
    if (rst) rst.addEventListener('click', function() {
      if (!confirm('Isi ulang daftar uraian dengan bawaan (Kolom 1–17, PKB, WKI, …)? Angka yang sudah diisi akan hilang.')) return;
      var tbody = mrep.querySelector('tbody');
      var tpl = mrep.querySelector('template');
      tbody.innerHTML = '';
      var preset = <?= json_encode(array_column(persembahan_matrix_preset(), 'uraian'), JSON_UNESCAPED_UNICODE) ?>;
      preset.forEach(function(u) {
        tbody.appendChild(tpl.content.cloneNode(true));
        tbody.rows[tbody.rows.length - 1].querySelector('[data-f="uraian"]').value = u;
      });
      renumber(mrep);
      matrixTotals();
    });
  }
})();
</script>
<?php layout_foot(); ?>
