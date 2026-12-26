<?php
require_once __DIR__ . '/inc/layout.php';
require_login();
require_module('mod_pelayan');
$pdo = db();
$jenis = get('jenis');
$rows = $jenis !== ''
    ? (function() use ($pdo, $jenis) { $st = $pdo->prepare('SELECT * FROM pelayan WHERE jenis = ? ORDER BY aktif DESC, nama COLLATE NOCASE ASC'); $st->execute([$jenis]); return $st->fetchAll(); })()
    : $pdo->query('SELECT * FROM pelayan ORDER BY aktif DESC, jenis ASC, nama COLLATE NOCASE ASC')->fetchAll();

layout_head('Pelayan Khusus', 'pelayan.php');
?>
<div class="card">
  <div class="card-head">
    <div><h2>Pelayan Khusus</h2><p class="sub">Penatua Kolom, Penatua BIPRA, Diaken — beserta komisi tempat melayani</p></div>
    <a class="btn" href="pelayan_form.php">＋ Tambah Pelayan</a>
  </div>
  <form class="toolbar" method="get">
    <div class="field narrow" style="flex:0 0 240px">
      <label>Jenis Pelayanan</label>
      <select name="jenis"><option value="">Semua jenis</option><?= opsi(opsi_pelayanan(), $jenis) ?></select>
    </div>
    <button class="btn btn-ghost" type="submit">Filter</button>
    <?php if ($jenis !== ''): ?><a class="btn btn-ghost" href="pelayan.php">Reset</a><?php endif; ?>
  </form>
  <?php if (!$rows): ?>
    <div class="empty">Belum ada data pelayan khusus.</div>
  <?php else: ?>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Nama</th><th>Jenis Pelayanan</th><th>Komisi</th><th>Kolom</th><th>Periode</th><th>Telepon</th><th>Status</th><th class="td-right">Aksi</th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td><strong><?= h($r['nama']) ?></strong></td>
          <td><span class="badge"><?= h($r['jenis']) ?></span></td>
          <td><?= ($r['komisi'] ?? '') !== '' ? h($r['komisi']) : '-' ?></td>
          <td><?= h($r['lingkungan'] !== '' ? $r['lingkungan'] : '-') ?></td>
          <td class="small"><?= h(trim(($r['periode_mulai'] !== '' ? tanggal_indo($r['periode_mulai']) : '-') . ' — ' . ($r['periode_selesai'] !== '' ? tanggal_indo($r['periode_selesai']) : 'sekarang'))) ?></td>
          <td class="mono"><?= h($r['telepon'] !== '' ? $r['telepon'] : '-') ?></td>
          <td><span class="badge <?= $r['aktif'] ? 'badge-green' : 'badge-gray' ?>"><?= $r['aktif'] ? 'Aktif' : 'Nonaktif' ?></span></td>
          <td>
            <div class="td-actions">
              <a class="btn btn-ghost btn-sm" href="pelayan_form.php?id=<?= (int)$r['id'] ?>">Ubah</a>
              <form method="post" action="pelayan_hapus.php" data-confirm="Hapus data pelayan '<?= h($r['nama']) ?>'?">
                <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                <button class="btn btn-danger btn-sm" type="submit">Hapus</button>
              </form>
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
