<?php
require_once __DIR__ . '/inc/layout.php';
$u = require_login();
$pdo = db();

$aktif = $pdo->query("SELECT * FROM jemaat WHERE status = 'Aktif'")->fetchAll();
$totalAnggota = count($aktif);

$kolomSet = []; $keluargaSet = [];
$jk = ['L' => 0, 'P' => 0];
$baptis = ['Sudah' => 0, 'Belum' => 0];
$sidi = ['Sudah' => 0, 'Belum' => 0];
foreach ($aktif as $r) {
    $k = trim((string)($r['lingkungan'] ?? '')); if ($k !== '') $kolomSet[$k] = true;
    $f = trim((string)($r['nama_keluarga'] ?? '')); if ($f !== '') $keluargaSet[$f] = true;
    $jk[($r['jenis_kelamin'] ?? 'L') === 'P' ? 'P' : 'L']++;
    $baptis[($r['baptis'] ?? '') === 'Sudah' ? 'Sudah' : 'Belum']++;
    $sidi[($r['sidi'] ?? '') === 'Sudah' ? 'Sudah' : 'Belum']++;
}
$totalKolom = count($kolomSet);
$totalKeluarga = count($keluargaSet);

// Rekap BIPRA & Lansia (segmen usia/jenis kelamin)
$bipraDefs = [
    'Anak' => 'Anak (ASM)',
    'Remaja' => 'Remaja',
    'Pemuda' => 'Pemuda',
    'Ibu' => 'WKI (Kaum Ibu)',
    'Bapa' => 'PKB (Kaum Bapa)',
    'Lansia' => 'Lansia',
];
$bipra = [];
foreach ($bipraDefs as $key => $lbl) {
    $n = 0;
    foreach ($aktif as $r) if (jemaat_dalam_segmen($r, $key)) $n++;
    $bipra[$lbl] = $n;
}

// Ulang tahun hari ini & ulang tahun pernikahan hari ini
$hariIni = date('Y-m-d');
$blHari = (int)date('n'); $tgHari = (int)date('j'); $thHari = (int)date('Y');
$ultahHariIni = []; $ultahNikah = [];
foreach ($aktif as $r) {
    if (!empty($r['tanggal_lahir'])) {
        $ts = strtotime($r['tanggal_lahir']);
        if ($ts && (int)date('n', $ts) === $blHari && (int)date('j', $ts) === $tgHari) {
            $ultahHariIni[] = [
                'nama' => $r['nama'],
                'usia' => $thHari - (int)date('Y', $ts),
                'keluarga' => $r['nama_keluarga'],
                'kolom' => $r['lingkungan'],
                'kompelka' => $r['kompelka'],
            ];
        }
    }
    if (!empty($r['tanggal_nikah'])) {
        $ts = strtotime($r['tanggal_nikah']);
        if ($ts && (int)date('n', $ts) === $blHari && (int)date('j', $ts) === $tgHari) {
            $namaK = trim((string)$r['nama_keluarga']) !== '' ? $r['nama_keluarga'] : $r['nama'];
            $ultahNikah[$namaK . '|' . $r['tanggal_nikah']] = [
                'keluarga' => $namaK,
                'ke' => $thHari - (int)date('Y', $ts),
                'kolom' => $r['lingkungan'],
            ];
        }
    }
}
$ultahNikah = array_values($ultahNikah);
usort($ultahHariIni, fn($a, $b) => strcasecmp($a['nama'], $b['nama']));
usort($ultahNikah, fn($a, $b) => strcasecmp($a['keluarga'], $b['keluarga']));

$wartaList = $pdo->query("SELECT * FROM warta ORDER BY tanggal DESC, id DESC LIMIT 5")->fetchAll();
$totalWarta = (int)$pdo->query("SELECT COUNT(*) FROM warta")->fetchColumn();

/** Baris diagram batang horizontal */
function dash_bar(string $label, int $val, int $max, string $color = 'indigo'): void {
    $pct = $max > 0 ? (int)round($val / $max * 100) : 0;
    ?>
    <div class="bar-row">
      <div class="bar-label"><?= h($label) ?></div>
      <div class="bar-track"><div class="bar-fill bar-<?= h($color) ?>" style="width:<?= $pct ?>%"></div></div>
      <div class="bar-val"><?= number_format($val, 0, ',', '.') ?></div>
    </div>
    <?php
}

