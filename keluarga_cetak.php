<?php
require_once __DIR__ . '/inc/helpers.php';
require_once __DIR__ . '/inc/sensus.php';
require_login();
$pdo = db();

$nama = trim((string)get('keluarga'));
if ($nama === '') { http_response_code(404); exit('Keluarga tidak ditentukan.'); }
$anggota = sensus_keluarga_anggota($nama);
if (!$anggota) { http_response_code(404); exit('Keluarga tidak ditemukan.'); }
$info = sensus_info_keluarga($anggota);

$namaJemaatBersih = trim(str_replace(['“', '”', '"'], '', setting('nama_jemaat', '')));
if ($namaJemaatBersih === '') $namaJemaatBersih = 'EFRATA KANONANG';
$tahun = (int)setting('tahun_anggaran', date('Y'));
if ($tahun < 2000) $tahun = (int)date('Y');
$namaGereja = setting('nama_gereja', 'GEREJA MASEHI INJILI di MINAHASA');
$wilayah = setting('wilayah');
$kolom = $info['kolom'];

// Penatua Kolom & Diaken Kolom sesuai kolom keluarga
function sen_pelayan(string $jenis, string $kolom): string {
    if ($kolom === '') return '';
    $st = db()->prepare('SELECT nama FROM pelayan WHERE aktif = 1 AND jenis = ? AND lingkungan = ? ORDER BY id ASC LIMIT 1');
    $st->execute([$jenis, $kolom]);
    return (string)$st->fetchColumn();
}
$penatua = sen_pelayan('Penatua Kolom', $kolom);
$diaken = sen_pelayan('Diaken', $kolom);
$pemberi = '';
foreach ($anggota as $a) { if (($a['hubungan_keluarga'] ?? '') === 'Kepala Keluarga') { $pemberi = $a['nama']; break; } }
if ($pemberi === '') $pemberi = $anggota[0]['nama'];

$maxRows = max(8, count($anggota));
$fmtTgl = fn($d) => $d !== '' ? date('d/m/Y', strtotime($d)) : '';
$yaTidak = fn($v) => $v === 'Sudah' ? 'Ya' : ($v === 'Belum' ? 'Belum' : '');
$domisili = fn($r) => ((int)($r['tdk_domisili'] ?? 0) === 1) ? 'Tidak' : 'Ya';
?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Formulir Anggota Jemaat — <?= h($nama) ?></title>
<link rel="stylesheet" href="assets/cetak.css?v=<?= (int)@filemtime(__DIR__ . '/assets/cetak.css') ?>">
</head>
<body class="sen-body">
<div class="print-bar no-print">
  <a class="ghost" href="jemaat.php?<?= h(http_build_query(['keluarga' => $nama])) ?>">← Kembali</a>
  <a class="ghost" href="sensus_keluarga_form.php?keluarga=<?= urlencode($nama) ?>">Ubah Keluarga</a>
  <button type="button" onclick="window.print()">🖨 Cetak</button>
