<?php
require_once __DIR__ . '/inc/layout.php';
require_once __DIR__ . '/inc/rekap.php';
require_login();

$p = keluarga_params();
$rows = keluarga_rows($p);
$kolomList = rekap_distinct('lingkungan');
$kompelkaList = rekap_distinct('kompelka');
$adaFilter = $p['kolom'] !== '' || $p['kompelka'] !== '' || $p['q'] !== '';

layout_head('Daftar Keluarga', 'keluarga');
?>
<div class="card">
  <div class="card-head">
    <div><h2>Daftar Keluarga<?= $p['kolom'] !== '' ? ' di Kolom ' . h($p['kolom']) : '' ?></h2>
      <p class="sub"><?= count($rows) ?> keluarga · <?= array_sum(array_column($rows, 'jml')) ?> anggota. Data keluarga diambil dari isian <strong>Nama Keluarga</strong>, No. KK, Tanggal Nikah, Nikah Diteguhkan Oleh, Jenis Tempat Tinggal, dan Penghasilan pada Data Jemaat.</p></div>
    <div class="btn-row">
      <a class="btn btn-ghost btn-sm" href="rekap_kolom.php">← Rekap Kolom</a>
      <a class="btn btn-ghost btn-sm" href="jemaat.php">Data Jemaat</a>
    </div>
  </div>
  <form class="toolbar" method="get">
    <div class="field narrow"><label>Kolom</label><select name="kolom"><option value="">Semua Kolom</option><?= opsi($kolomList, $p['kolom']) ?></select></div>
    <div class="field narrow"><label>Kompelka</label><select name="kompelka"><option value="">Semua Kompelka</option><?= opsi($kompelkaList, $p['kompelka']) ?></select></div>
    <div class="field" style="flex:2 1 200px"><label>Cari</label><input type="search" name="q" value="<?= h($p['q']) ?>" placeholder="Nama keluarga, No. KK, nama anggota..."></div>
    <button class="btn btn-ghost" type="submit">Tampil</button>
    <?php if ($adaFilter): ?><a class="btn btn-ghost" href="keluarga.php">Reset</a><?php endif; ?>
  </form>

  <?php if (!$rows): ?>
    <div class="empty">Belum ada data keluarga. Isi field <strong>Nama Keluarga</strong> pada form Data Jemaat untuk setiap anggota keluarga.</div>
  <?php else: ?>
  <div class="table-wrap">
    <table>
      <thead>
        <tr><th style="width:44px">#</th><th>Nama Keluarga</th><th>No. KK</th><th>Tanggal Nikah</th><th>Nikah Diteguhkan Oleh</th><th>Jenis Tempat Tinggal</th><th>Penghasilan Bulanan</th><th>Jml Anggota</th><th>Kolom</th><th class="td-right">Aksi</th></tr>
      </thead>
      <tbody>
      <?php foreach ($rows as $i => $r): ?>
        <tr>
          <td><?= $i + 1 ?></td>
          <td><strong><?= h($r['nama_keluarga']) ?></strong></td>
          <td class="mono"><?= h($r['no_kk'] !== '' ? $r['no_kk'] : '-') ?></td>
          <td><?= h($r['tanggal_nikah'] !== '' ? tanggal_indo($r['tanggal_nikah']) : '-') ?></td>
          <td><?= h($r['nikah_diteguhkan_oleh'] !== '' ? $r['nikah_diteguhkan_oleh'] : '-') ?></td>
          <td><?= h($r['jenis_tempat_tinggal'] !== '' ? $r['jenis_tempat_tinggal'] : '-') ?></td>
          <td><?= h($r['penghasilan_bulanan'] !== '' ? $r['penghasilan_bulanan'] : '-') ?></td>
          <td class="mono"><strong><?= (int)$r['jml'] ?></strong></td>
          <td><?= h($r['kolom'] !== '' ? $r['kolom'] : '-') ?></td>
          <td>
            <div class="td-actions">
              <a class="btn btn-ghost btn-sm" href="jemaat.php?<?= h(http_build_query(['keluarga' => $r['nama_keluarga']])) ?>">Lihat Anggota</a>
              <a class="btn btn-ghost btn-sm" href="sensus_keluarga_form.php?keluarga=<?= urlencode($r['nama_keluarga']) ?>">Ubah</a>
              <a class="btn btn-sm" href="keluarga_cetak.php?keluarga=<?= urlencode($r['nama_keluarga']) ?>" target="_blank">🖨 Cetak</a>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>
<?php layout_foot(); ?>