layout_head('Dashboard', 'dashboard.php');
?>

<div class="card" style="background:linear-gradient(135deg, rgba(79,70,229,.92), rgba(139,92,246,.9)); color:#fff; border:none;">
  <div style="display:flex; justify-content:space-between; gap:20px; flex-wrap:wrap; align-items:center;">
    <div>
      <div style="font-size:13px; opacity:.85; font-weight:600; text-transform:uppercase; letter-spacing:.06em;">Selamat datang</div>
      <div style="font-size:23px; font-weight:800; margin-top:4px; letter-spacing:-.3px;"><?= h($u['nama']) ?></div>
      <div style="font-size:13.5px; opacity:.9; margin-top:4px;">
        <?= h(setting('nama_jemaat', '') !== '' ? 'Jemaat ' . setting('nama_jemaat') : 'Lengkapi identitas gereja di menu Pengaturan') ?>
        · <?= h(tanggal_indo(date('Y-m-d'), true)) ?>
      </div>
    </div>
    <div class="btn-row">
      <a class="btn btn-ghost" href="warta_form.php">＋ Warta Baru</a>
      <a class="btn btn-ghost" href="warta_tambahan_form.php">＋ Warta Tambahan</a>
      <a class="btn btn-ghost" href="jemaat_form.php">＋ Data Jemaat</a>
    </div>
  </div>
</div>

<div class="grid grid-3">
  <div class="card stat stat-indigo">
    <div class="stat-label">Total Kolom</div>
    <div class="stat-value"><?= number_format($totalKolom, 0, ',', '.') ?></div>
    <div class="stat-hint">Kolom terisi pada data jemaat aktif</div>
  </div>
  <div class="card stat stat-indigo">
    <div class="stat-label">Total Keluarga</div>
    <div class="stat-value"><?= number_format($totalKeluarga, 0, ',', '.') ?></div>
    <div class="stat-hint">Keluarga terdaftar (Nama Keluarga)</div>
  </div>
  <div class="card stat stat-indigo">
    <div class="stat-label">Total Anggota Jemaat</div>
    <div class="stat-value"><?= number_format($totalAnggota, 0, ',', '.') ?></div>
    <div class="stat-hint">Jemaat berstatus Aktif</div>
  </div>
</div>

<div class="grid grid-2">
  <div class="card">
    <div class="card-head"><div><h2>Rekap Laki-laki &amp; Perempuan</h2><p class="sub">Jemaat aktif berdasarkan jenis kelamin</p></div></div>
    <?php
    $maxJk = max(1, $jk['L'], $jk['P']);
    dash_bar('Laki-laki (L)', $jk['L'], $maxJk, 'indigo');
    dash_bar('Perempuan (P)', $jk['P'], $maxJk, 'pink');
    ?>
    <p class="small muted" style="margin:10px 0 0">Jumlah: <strong><?= number_format($jk['L'] + $jk['P'], 0, ',', '.') ?></strong> jiwa (L <?= $jk['L'] ?> · P <?= $jk['P'] ?>)</p>
  </div>

  <div class="card">
    <div class="card-head"><div><h2>Rekap Baptis &amp; Sidi</h2><p class="sub">Jemaat aktif berdasarkan sakramen</p></div></div>
    <?php $maxSak = max(1, max($baptis), max($sidi)); ?>
    <div class="small muted" style="margin-bottom:6px;font-weight:600">Baptis</div>
    <?php dash_bar('Sudah', $baptis['Sudah'], $maxSak, 'green'); dash_bar('Belum / belum tercatat', $baptis['Belum'], $maxSak, 'gray'); ?>
    <div class="small muted" style="margin:12px 0 6px;font-weight:600">Sidi</div>
    <?php dash_bar('Sudah', $sidi['Sudah'], $maxSak, 'indigo'); dash_bar('Belum / belum tercatat', $sidi['Belum'], $maxSak, 'gray'); ?>
  </div>
</div>

