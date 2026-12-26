<?php
require_once __DIR__ . '/inc/layout.php';
require_once __DIR__ . '/inc/rekap.php';
require_login();

$p = rekap_params();
$mode = $p['mode'];
$rows = rekap_rows($p);
$label = rekap_label($mode);
$aktif = $mode === 'kematian' ? 'rekap_kematian' : 'rekap_kelahiran';
$kolomList = rekap_distinct('lingkungan');
$kompelkaList = rekap_distinct('kompelka');

layout_head($label, $aktif);
?>
<div class="card">
  <div class="card-head">
    <div><h2><?= h($label) ?></h2>
      <p class="sub"><?= $mode === 'kematian' ? 'Daftar jemaat yang meninggal pada rentang tanggal di bawah.' : 'Daftar jemaat yang lahir pada rentang tanggal di bawah.' ?></p></div>
    <div class="btn-row">
      <a class="btn btn-ghost btn-sm<?= $mode === 'kelahiran' ? ' active' : '' ?>" href="rekap.php?mode=kelahiran">✚ Kelahiran</a>
      <a class="btn btn-ghost btn-sm<?= $mode === 'kematian' ? ' active' : '' ?>" href="rekap.php?mode=kematian">✝ Kematian</a>
    </div>
  </div>
  <form method="get" class="form-grid" style="grid-template-columns:repeat(5,minmax(0,1fr)); align-items:end">
    <input type="hidden" name="mode" value="<?= h($mode) ?>">
    <div class="field"><label>Kolom</label><select name="kolom"><option value="">Semua Kolom</option><?= opsi($kolomList, $p['kolom']) ?><option value="__kosong__"<?= $p['kolom'] === '__kosong__' ? ' selected' : '' ?>>(Tanpa Kolom)</option></select></div>
    <div class="field"><label>Kompelka</label><select name="kompelka"><option value="">Semua Kompelka</option><?= opsi($kompelkaList, $p['kompelka']) ?><option value="__kosong__"<?= $p['kompelka'] === '__kosong__' ? ' selected' : '' ?>>(Tanpa Kompelka)</option></select></div>
    <div class="field"><label>Tanggal Dari</label><input type="date" name="dari" value="<?= h($p['dari']) ?>"></div>
    <div class="field"><label>Tanggal Sampai</label><input type="date" name="sampai" value="<?= h($p['sampai']) ?>"></div>
    <div class="field"><label>Status</label><select name="status"><option value="">Semua status</option><?= opsi(['Aktif', 'Pindah', 'Meninggal'], $p['status']) ?></select></div>
    <div class="field" style="grid-column:1 / -1"><label>Cari Nama / Keluarga (opsional)</label><input type="search" name="q" value="<?= h($p['q']) ?>"></div>
    <div class="form-actions" style="grid-column:1 / -1; margin-top:4px">
      <button class="btn" type="submit">Tampil</button>
      <a class="btn btn-ghost" href="rekap.php?mode=<?= h($mode) ?>">Reset</a>
    </div>
  </form>
</div>

<div class="card">
  <div class="card-head">
    <div><h2><?= h($label) ?> · <?= h(tanggal_indo($p['dari'])) ?> s.d. <?= h(tanggal_indo($p['sampai'])) ?></h2>
      <p class="sub"><?= count($rows) ?> data ditemukan</p></div>
    <div class="btn-row">
      <a class="btn btn-ghost btn-sm" href="rekap_cetak.php?<?= h(rekap_qs($p)) ?>" target="_blank">🖨 Cetak</a>
      <a class="btn btn-sm" href="rekap_excel.php?<?= h(rekap_qs($p)) ?>">⤓ Export Excel</a>
    </div>
  </div>
  <?php if (!$rows): ?>
    <div class="empty">Tidak ada data pada rentang tanggal ini.</div>
  <?php else: ?>
  <div class="table-wrap">
    <table>
      <thead>
      <?php if ($mode === 'kematian'): ?>
        <tr><th style="width:44px">#</th><th>Nama Lengkap</th><th style="width:52px">L/P</th><th style="width:120px">Tanggal Lahir</th><th style="width:70px">Usia</th><th style="width:130px">Tanggal Meninggal</th><th>Keluarga</th><th style="width:70px">Kolom</th><th style="width:130px">Kompelka</th><th>Keterangan</th></tr>
      <?php else: ?>
        <tr><th style="width:44px">#</th><th>Nama Lengkap</th><th style="width:52px">L/P</th><th>Tempat Lahir</th><th style="width:120px">Tanggal Lahir</th><th style="width:70px">Usia</th><th>Keluarga</th><th style="width:70px">Kolom</th><th style="width:130px">Kompelka</th></tr>
      <?php endif; ?>
      </thead>
      <tbody>
      <?php foreach ($rows as $i => $r): ?>
        <?php if ($mode === 'kematian'):
            $usia = usia_dari($r['tanggal_lahir'], $r['tanggal_meninggal']); ?>
          <tr>
            <td><?= $i + 1 ?></td>
            <td><strong><?= h($r['nama']) ?></strong></td>
            <td><?= h($r['jenis_kelamin']) ?></td>
            <td><?= h($r['tanggal_lahir'] !== '' ? tanggal_indo($r['tanggal_lahir']) : '-') ?></td>
            <td class="mono"><?= $usia !== null ? $usia . ' th' : '-' ?></td>
            <td><?= h(tanggal_indo($r['tanggal_meninggal'])) ?></td>
            <td><?= h($r['nama_keluarga'] !== '' ? $r['nama_keluarga'] : '-') ?></td>
            <td><?= h($r['lingkungan'] !== '' ? $r['lingkungan'] : '-') ?></td>
            <td><?= h($r['kompelka'] !== '' ? $r['kompelka'] : '-') ?></td>
            <td><?= h($r['keterangan'] !== '' ? $r['keterangan'] : '-') ?></td>
          </tr>
        <?php else: $usia = usia_dari($r['tanggal_lahir']); ?>
          <tr>
            <td><?= $i + 1 ?></td>
            <td><strong><?= h($r['nama']) ?></strong></td>
            <td><?= h($r['jenis_kelamin']) ?></td>
            <td><?= h($r['tempat_lahir'] !== '' ? $r['tempat_lahir'] : '-') ?></td>
            <td><?= h(tanggal_indo($r['tanggal_lahir'])) ?></td>
            <td class="mono"><?= $usia !== null ? $usia . ' th' : '-' ?></td>
            <td><?= h($r['nama_keluarga'] !== '' ? $r['nama_keluarga'] : '-') ?></td>
            <td><?= h($r['lingkungan'] !== '' ? $r['lingkungan'] : '-') ?></td>
            <td><?= h($r['kompelka'] !== '' ? $r['kompelka'] : '-') ?></td>
          </tr>
        <?php endif; ?>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>
<?php layout_foot(); ?>