</div>
<div class="sheet sen-sheet">
  <div class="sen-clip"><div class="sen-in" id="sen-in">
  <div class="sen-title">FORMULIR ANGGOTA JEMAAT <?= h(strtoupper($namaJemaatBersih)) ?></div>
  <div class="sen-sub"><?= h(strtoupper($namaGereja)) ?> – TAHUN <?= h($tahun) ?></div>

  <div class="sen-info">
    <div><span class="k">(1) Kolom*</span>: <strong><?= h($kolom !== '' ? $kolom : '........') ?></strong></div>
    <div><span class="k">(4) Tanggal Nikah</span>: <strong><?= h($info['tanggal_nikah'] !== '' ? $fmtTgl($info['tanggal_nikah']) : '') ?></strong></div>
    <div><span class="k">(7) Rumah Tinggal</span>: <strong><?= h($info['jenis_tempat_tinggal']) ?></strong></div>

    <div><span class="k">(2) Nama Keluarga*</span>: <strong><?= h($info['nama_keluarga']) ?></strong></div>
    <div><span class="k">(5) No. Surat Nikah</span>: <strong><?= h($info['no_surat_nikah']) ?></strong></div>
    <div><span class="k">(8) Penghasilan Bulanan</span>: <strong><?= h($info['penghasilan_bulanan']) ?></strong></div>

    <div><span class="k">(3) Nomor KK</span>: <strong><?= h($info['no_kk']) ?></strong></div>
    <div><span class="k">(6) Pendeta Peneguh</span>: <strong><?= h($info['nikah_diteguhkan_oleh']) ?></strong></div>
    <div></div>
  </div>

  <table class="sen-tbl sen-a">
    <thead>
      <tr>
        <th style="width:18px">No.</th>
        <th>Nama Lengkap*</th>
        <th style="width:92px">NIK*</th>
        <th style="width:22px">L/P</th>
        <th style="width:62px">Tempat Lahir</th>
        <th style="width:54px">Tgl. Lahir*</th>
        <th style="width:70px">Hubungan Keluarga</th>
        <th style="width:64px">Status Nikah*</th>
        <th style="width:60px">Pekerjaan*</th>
        <th style="width:26px">Gol. Drh</th>
        <th style="width:68px">Pendidikan Terakhir</th>
        <th style="width:70px">No. HP / WA</th>
      </tr>
    </thead>
    <tbody>
    <?php for ($i = 0; $i < $maxRows; $i++): $a = $anggota[$i] ?? null; ?>
      <tr>
        <td><?= $i + 1 ?>.</td>
        <td><?= $a ? h($a['nama']) : '' ?></td>
        <td><?= $a ? h($a['nik'] ?? '') : '' ?></td>
        <td><?= $a ? h($a['jenis_kelamin']) : '' ?></td>
        <td><?= $a ? h($a['tempat_lahir']) : '' ?></td>
        <td><?= $a ? h($fmtTgl($a['tanggal_lahir'])) : '' ?></td>
        <td><?= $a ? h($a['hubungan_keluarga'] ?? '') : '' ?></td>
        <td><?= $a ? h($a['status_nikah'] ?? '') : '' ?></td>
        <td><?= $a ? h($a['pekerjaan']) : '' ?></td>
        <td><?= $a ? h($a['gol_darah'] ?? '') : '' ?></td>
        <td><?= $a ? h($a['pendidikan_terakhir'] ?? '') : '' ?></td>
        <td><?= $a ? h($a['telepon']) : '' ?></td>
      </tr>
    <?php endfor; ?>
    </tbody>
  </table>

  <table class="sen-tbl sen-b">
    <thead>
      <tr>
        <th style="width:18px">No.</th>
        <th style="width:34px">Baptis*</th>
        <th style="width:56px">No. Surat Baptis</th>
        <th style="width:46px">Tgl. Baptis</th>
        <th style="width:66px">Nama Pendeta</th>
        <th style="width:64px">Gereja / Jemaat</th>
        <th style="width:30px">Sidi*</th>
        <th style="width:56px">No. Surat Sidi</th>
        <th style="width:46px">Tgl. Sidi</th>
        <th style="width:66px">Nama Pendeta</th>
        <th style="width:64px">Gereja / Jemaat</th>
        <th style="width:40px">Domisili*</th>
        <th>Keterangan</th>
      </tr>
    </thead>
    <tbody>
    <?php for ($i = 0; $i < $maxRows; $i++): $a = $anggota[$i] ?? null; ?>
      <tr>
        <td><?= $i + 1 ?>.</td>
        <td><?= $a ? h($yaTidak($a['baptis'] ?? '') !== '' ? $yaTidak($a['baptis']) : '') : '' ?></td>
        <td><?= $a ? h($a['no_surat_baptis'] ?? '') : '' ?></td>
        <td><?= $a ? h($fmtTgl($a['tgl_baptis'] ?? '')) : '' ?></td>
        <td><?= $a ? h($a['nama_pendeta_baptis'] ?? '') : '' ?></td>
        <td><?= $a ? h($a['gereja_baptis'] ?? '') : '' ?></td>
        <td><?= $a ? h($yaTidak($a['sidi'] ?? '') !== '' ? $yaTidak($a['sidi']) : '') : '' ?></td>
        <td><?= $a ? h($a['no_surat_sidi'] ?? '') : '' ?></td>
        <td><?= $a ? h($fmtTgl($a['tgl_sidi'] ?? '')) : '' ?></td>
        <td><?= $a ? h($a['nama_pendeta_sidi'] ?? '') : '' ?></td>
        <td><?= $a ? h($a['gereja_sidi'] ?? '') : '' ?></td>
        <td><?= $a ? h($domisili($a)) : '' ?></td>
        <td><?= $a ? h($a['keterangan']) : '' ?></td>
      </tr>
    <?php endfor; ?>
    </tbody>
  </table>

  <div class="sen-tgl"><?= h(setting('kota') !== '' ? setting('kota') : '.....................') ?>, <?= h(tanggal_indo(date('Y-m-d'))) ?></div>
  <div class="sen-sign">
    <div class="sen-sign-col">
      <div class="sen-sign-lbl">Pemberi Data</div>
      <div class="sen-sign-line"></div>
      <div class="sen-sign-name"><?= h($pemberi) ?></div>
    </div>
    <div class="sen-sign-col">
      <div class="sen-sign-lbl">Penatua Kolom</div>
      <div class="sen-sign-line"></div>
      <div class="sen-sign-name"><?= h($penatua !== '' ? $penatua : '..............................') ?></div>
    </div>
    <div class="sen-sign-col">
      <div class="sen-sign-lbl">Diaken Kolom</div>
      <div class="sen-sign-line"></div>
      <div class="sen-sign-name"><?= h($diaken !== '' ? $diaken : '..............................') ?></div>
    </div>
  </div>

  <div class="sen-org">Badan Pekerja Majelis Jemaat <?= h($namaJemaatBersih) ?></div>
  <div class="sen-org">Wilayah <?= h($wilayah !== '' ? preg_replace('/^WILAYAH\s+/i', '', $wilayah) : '.................') ?></div>

  <div class="footer-note">Dicetak dari Sistem Informasi Jemaat · <?= h(date('d/m/Y H:i')) ?></div>
  </div></div>
</div>
<script>
(function(){
  // Paskan formulir agar selalu cukup 1 halaman A4 landscape
  var inner = document.getElementById('sen-in');
  if (!inner) return;
  var MM = 96 / 25.4;
  var CAP = (190 - 1) * MM; // tinggi isi A4 landscape (210mm - 2 x 10mm margin)
  function fit() {
    inner.style.transform = 'none';
    inner.style.width = '';
    var h = inner.getBoundingClientRect().height;
    if (h > CAP) {
      var s = Math.max(0.45, CAP / h);
      inner.style.width = (100 / s) + '%';
      inner.style.transform = 'scale(' + s + ')';
    }
  }
  fit();
  window.addEventListener('beforeprint', fit);
})();
</script>
</body>
</html>