<div class="card">
  <div class="card-head"><div><h2>Rekap BIPRA &amp; Lansia</h2><p class="sub">Jemaat aktif per kelompok usia / pelayanan (komisi BIPRA)</p></div></div>
  <?php $maxBipra = max(1, max($bipra)); $colors = ['Anak (ASM)' => 'sky', 'Remaja' => 'indigo', 'Pemuda' => 'violet', 'WKI (Kaum Ibu)' => 'pink', 'PKB (Kaum Bapa)' => 'teal', 'Lansia' => 'amber']; ?>
  <div class="bar-grid">
    <?php foreach ($bipra as $lbl => $n): ?>
      <div><?php dash_bar($lbl, $n, $maxBipra, $colors[$lbl] ?? 'indigo'); ?></div>
    <?php endforeach; ?>
  </div>
</div>

<div class="grid grid-2">
  <div class="card">
    <div class="card-head">
      <div><h2>Ulang Tahun Hari Ini</h2><p class="sub"><?= h(tanggal_indo($hariIni, true)) ?> · <?= count($ultahHariIni) ?> jemaat</p></div>
      <a class="btn btn-ghost btn-sm" href="hut.php?jenis=pribadi&dari=<?= h($hariIni) ?>&sampai=<?= h($hariIni) ?>">Lihat rekap</a>
    </div>
    <?php if (!$ultahHariIni): ?>
      <div class="empty">Tidak ada jemaat yang berulang tahun hari ini.</div>
    <?php else: ?>
      <div class="table-wrap">
        <table>
          <thead><tr><th>Nama</th><th style="width:70px">Usia</th><th>Keluarga</th><th style="width:60px">Kolom</th></tr></thead>
          <tbody>
          <?php foreach ($ultahHariIni as $r): ?>
            <tr>
              <td><strong><?= h($r['nama']) ?></strong><?= $r['kompelka'] !== '' ? '<div class="small muted">' . h($r['kompelka']) . '</div>' : '' ?></td>
              <td class="mono"><?= (int)$r['usia'] ?> th</td>
              <td><?= h($r['keluarga'] !== '' ? $r['keluarga'] : '-') ?></td>
              <td><?= h($r['kolom'] !== '' ? $r['kolom'] : '-') ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>

  <div class="card">
    <div class="card-head">
      <div><h2>Ulang Tahun Pernikahan Hari Ini</h2><p class="sub"><?= h(tanggal_indo($hariIni, true)) ?> · <?= count($ultahNikah) ?> keluarga</p></div>
      <a class="btn btn-ghost btn-sm" href="hut.php?jenis=pernikahan&dari=<?= h($hariIni) ?>&sampai=<?= h($hariIni) ?>">Lihat rekap</a>
    </div>
    <?php if (!$ultahNikah): ?>
      <div class="empty">Tidak ada keluarga yang berulang tahun pernikahan hari ini.</div>
    <?php else: ?>
      <div class="table-wrap">
        <table>
          <thead><tr><th>Nama Keluarga</th><th style="width:90px">HUT ke</th><th style="width:60px">Kolom</th></tr></thead>
          <tbody>
          <?php foreach ($ultahNikah as $r): ?>
            <tr>
              <td><strong><?= h($r['keluarga']) ?></strong></td>
              <td class="mono"><?= (int)$r['ke'] ?></td>
              <td><?= h($r['kolom'] !== '' ? $r['kolom'] : '-') ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>

<div class="card">
  <div class="card-head">
    <div><h2>Warta Jemaat Terbaru</h2><p class="sub"><?= $totalWarta ?> edisi tersimpan</p></div>
    <div class="btn-row">
      <a class="btn btn-ghost btn-sm" href="warta.php">Lihat semua</a>
      <a class="btn btn-ghost btn-sm" href="warta_tambahan.php">Warta Tambahan</a>
    </div>
  </div>
  <?php if (!$wartaList): ?>
    <div class="empty">Belum ada warta jemaat. Mulai dari tombol "＋ Warta Baru".</div>
  <?php else: ?>
    <div class="warta-list">
      <?php foreach ($wartaList as $w): ?>
        <div class="warta-row">
          <div class="no">No. <?= h($w['nomor'] !== '' ? $w['nomor'] : '-') ?></div>
          <div class="tema"><?= h($w['tema_bulanan'] !== '' ? $w['tema_bulanan'] : '(tanpa tema)') ?><div class="small muted"><?= h(tanggal_indo($w['tanggal'], true)) ?></div></div>
          <a class="btn btn-ghost btn-sm" href="warta_cetak.php?id=<?= (int)$w['id'] ?>" target="_blank">Cetak</a>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<?php layout_foot(); ?>
